import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { SectionCard, FormRow, inputCls, selectCls } from '@/components/form-ui';
import { Package } from 'lucide-react';
import type { BreadcrumbItem } from '@/types';

interface ConsumivelTipo {
    id?: number;
    nome?: string;
    categoria?: string;
    preco_unitario?: string | number | null;
    ativo?: boolean;
}

interface Props {
    tipo?: ConsumivelTipo;
    categorias: Record<string, string>;
}

export default function ConsumivelTipoForm({ tipo, categorias }: Props) {
    const isEdit = !!tipo?.id;

    const { data, setData, post, put, processing, errors } = useForm({
        nome: tipo?.nome ?? '',
        categoria: tipo?.categoria ?? 'robotico_vidas',
        preco_unitario: tipo?.preco_unitario?.toString() ?? '',
        ativo: tipo?.ativo ?? true,
    });

    const isVidas = data.categoria === 'robotico_vidas';

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Catálogo', href: '#' },
        { title: 'Tipos de Consumíveis', href: '/consumivel_tipos' },
        { title: isEdit ? 'Editar' : 'Novo', href: '#' },
    ];

    function handleSubmit(e: React.FormEvent) {
        e.preventDefault();
        if (isEdit) {
            put(`/consumivel_tipos/${tipo!.id}`);
        } else {
            post('/consumivel_tipos');
        }
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={isEdit ? 'Editar Tipo' : 'Novo Tipo'} />
            <div className="mx-auto max-w-2xl p-6">
                <h1 className="mb-6 text-2xl font-bold">
                    {isEdit ? 'Editar Tipo de Consumível' : 'Novo Tipo de Consumível'}
                </h1>

                <form onSubmit={handleSubmit}>
                    <SectionCard icon={Package} title="Dados do Tipo">
                        <FormRow label="Nome" error={errors.nome}>
                            <input
                                type="text"
                                value={data.nome}
                                onChange={(e) => setData('nome', e.target.value)}
                                className={inputCls}
                                placeholder="Ex: PROGRASP FORCEPS"
                                required
                                autoFocus
                            />
                        </FormRow>

                        <FormRow label="Categoria" error={errors.categoria}>
                            <select
                                value={data.categoria}
                                onChange={(e) => setData('categoria', e.target.value)}
                                className={selectCls}
                            >
                                {Object.entries(categorias).map(([key, label]) => (
                                    <option key={key} value={key}>
                                        {label}
                                    </option>
                                ))}
                            </select>
                        </FormRow>

                        <FormRow
                            label="Preço unitário (€)"
                            error={errors.preco_unitario}
                            hint={
                                isVidas
                                    ? 'Preço do instrumento completo (o custo por utilização é calculado a dividir pelas vidas iniciais)'
                                    : 'Preço por unidade consumida'
                            }
                        >
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                value={data.preco_unitario}
                                onChange={(e) => setData('preco_unitario', e.target.value)}
                                className={inputCls}
                                placeholder="Ex: 2474.17"
                            />
                        </FormRow>

                        <FormRow
                            label="Estado"
                            error={errors.ativo}
                            hint="Só os tipos ativos ficam disponíveis para uso (entradas de stock, consumos e cirurgias)"
                        >
                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={data.ativo}
                                    onChange={(e) => setData('ativo', e.target.checked)}
                                />
                                Ativo
                            </label>
                        </FormRow>
                    </SectionCard>

                    <div className="mt-6 flex items-center gap-4">
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
                        >
                            {processing ? 'A guardar…' : isEdit ? 'Actualizar' : 'Criar Tipo'}
                        </button>
                        <Link href="/consumivel_tipos" className="text-sm text-gray-500 hover:underline">
                            Cancelar
                        </Link>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
