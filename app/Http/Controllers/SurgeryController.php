<?php

namespace App\Http\Controllers;

use App\Http\Requests\SurgeryRequest;
use App\Models\Briefing;
use App\Models\ConsumivelTipo;
use App\Models\Department;
use App\Models\Procedure;
use App\Models\Surgery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class SurgeryController extends Controller
{
    public function create(Briefing $briefing): Response
    {
        $department = Department::where('nome', $briefing->especialidade)->first();
        $procedures = $department
            ? Procedure::where('department_id', $department->id)
                ->where('ativo', true)
                ->orderBy('nome')
                ->get(['id', 'nome'])
            : [];

        $consumivel_tipos = ConsumivelTipo::where('ativo', true)->orderBy('nome')->get(['id', 'nome', 'categoria']);
        $consumivel_tipos_extra = $consumivel_tipos->where('categoria', 'extra')->values();

        return Inertia::render('surgeries/form', [
            'briefing' => $briefing->only('id', 'data', 'hora', 'sala', 'especialidade'),
            'procedures' => $procedures,
            'consumivel_tipos' => $consumivel_tipos,
            'consumivel_tipos_extra' => $consumivel_tipos_extra,
        ]);
    }

    public function store(SurgeryRequest $request, Briefing $briefing): RedirectResponse
    {
        $briefing->surgeries()->create($request->validated());

        return redirect()->route('briefings.show', $briefing)
            ->with('success', 'Cirurgia adicionada.');
    }

    public function edit(Surgery $surgery): Response
    {
        $briefing = $surgery->briefing;
        $department = Department::where('nome', $briefing->especialidade)->first();
        $procedures = $department
            ? Procedure::where('department_id', $department->id)
                ->where('ativo', true)
                ->orderBy('nome')
                ->get(['id', 'nome'])
            : [];

        // Ativos + os já escolhidos nesta cirurgia (para não perder o registo existente)
        $jaUsados = collect(['b1', 'b2', 'b3', 'b4'])
            ->flatMap(fn ($arm) => (array) ($surgery->{$arm} ?? []))
            ->filter()->unique()->values();

        $consumivel_tipos = ConsumivelTipo::where(fn ($q) => $q->where('ativo', true)->orWhereIn('id', $jaUsados))
            ->orderBy('nome')->get(['id', 'nome', 'categoria']);
        $consumivel_tipos_extra = $consumivel_tipos->where('categoria', 'extra')->values();

        return Inertia::render('surgeries/form', [
            'surgery' => $surgery,
            'briefing' => $briefing->only('id', 'data', 'hora', 'sala', 'especialidade'),
            'procedures' => $procedures,
            'consumivel_tipos' => $consumivel_tipos,
            'consumivel_tipos_extra' => $consumivel_tipos_extra,
        ]);
    }

    public function update(SurgeryRequest $request, Surgery $surgery): RedirectResponse
    {
        $surgery->update($request->validated());

        return redirect()->route('briefings.show', $surgery->briefing_id)
            ->with('success', 'Cirurgia actualizada.');
    }

    public function destroy(Surgery $surgery): RedirectResponse
    {
        $briefingId = $surgery->briefing_id;
        $surgery->delete();

        return redirect()->route('briefings.show', $briefingId)
            ->with('success', 'Cirurgia eliminada.');
    }

    /**
     * Valor mais frequente de cada campo dos passos 4 (configuração cirúrgica)
     * e 5 (elementos robóticos), entre as cirurgias já registadas do procedimento.
     */
    public function defaults(Request $request): JsonResponse
    {
        $procedimento = (string) $request->query('procedimento', '');
        if ($procedimento === '') {
            return response()->json([]);
        }

        $campos = [
            // passo 4
            'posicionamento', 'docking_lado', 'co2_parametros',
            // passo 5
            'trocares', 'trocares_roboticos', 'trocares_roboticos_tamanhos',
            'trocares_nao_roboticos', 'trocares_nao_roboticos_tamanhos', 'otica',
            'monopolar_coag_watts', 'monopolar_coag_tipo',
            'monopolar_cut_watts', 'monopolar_cut_tipo',
            'bipolar_coag_watts', 'bipolar_coag_tipo',
            'b1', 'b2', 'b3', 'b4', 'equipamento_extra',
        ];

        $cirurgias = Surgery::where('procedimento', $procedimento)
            ->latest('id')->limit(200)->get($campos);

        $defaults = [];
        foreach ($campos as $campo) {
            $contagem = [];
            $valores  = [];
            foreach ($cirurgias as $c) {
                $v = $c->{$campo};
                if ($v === null || $v === '' || $v === []) {
                    continue;
                }
                $chave = json_encode($v);
                $contagem[$chave] = ($contagem[$chave] ?? 0) + 1;
                $valores[$chave]  = $v;
            }
            if ($contagem) {
                arsort($contagem);
                $defaults[$campo] = $valores[array_key_first($contagem)];
            }
        }

        return response()->json($defaults);
    }

    public function updateResultado(Request $request, Surgery $surgery): RedirectResponse
    {
        $validated = $request->validate([
            'resultado'        => ['required', 'in:robotica,conversao_laparoscopia,conversao_laparotomia,cancelada'],
            'motivo_resultado' => ['nullable', 'required_unless:resultado,robotica', 'string', 'max:1000'],
        ], [
            'motivo_resultado.required_unless' => 'Indique o motivo da conversão ou do cancelamento.',
        ]);

        if ($validated['resultado'] === 'robotica') {
            $validated['motivo_resultado'] = null;
        }

        $surgery->update($validated);

        return back()->with('success', 'Resultado actualizado.');
    }

    public function updateTempos(Request $request, Surgery $surgery): RedirectResponse
    {
        $validated = $request->validate([
            'prep_inicio'    => ['nullable', 'date'],
            'prep_fim'       => ['nullable', 'date'],
            'docking'        => ['nullable', 'integer', 'min:0'],
            'consola_inicio' => ['nullable', 'date'],
            'consola_fim'    => ['nullable', 'date'],
        ]);

        $surgery->update($validated);

        return back()->with('success', 'Tempos actualizados.');
    }
}

