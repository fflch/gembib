<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Item;
use Carbon\Carbon;
use App\Http\Requests\ItemRequest;
use Illuminate\Support\Facades\Auth;
use Rap2hpoutre\FastExcel\FastExcel;
use App\Utils\Util;
use PDF;
use DB;

class StlController extends Controller
{
    private $campos = Item::campos;
    private $status = Item::status;
    private $procedencia = Item::procedencia;
    private $tipo_material = Item::tipo_material;
    private $tipo_aquisicao = Item::tipo_aquisicao;

    private function search(Request $request){
        //selecionei apenas os campos essenciais para carregar na index do STL e para aparecerem no PDF
        $itens = Item::select(
            'id','autor','tombo','titulo','editora','status','ano','procedencia','sugerido_por',
            'is_active','preco','data_processado','data_processamento','data_tombamento','updated_at'
        )->orderByRaw('-tombo DESC');
        //status ou is_active <> 0 ou inativo
        if($request->has('campos')) {
            $campos = Item::campos;
            unset($campos['todos_campos']);
            //foreach responsável por varrer o select na index do STL
            foreach($request->campos as $key => $value) {
                $searchValue = trim((string) ($request->search[$key] ?? ''));
                if (!array_key_exists($value, $campos) && $value !== 'todos_campos') {
                    continue;
                }
                if ($value && $searchValue === '') {
                    $request->session()->flash('alert-danger','Insira um valor no campo de pesquisa!');
                    continue;
                }
                $itens->where(function ($query) use ($value, $searchValue, $campos) {
                    $words = preg_split('/\s+/', trim($searchValue), -1, PREG_SPLIT_NO_EMPTY);
                    $normal = implode('%', $words);
                    $reverse = implode('%', array_reverse($words));

                    $applyText = function ($fieldQuery, $field) use ($searchValue, $normal, $reverse) {
                        if (in_array($field, ['data_tombamento', 'updated_at'], true) && preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $searchValue)) {
                            $date = Carbon::createFromFormat('!d/m/Y', $searchValue);
                            if ($date && $date->format('d/m/Y') === $searchValue) {
                                $fieldQuery->whereDate($field, $date->format('Y-m-d'));
                            }
                            return;
                        }
                        $fieldQuery->where($field, 'LIKE', '%' . $normal . '%');
                        if ($reverse !== $normal) {
                            $fieldQuery->orWhere($field, 'LIKE', '%' . $reverse . '%');
                        }
                    };

                    if ($value === 'todos_campos') {
                        $query->where(function ($allFields) use ($campos, $applyText) {
                            foreach (array_keys($campos) as $field) {
                                $allFields->orWhere(function ($fieldQuery) use ($field, $applyText) {
                                    $applyText($fieldQuery, $field);
                                });
                            }
                        });
                    } else {
                        $applyText($query, $value);
                    }
                });
            }
        }

        $itens->when($request->status, function($query) use ($request) {
            $query->where('status', '=', $request->status);
        });

        $itens->when($request->procedencia, function($query) use ($request) {
            $query->where('procedencia', '=', $request->procedencia);
        });

        $itens->when($request->tipo_material, function($query) use ($request) {
            $query->where('tipo_material', '=', $request->tipo_material);
        });

        $itens->when($request->tipo_aquisicao, function($query) use ($request) {
            $query->where('tipo_aquisicao', '=', $request->tipo_aquisicao);
        });

        //data_processamento é a data em que entrou no status EM PROCESSAMENTO TÉCNICO
        $itens->when(($request->data_processamento_inicio) && ($request->data_processamento_fim), function($query) use ($request) {
            $from = $this->parseDateOrNull($request->data_processamento_inicio);
            $to = $this->parseDateOrNull($request->data_processamento_fim);
            if ($from && $to && $from <= $to) {
                $query->whereBetween('data_processamento', [$from, $to])->whereNotNull('data_processamento');
            }
        });

        //data_processamento é a data em que entrou no status PROCESSADO
        $itens->when(($request->data_processado_inicio) && ($request->data_processado_fim), function($query) use ($request) {
            $from = $this->parseDateOrNull($request->data_processado_inicio);
            $to = $this->parseDateOrNull($request->data_processado_fim);
            if ($from && $to && $from <= $to) {
                $query->whereBetween('data_processado', [$from, $to])->whereNotNull('data_processado');
            }
        });

