<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Item;
use Carbon\Carbon;
use PDF;
use DB;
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
      $data_relatorio = Carbon::now()->format('d-m-Y');
      
      //na relatorio.pdf existem as variáveis titulo e titulo_relatorio. A titulo é utilizada para a pesquisa e a titulo_relatorio dará nome ao relatório criado
      $request->validate([
          'cod_impressao'  => 'required',
          'titulo_relatorio'  => 'required'
      ]);
      $titulo_relatorio = $request->titulo_relatorio;
      $itens = Item::where('cod_impressao', $request->cod_impressao)->get();
      
      $soma = DB::table('itens')->select('preco')->where('cod_impressao', $request->cod_impressao)->get();
      $total = $soma->sum('preco');

      $pdf = PDF::loadView('pdfs.relatorio', compact('itens','titulo_relatorio','total', 'data_relatorio'));
      $pdf->output();
      $dom_pdf = $pdf->getDomPDF();

      $canvas = $dom_pdf ->get_canvas();
      $canvas->page_text(0, 0, "Página {PAGE_NUM} de {PAGE_COUNT} - Data: $data_relatorio", null, 10, array(0, 0, 0));
      return $pdf->download('relatorio.pdf');
    }
}
