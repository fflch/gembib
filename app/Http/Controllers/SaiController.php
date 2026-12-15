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

class SaiController extends Controller
{
    private $campos = Item::campos;
    private $status = Item::status;
    private $procedencia = Item::procedencia;
    private $tipo_material = Item::tipo_material;
    private $tipo_aquisicao = Item::tipo_aquisicao;

    private function search(Request $request){
        $itens = Item::orderBy('tombo', 'desc');

        if($request->has('campos')) {
            $campos = Item::campos;
            unset($campos['todos_campos']);
            //foreach responsável por varrer o select na index do SAI
            foreach($request->campos as $key => $value) {
                $itens->when(!is_null($value) && !is_null($request->search[$key]),
                    function($query) use ($request, $campos, $key, $value) {
                        $searchValue = trim((string) ($request->search[$key] ?? ''));
                        $words = preg_split('/\s+/', $searchValue, -1, PREG_SPLIT_NO_EMPTY);
                        $string = implode('%', $words);
                        $stringReverse = implode('%', array_reverse($words));
                        $applyText = function ($fieldQuery, $field) use ($string, $stringReverse) {
                            $fieldQuery->where($field, 'LIKE', '%' . $string . '%');
                            if ($stringReverse !== $string) {
                                $fieldQuery->orWhere($field, 'LIKE', '%' . $stringReverse . '%');
                            }
                        };
                        if ($value == 'todos_campos') {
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
                    }
                );
                if(!$request->search[$key] && $value){
                    request()->session()->flash('alert-danger','Insira um valor no campo de pesquisa!');
                }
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

        //data_processamento é a data em que entrou no status PROCESSADO
        $itens->when(($request->data_processamento_inicio) && ($request->data_processamento_fim), function($query) use ($request) {
            $from = $this->parseDateOrNull($request->data_processamento_inicio);
            $to = $this->parseDateOrNull($request->data_processamento_fim);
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

        $itens->when(($request->data_sugestao_inicio) && ($request->data_sugestao_fim), function($query) use ($request) {
            $from = $this->parseDateOrNull($request->data_sugestao_inicio);
            $to = $this->parseDateOrNull($request->data_sugestao_fim);
            if ($from && $to && $from <= $to) {
                $query->whereBetween('data_sugestao', [$from, $to])->whereNotNull('data_sugestao');
            }
        });
        return $itens;
    }

    public function index(Request $request){
        $this->authorize('sai');

        if($request->relatorio == 'relatorio'){
            return $this->reportItens($request);
        }

        if($request->excel == 'excel'){
            return $this->excel();
        }

        $query = $this->search($request)->paginate(15);

        return view('sai.index',[
            'campos'        => $this->campos,
            'query'         => $query,
            'quantidades'   => Util::quantidades($request),
            'procedencia'   => $this->procedencia,
            'tipo_material' => $this->tipo_material,
            'tipo_aquisicao'=> $this->tipo_aquisicao,
            'status'        => $this->status
        ]);
    }

    private function reportItens(Request $request) {
        $datePairs = [
            ['data_sugestao_inicio', 'data_sugestao_fim'],
            ['data_processamento_inicio', 'data_processamento_fim'],
            ['data_tombamento_inicio', 'data_tombamento_fim'],
            ['data_aquisicao_inicio', 'data_aquisicao_fim'],
        ];
        foreach ($datePairs as [$startKey, $endKey]) {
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
            return redirect('/sai')->withInput($request->query())->with('alert-danger', 'Nenhum item encontrado para os filtros informados.');
        }
        $total = $itens->sum(function (Item $item) {
            $raw = $item->getRawOriginal('preco');
            return is_numeric($raw) ? (float) $raw : 0.0;
        });
        $titulo = 'RELATÓRIO SAI';
        $orientacao = 'landscape';
        $logo = public_path('images/logo.png');

        $pdf = PDF::loadView('pdfs.relatorioSAI', [
            'itens' => $itens,
            'titulo' => $titulo,
            'total' => $total,
            'formattedTotal' => number_format($total, 2, ',', '.'),
            'orientacao' => $orientacao,
            'logo' => $logo,
        ])
            ->setPaper('a4', $orientacao);
        $pdf->output();
        $dom_pdf = $pdf->getDomPDF();

        $canvas = $dom_pdf ->get_canvas();
        //A função abaixo serve para colocar o marcador de página na relatorioSTL
        $canvas->page_text(0, 0, "Page {PAGE_NUM} of {PAGE_COUNT}", null, 10, array(0, 0, 0));
        return $pdf->download('relatorioSAI.pdf',[
            'itens' => $itens,
        ]);
    }

    //O excel será criado com todos os campos do Item, caso seja necessário remover algum campo do excel, será necessária a inclusão de um select na criação do $itens na search
    public function excel(){
        $query = $this->search(request());
        $q = clone $query;
        if($q->count() > 10000){
            request()->session()->flash('alert-danger',"Não foi possível baixar o arquivo,
            limite de 10000 registros excedido");
            return redirect('/sai');
        }
        $export = new FastExcel($query->get());
        return $export->download(date("YmdHi").'gembib.xlsx');
    }

    private function parseDateOrNull(string $value): ?string
    {
        if (!preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $value)) {
            return null;
        }
        $date = Carbon::createFromFormat('!d/m/Y', $value);
        return $date && $date->format('d/m/Y') === $value ? $date->format('Y-m-d') : null;
    }
}