        $itens->when(($request->data_tombamento_inicio) && ($request->data_tombamento_fim), function($query) use ($request) {
            $from = $this->parseDateOrNull($request->data_tombamento_inicio);
            $to = $this->parseDateOrNull($request->data_tombamento_fim);
            if ($from && $to && $from <= $to) {
                $query->whereBetween('data_tombamento', [$from, $to])->whereNotNull('data_tombamento');
            }
        });

        //data de aquisição e data de tombamento são a mesma coisa, os setores chamam por nomes diferentes e resultou numa confusão entre os termos
        $itens->when(($request->data_aquisicao_inicio) && ($request->data_aquisicao_fim), function($query) use ($request) {
            $from = $this->parseDateOrNull($request->data_aquisicao_inicio);
            $to = $this->parseDateOrNull($request->data_aquisicao_fim);
            if ($from && $to && $from <= $to) {
                $query->whereBetween('data_tombamento', [$from, $to])->whereNotNull('data_tombamento');
            }
        });
        return $itens;
    }

    public function index(Request $request){
        
        $this->authorize('stl');

        if($request->relatorio == 'relatorio'){
            return $this->reportItens($request);
        }

        if($request->excel == 'excel'){
            return $this->excel();
        }

        $query = $this->search($request)->paginate(15);

        return view('stl.index',[
            'campos'        => $this->campos,
            'query'         => $query,
            'quantidades'   => Util::quantidades($request),
            'procedencia'   => $this->procedencia,
            'tipo_material' => $this->tipo_material,
            'tipo_aquisicao'=> $this->tipo_aquisicao,
            'status'        => $this->status
        ]);
    }

    public function relatorio(Request $request) {
        $this->authorize('stl');
        return $this->reportItens($request);
    }

    private function reportItens(Request $request) {
        $datePairs = [
            'data_aquisicao' => ['data_aquisicao_inicio', 'data_aquisicao_fim'],
            'data_tombamento' => ['data_tombamento_inicio', 'data_tombamento_fim'],
            'data_processamento' => ['data_processamento_inicio', 'data_processamento_fim'],
            'data_processado' => ['data_processado_inicio', 'data_processado_fim'],
        ];
        foreach ($datePairs as $name => [$startKey, $endKey]) {
            $start = trim((string) $request->input($startKey, ''));
            $end = trim((string) $request->input($endKey, ''));
            if (($start === '') !== ($end === '')) {
                return back()->withInput()->withErrors([$startKey => 'Informe as duas datas do período.']);
            }
            if ($start !== '') {
                $from = $this->parseDateOrNull($start);
                $to = $this->parseDateOrNull($end);
                if (!$from || !$to) {
                    return back()->withInput()->withErrors([$startKey => 'As datas devem estar no formato DD/MM/AAAA.']);
                }
                if ($from > $to) {
                    return back()->withInput()->withErrors([$startKey => 'A data inicial não pode ser maior que a data final.']);
                }
            }
        }

        $query = $this->search($request);
        $itens = $query->get();
        if ($itens->isEmpty()) {
            return redirect('/stl')->withInput($request->query())->with('alert-danger', 'Nenhum item encontrado para os filtros informados.');
        }

        $processedQuery = (clone $query)
            ->where('status', 'Processado')
            ->whereNotNull('data_processado');
        $total = $processedQuery->get()->sum(function (Item $item) {
            $raw = $item->getRawOriginal('preco');
            return is_numeric($raw) ? (float) $raw : 0.0;
        });

        $pdf = PDF::loadView('pdfs.relatorioSTL', [
            'itens' => $itens,
            'total' => $total,
            'formattedTotal' => number_format($total, 2, ',', '.'),
        ])->setPaper('a4', 'landscape');
        $pdf->output();
        $canvas = $pdf->getDomPDF()->get_canvas();
        $canvas->page_text(
            $canvas->get_width() - 85,
            $canvas->get_height() - 20,
            "Página {PAGE_NUM} de {PAGE_COUNT}",
            null,
            8,
            array(0, 0, 0)
        );
        return $pdf->download('relatorioSTL.pdf');
    }

    private function parseDateOrNull(string $value): ?string
    {
        if (!preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $value)) {
            return null;
        }
        $date = Carbon::createFromFormat('!d/m/Y', $value);
        return $date && $date->format('d/m/Y') === $value ? $date->format('Y-m-d') : null;
    }

    public function excel(){
        $query = $this->search(request());
        $q = clone $query;
        if($q->count() > 10000){
            request()->session()->flash('alert-danger',"Não foi possível baixar o arquivo,
            limite de 10000 registros excedido");
            return redirect('/stl');
        }
        $export = new FastExcel($query->get());
        return $export->download(date("YmdHi").'gembib.xlsx');
    }
}
