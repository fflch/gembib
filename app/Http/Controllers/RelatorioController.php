<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Item;
use Carbon\Carbon;
use PDF;
use DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use App\Services\StatusPeriodoReportService;

class RelatorioController extends Controller
{
    public function statusPeriodo(Request $request, StatusPeriodoReportService $report)
    {
        $this->authorize('ambos');

        $filters = $this->validatedStatusPeriodoFilters($request);
        $result = $report->statusPeriodo($filters);

        return view('relatorios.status_periodo', [
            'filters' => $filters,
            'rows' => $result['rows'],
            'totals' => $result['totals'],
            'subtitulo' => $this->statusPeriodoSubtitle($filters),
            'departamentos' => Item::departamento,
            'materiais' => Item::tipo_material,
            'aquisicoes' => Item::tipo_aquisicao,
            'verbas' => Item::verba,
            'moedas' => Item::moeda,
        ]);
    }

    public function statusPeriodoPdf(Request $request, StatusPeriodoReportService $report)
    {
        $this->authorize('ambos');

        $filters = $this->validatedStatusPeriodoFilters($request);
        $result = $report->statusPeriodo($filters);

        $pdf = PDF::loadView('pdfs.status_periodo', [
            'filters' => $filters,
            'rows' => $result['rows'],
            'totals' => $result['totals'],
            'subtitulo' => $this->statusPeriodoSubtitle($filters),
            'dataGeracao' => now()->format('d/m/Y H:i'),
            'logo' => public_path('images/logo.png'),
        ]);

        return $pdf->setPaper('a4', 'portrait')
            ->download('relatorio-status_periodo.pdf');
    }

    private function validatedStatusPeriodoFilters(Request $request): array
    {
        $filters = [
            'data_campo' => $request->input('data_campo', 'tombamento'),
            'data_inicio' => $this->validDateOrNull($request->input('data_inicio')),
            'data_fim' => $this->validDateOrNull($request->input('data_fim')),
            'departamento' => trim((string) $request->input('departamento', '')),
            'material' => trim((string) $request->input('material', '')),
            'aquisicao' => trim((string) $request->input('aquisicao', '')),
            'verba' => trim((string) $request->input('verba', '')),
            'moeda' => trim((string) $request->input('moeda', '')),
            'situacao' => trim((string) $request->input('situacao', '')),
            'ativo' => trim((string) $request->input('ativo', $request->input('situacao', ''))),
            'fornecedor' => trim((string) $request->input('fornecedor', '')),
            'preco_min' => trim((string) $request->input('preco_min', '')),
            'periodo' => $request->input('periodo', 'ano') === 'mes' ? 'mes' : 'ano',
        ];

        if (!in_array($filters['data_campo'], ['tombamento', 'processamento', 'processado'], true)) {
            $filters['data_campo'] = 'tombamento';
        }

        if ($filters['data_inicio'] && $filters['data_fim'] && $filters['data_inicio'] > $filters['data_fim']) {
            [$filters['data_inicio'], $filters['data_fim']] = [$filters['data_fim'], $filters['data_inicio']];
        }

        return $filters;
    }

