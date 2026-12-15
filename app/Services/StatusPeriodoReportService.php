<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StatusPeriodoReportService
{
    private const DATA_COLUMNS = [
        'tombamento' => 'data_tombamento',
        'processamento' => 'data_processamento',
        'processado' => 'data_processado',
    ];

    public function statusPeriodo(array $filters): array
    {
        $base = $filters['data_campo'] ?? 'tombamento';
        $column = self::DATA_COLUMNS[$base] ?? self::DATA_COLUMNS['tombamento'];
        $granularity = ($filters['periodo'] ?? 'ano') === 'mes' ? 'mes' : 'ano';

        $query = DB::table('itens');
        $trimmedDate = "TRIM(COALESCE($column, ''))";
        $validDate = "SUBSTRING($trimmedDate, 1, 4) BETWEEN '1900' AND '2100'";
        $periodExpression = $granularity === 'mes'
            ? "SUBSTRING($trimmedDate, 1, 7)"
            : "SUBSTRING($trimmedDate, 1, 4)";

        $hasDateFilter = !empty($filters['data_inicio']) || !empty($filters['data_fim']);
        $periodSelect = $hasDateFilter
            ? $periodExpression
            : "CASE WHEN $validDate THEN $periodExpression ELSE NULL END";

        $query->selectRaw(
            "$periodSelect AS periodo,
             SUM(CASE WHEN tombo IS NOT NULL AND TRIM(CAST(tombo AS CHAR)) <> '' THEN 1 ELSE 0 END) AS tombado,
             SUM(CASE WHEN tombo IS NOT NULL AND TRIM(CAST(tombo AS CHAR)) <> '' AND status = 'Tombado' THEN 1 ELSE 0 END) AS aguardando,
             SUM(CASE WHEN tombo IS NOT NULL AND TRIM(CAST(tombo AS CHAR)) <> '' AND status = 'Em Processamento Técnico' THEN 1 ELSE 0 END) AS em_processamento,
             SUM(CASE WHEN tombo IS NOT NULL AND TRIM(CAST(tombo AS CHAR)) <> '' AND status = 'Processado' THEN 1 ELSE 0 END) AS processado,
             COUNT(*) AS total"
        );

        $this->applyFilters($query, $filters, $column);

        if (!$hasDateFilter) {
            $query->groupByRaw("CASE WHEN $validDate THEN $periodExpression ELSE NULL END");
        } else {
            $query->whereRaw($validDate);
            $query->groupByRaw($periodExpression);
        }

        $rows = $query->get();

        $resultRows = [];
        $totals = [
            'tombado' => 0,
            'aguardando' => 0,
            'em_processamento' => 0,
            'processado' => 0,
            'outros' => 0,
            'total' => 0,
        ];

        $datedRows = [];
        $undatedRow = null;
        foreach ($rows as $row) {
            $period = $row->periodo;
            $outros = max(
                (int) $row->tombado - (int) $row->aguardando - (int) $row->em_processamento - (int) $row->processado,
                0
            );

            $item = [
                'periodo' => $period ? $this->formatPeriod((string) $period, $granularity) : 'Sem data',
                'sem_data' => $period === null,
                'tombado' => (int) $row->tombado,
                'aguardando' => (int) $row->aguardando,
                'em_processamento' => (int) $row->em_processamento,
                'processado' => (int) $row->processado,
                'outros' => $outros,
                'total' => (int) $row->total,
            ];

            if ($period === null) {
                $undatedRow = $item;
            } else {
                $datedRows[] = $item;
            }

            foreach (array_keys($totals) as $key) {
                $totals[$key] += $key === 'outros'
                    ? $outros
                    : (int) $row->{$key};
            }
        }

        usort($datedRows, function ($first, $second) use ($granularity) {
            $firstKey = $granularity === 'mes'
                ? $this->sortKeyMonth($first['periodo'])
                : $first['periodo'];
            $secondKey = $granularity === 'mes'
                ? $this->sortKeyMonth($second['periodo'])
                : $second['periodo'];
            return strcmp($firstKey, $secondKey);
        });
        $resultRows = array_merge($datedRows, $undatedRow ? [$undatedRow] : []);

        return [
            'rows' => $resultRows,
            'totals' => $totals,
        ];
    }

    private function applyFilters($query, array $filters, string $column): void
    {
        $exactFilters = [
            'departamento' => 'departamento',
            'depto' => 'departamento',
            'material' => 'tipo_material',
            'aquisicao' => 'tipo_aquisicao',
            'verba' => 'verba',
            'moeda' => 'moeda',
            'fornecedor' => 'fornecedor',
        ];

        foreach ($exactFilters as $filter => $databaseColumn) {
            if (isset($filters[$filter]) && $filters[$filter] !== '') {
                $query->where($databaseColumn, '=', $filters[$filter]);
            }
        }

        if (isset($filters['ativo']) && $filters['ativo'] !== '') {
            $query->where('is_active', '=', (int) $filters['ativo']);
        }

        if (isset($filters['preco_min']) && $filters['preco_min'] !== '') {
            $query->where('preco', '>=', $filters['preco_min']);
        }

        $start = $filters['data_inicio'] ?? null;
        $end = $filters['data_fim'] ?? null;
        if ($start) {
            $query->whereRaw("TRIM(COALESCE($column, '')) >= ?", [$start]);
        }
        if ($end) {
            $query->whereRaw("TRIM(COALESCE($column, '')) <= ?", [$end]);
        }
    }

    public function dateColumn(string $base): string
    {
        return self::DATA_COLUMNS[$base] ?? self::DATA_COLUMNS['tombamento'];
    }

    private function formatPeriod(string $period, string $granularity): string
    {
        if ($granularity === 'mes' && strlen($period) >= 7) {
            return substr($period, 5, 2) . '/' . substr($period, 0, 4);
        }

        return substr($period, 0, 4);
    }

    private function sortKeyMonth(string $period): string
    {
        if (preg_match('/^(\d{2})\/(\d{4})$/', $period, $matches)) {
            return $matches[2] . '-' . $matches[1];
        }
        return $period;
    }
}
