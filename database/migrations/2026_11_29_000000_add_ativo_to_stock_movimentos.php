<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Estado de cada instrumento físico (relevante para reutilizáveis, ex.: lentes)
        Schema::table('stock_movimentos', function (Blueprint $table) {
            $table->boolean('ativo')->default(true)->after('codigo');
        });

        $this->recriarView(true);
    }

    public function down(): void
    {
        $this->recriarView(false);

        Schema::table('stock_movimentos', function (Blueprint $table) {
            $table->dropColumn('ativo');
        });
    }

    private function recriarView(bool $comAtivo): void
    {
        $filtroAtivo = $comAtivo ? 'AND sm.ativo = 1' : '';

        DB::statement("
            CREATE OR REPLACE VIEW stock AS

            SELECT
                CONCAT('v-', sm.id)     AS stock_key,
                sm.id                   AS stock_movimento_id,
                sm.consumivel_tipo_id,
                ct.nome                 AS consumivel_nome,
                ct.categoria,
                sm.referencia,
                sm.codigo,
                sm.vidas_atual          AS quantidade_disponivel,
                sm.vidas_inicial        AS quantidade_inicial,
                'vidas'                 AS tipo
            FROM stock_movimentos sm
            JOIN consumivel_tipos ct ON ct.id = sm.consumivel_tipo_id
            WHERE ct.categoria = 'robotico_vidas'
              AND COALESCE(sm.vidas_atual, 0) > 0

            UNION ALL

            -- Reutilizáveis sem vidas (ex.: lentes): só os instrumentos ativos
            SELECT
                CONCAT('r-', sm.id)     AS stock_key,
                sm.id                   AS stock_movimento_id,
                sm.consumivel_tipo_id,
                ct.nome                 AS consumivel_nome,
                ct.categoria,
                sm.referencia,
                sm.codigo,
                1                       AS quantidade_disponivel,
                1                       AS quantidade_inicial,
                'reutilizavel'          AS tipo
            FROM stock_movimentos sm
            JOIN consumivel_tipos ct ON ct.id = sm.consumivel_tipo_id
            WHERE ct.categoria = 'robotico_reutilizavel'
              AND sm.data_saida IS NULL
              AND sm.tipo_mov IN ('entrada', 'ajuste')
              {$filtroAtivo}

            UNION ALL

            SELECT
                CONCAT('u-', sm.consumivel_tipo_id, '-', COALESCE(sm.referencia, '')) AS stock_key,
                NULL                            AS stock_movimento_id,
                sm.consumivel_tipo_id,
                ct.nome                         AS consumivel_nome,
                ct.categoria,
                sm.referencia,
                NULL                            AS codigo,
                SUM(COALESCE(sm.unidades_atual, 0))   AS quantidade_disponivel,
                SUM(COALESCE(sm.unidades_inicial, 0)) AS quantidade_inicial,
                'unidade'                       AS tipo
            FROM stock_movimentos sm
            JOIN consumivel_tipos ct ON ct.id = sm.consumivel_tipo_id
            WHERE ct.categoria NOT IN ('robotico_vidas', 'robotico_reutilizavel')
            GROUP BY
                sm.consumivel_tipo_id,
                ct.nome,
                ct.categoria,
                sm.referencia
            HAVING SUM(COALESCE(sm.unidades_atual, 0)) > 0
        ");
    }
};