    private function validDateOrNull($value): ?string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));
        return checkdate($month, $day, $year) ? $value : null;
    }

    private function statusPeriodoSubtitle(array $filters): string
    {
        $period = 'Todo o período';
        if ($filters['data_inicio'] && $filters['data_fim']) {
            $period = Carbon::createFromFormat('Y-m-d', $filters['data_inicio'])->format('d/m/Y')
                . ' a ' . Carbon::createFromFormat('Y-m-d', $filters['data_fim'])->format('d/m/Y');
        } elseif ($filters['data_inicio']) {
            $period = 'A partir de ' . Carbon::createFromFormat('Y-m-d', $filters['data_inicio'])->format('d/m/Y');
        } elseif ($filters['data_fim']) {
            $period = 'Até ' . Carbon::createFromFormat('Y-m-d', $filters['data_fim'])->format('d/m/Y');
        }

        $bases = [
            'tombamento' => 'Data de Tombamento',
            'processamento' => 'Data de Processamento (Entrada)',
            'processado' => 'Data Processado (Saída)',
        ];
        $situacao = 'Ativos e inativos';
        if ($filters['ativo'] === '1') {
            $situacao = 'Somente ativos';
        } elseif ($filters['ativo'] === '0') {
            $situacao = 'Somente inativos';
        }

        return $period . ' · Base: ' . $bases[$filters['data_campo']] . ' · ' . $situacao;
    }

    public function formItensPorPeriodo()
    {
        $this->authorize('ambos');

        return view('relatorios.itens_por_periodo', [
            'quantidade' => null,
            'dataInicio' => old('data_inicio', ''),
            'dataFim' => old('data_fim', ''),
        ]);
    }

    public function itensPorPeriodo(Request $request)
    {
        $this->authorize('ambos');

        $periodo = $request->validate([
            'data_inicio' => 'required|date_format:Y-m-d',
            'data_fim' => 'required|date_format:Y-m-d|after_or_equal:data_inicio',
        ], [
            'data_inicio.required' => 'Informe a data inicial.',
            'data_inicio.date_format' => 'A data inicial deve ser válida.',
            'data_fim.required' => 'Informe a data final.',
            'data_fim.date_format' => 'A data final deve ser válida.',
            'data_fim.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
        ]);

        $quantidade = Item::whereDate('created_at', '>=', $periodo['data_inicio'])
            ->whereDate('created_at', '<=', $periodo['data_fim'])
            ->count();

        return view('relatorios.itens_por_periodo', [
            'quantidade' => $quantidade,
            'dataInicio' => $periodo['data_inicio'],
            'dataFim' => $periodo['data_fim'],
        ]);
    }

    public function form(){
        $this->authorize('ambos');
        return view('relatorios');
    }

    public function show(Request $request){
      $this->authorize('ambos');
      $validated = $request->validate([
          'titulo_relatorio' => ['required', 'string', 'max:255'],
          'cod_impressao' => ['required', 'string', 'max:255'],
          'orientacao' => ['nullable', 'in:portrait,landscape'],
          'titulo' => ['nullable', 'string', 'max:255'],
          'autor' => ['nullable', 'string', 'max:255'],
          'tombo' => ['nullable', 'string', 'max:255'],
          'observacao' => ['nullable', 'string', 'max:255'],
          'verba' => ['nullable', 'string', 'max:255'],
          'processo' => ['nullable', 'string', 'max:255'],
          'data_sugestao_inicio' => ['nullable', 'string'],
          'data_sugestao_fim' => ['nullable', 'string'],
          'data_tombamento_inicio' => ['nullable', 'string'],
          'data_tombamento_fim' => ['nullable', 'string'],
          'data_processamento_inicio' => ['nullable', 'string'],
          'data_processamento_fim' => ['nullable', 'string'],
      ], [
          'titulo_relatorio.required' => 'Informe o título do relatório.',
          'cod_impressao.required' => 'Informe o código de impressão.',
      ]);

      $dateFields = [
          'data_sugestao' => ['data_sugestao_inicio', 'data_sugestao_fim'],
          'data_tombamento' => ['data_tombamento_inicio', 'data_tombamento_fim'],
          'data_processamento' => ['data_processamento_inicio', 'data_processamento_fim'],
      ];
      $parsedDates = [];
      foreach ($dateFields as $column => [$startKey, $endKey]) {
          foreach ([$startKey, $endKey] as $key) {
              $value = trim((string) ($validated[$key] ?? ''));
              if ($value === '') {
                  $parsedDates[$key] = null;
                  continue;
              }
              $date = $this->parseBrazilianDate($value);
              if (!$date) {
                  return back()->withInput()->withErrors([$key => 'A data deve estar no formato DD/MM/AAAA.']);
              }
              $parsedDates[$key] = $date->format('Y-m-d');
          }
          $start = $parsedDates[$startKey];
          $end = $parsedDates[$endKey];
          if ($start && $end && $start > $end) {
              return back()->withInput()->withErrors([$startKey => 'A data inicial não pode ser maior que a data final.']);
          }
      }

      $query = Item::query()->where('cod_impressao', $validated['cod_impressao']);
      $this->applyAcquisitionProfileScope($query);

      foreach (['titulo', 'autor', 'tombo', 'observacao', 'verba', 'processo'] as $field) {
          $value = trim((string) ($validated[$field] ?? ''));
          if ($value !== '') {
              $query->where($field, 'LIKE', '%' . $value . '%');
          }
      }

      foreach ($dateFields as $column => [$startKey, $endKey]) {
          $start = $parsedDates[$startKey];
          $end = $parsedDates[$endKey];
          if ($start) {
              $query->whereDate($column, '>=', $start);
          }
          if ($end) {
              $query->whereDate($column, '<=', $end);
          }
      }

      $itens = $query->orderBy('id')->get();
      if ($itens->isEmpty()) {
          return back()->withInput()->with('alert-danger', 'Nenhum item encontrado para os filtros informados.');
      }

      $total = $itens->sum(function (Item $item) {
          $raw = $item->getRawOriginal('preco');
          return is_numeric($raw) ? (float) $raw : 0.0;
      });
      $formattedTotal = number_format($total, 2, ',', '.');
      $data_relatorio = Carbon::now()->format('d-m-Y');
      $titulo_relatorio = $validated['titulo_relatorio'];
      $orientacao = $validated['orientacao'] ?? 'portrait';

      $pdf = PDF::loadView('pdfs.relatorio', compact('itens', 'titulo_relatorio', 'total', 'formattedTotal', 'data_relatorio', 'orientacao'))
          ->setPaper('a4', $orientacao);
      $pdf->output();
      $dom_pdf = $pdf->getDomPDF();

      $canvas = $dom_pdf ->get_canvas();
      $canvas->page_text(
          $canvas->get_width() - 150,
          $canvas->get_height() - 20,
          "Página {PAGE_NUM} de {PAGE_COUNT} - Data: $data_relatorio",
          null,
          8,
          array(0, 0, 0)
      );
      return $pdf->download('relatorio.pdf');
    }

    private function parseBrazilianDate(string $value): ?Carbon
    {
        if (!preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $value)) {
            return null;
        }
        $date = Carbon::createFromFormat('!d/m/Y', $value);
        return $date && $date->format('d/m/Y') === $value ? $date : null;
    }

    private function applyAcquisitionProfileScope($query): void
    {
        $user = Auth::user();
        if (!$user || Gate::allows('admin')) {
            return;
        }

        $isSai = Gate::allows('sai');
        $isStl = Gate::allows('stl');
        if ($isStl && !$isSai) {
            $query->where(function ($scope) {
                $scope->whereIn('status', ['Em Processamento Técnico', 'Processado'])
                    ->orWhereNull('status');
            });
        } elseif ($isSai && !$isStl) {
            $query->where(function ($scope) {
                $scope->whereIn('status', ['Sugestão', 'Em Cotação', 'Negado', 'Em Licitação', 'Em Tombamento', 'Tombado'])
                    ->orWhereNull('status');
            });
        }
    }
}
