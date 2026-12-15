@extends('laravel-usp-theme::master')

@section('content')
<style>
.sp-report { --sp-blue:#2d7ff9; --sp-orange:#f5a623; --sp-green:#27ae60; --sp-dark:#22303f; }
.sp-report .sp-header { display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; }
.sp-report .sp-subtitle { color:#59636e; margin-bottom:1rem; }
.sp-cards { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:12px; margin:18px 0; }
.sp-card { background:#fff; border:1px solid #dde2e8; border-radius:6px; border-top:4px solid var(--sp-dark); padding:14px; min-height:108px; }
.sp-card.sp-blue { border-top-color:var(--sp-blue); } .sp-card.sp-orange { border-top-color:var(--sp-orange); }
.sp-card.sp-green { border-top-color:var(--sp-green); } .sp-card.sp-dark { border-top-color:var(--sp-dark); }
.sp-card .sp-label { color:#59636e; font-size:.9rem; } .sp-card .sp-value { font-size:2rem; line-height:1.1; font-weight:700; }
.sp-card .sp-percent,.sp-card .sp-note { color:#777; font-size:.85rem; margin-top:5px; }
.sp-distribution { background:#fff; border:1px solid #dde2e8; border-radius:6px; padding:14px; margin-bottom:18px; }
.sp-bar { height:22px; display:flex; overflow:hidden; border-radius:11px; background:#eef1f4; }
.sp-bar span { display:block; height:100%; } .sp-bar .sp-blue-bg { background:var(--sp-blue); }
.sp-bar .sp-orange-bg { background:var(--sp-orange); } .sp-bar .sp-green-bg { background:var(--sp-green); }
.sp-bar .sp-dark-bg { background:var(--sp-dark); }
.sp-legend { display:flex; flex-wrap:wrap; gap:18px; margin-top:10px; color:#59636e; }
.sp-marker { display:inline-block; width:10px; height:10px; border-radius:50%; margin-right:5px; }
.sp-table th { background:var(--sp-dark); color:#fff; } .sp-table th,.sp-table td { text-align:right; }
.sp-table th:first-child,.sp-table td:first-child { text-align:left; } .sp-table .sp-semdata { font-style:italic; }
.sp-table .sp-total { font-weight:700; background:#f5f6f8; }
.sp-filters { background:#f8f9fa; border:1px solid #e2e6ea; border-radius:6px; padding:14px; }
@media (max-width:900px) { .sp-cards { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media (max-width:560px) {
  .sp-header { flex-direction:column; } .sp-cards { grid-template-columns:1fr; }
  .sp-header .btn { width:100%; } .sp-table { font-size:.82rem; }
}
</style>
<div class="container sp-report">
  <div class="sp-header">
    <div>
      <h3>Tombados, Em Processamento e Processados</h3>
      <div class="sp-subtitle">{{ $subtitulo }}</div>
    </div>
    <a class="btn btn-outline-primary" href="{{ route('relatorios.status-periodo.pdf', request()->query()) }}">Gerar PDF</a>
  </div>

  <form method="GET" action="{{ route('relatorios.status-periodo') }}" class="sp-filters">
    <div class="form-row">
      <div class="form-group col-md-3">
        <label for="data_campo">Base do período</label>
        <select id="data_campo" name="data_campo" class="form-control">
          <option value="tombamento" @selected($filters['data_campo']==='tombamento')>Data de Tombamento</option>
          <option value="processamento" @selected($filters['data_campo']==='processamento')>Data de Processamento (Entrada)</option>
          <option value="processado" @selected($filters['data_campo']==='processado')>Data Processado (Saída)</option>
        </select>
      </div>
      <div class="form-group col-md-2"><label for="data_inicio">De</label><input type="date" id="data_inicio" name="data_inicio" class="form-control" value="{{ $filters['data_inicio'] }}"></div>
      <div class="form-group col-md-2"><label for="data_fim">Até</label><input type="date" id="data_fim" name="data_fim" class="form-control" value="{{ $filters['data_fim'] }}"></div>
      <div class="form-group col-md-3">
        <label for="departamento">Departamento</label>
        <select id="departamento" name="departamento" class="form-control">
          <option value="">Todos</option>
          @foreach($departamentos as $departamento)
            <option value="{{ $departamento }}" @selected($filters['departamento']===$departamento)>{{ $departamento }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group col-md-2 d-flex align-items-end gap-2">
        <button type="submit" class="btn btn-primary mr-2">Gerar relatório</button>
        <a href="{{ route('relatorios.status-periodo') }}" class="btn btn-secondary">Limpar</a>
      </div>
    </div>
    @php
      $advancedActive = collect(['periodo','material','aquisicao','verba','moeda','ativo','situacao','fornecedor','preco_min'])
        ->contains(fn($key) => ($filters[$key] ?? '') !== '' && ($key !== 'periodo' || ($filters[$key] ?? 'ano') === 'mes'));
    @endphp
    <button class="btn btn-link px-0" type="button" data-toggle="collapse" data-target="#spMaisFiltros" aria-expanded="{{ $advancedActive ? 'true' : 'false' }}" aria-controls="spMaisFiltros">Mais filtros</button>
    <div class="collapse {{ $advancedActive ? 'show' : '' }}" id="spMaisFiltros">
      <div class="form-row">
        <div class="form-group col-md-2"><label for="periodo">Granularidade</label><select id="periodo" name="periodo" class="form-control"><option value="ano" @selected($filters['periodo']==='ano')>Ano</option><option value="mes" @selected($filters['periodo']==='mes')>Mês</option></select></div>
        <div class="form-group col-md-2"><label for="material">Tipo de material</label><select id="material" name="material" class="form-control"><option value="">Todos</option>@foreach($materiais as $value)<option value="{{ $value }}" @selected($filters['material']===$value)>{{ $value }}</option>@endforeach</select></div>
        <div class="form-group col-md-2"><label for="aquisicao">Tipo de aquisição</label><select id="aquisicao" name="aquisicao" class="form-control"><option value="">Todos</option>@foreach($aquisicoes as $value)<option value="{{ $value }}" @selected($filters['aquisicao']===$value)>{{ $value }}</option>@endforeach</select></div>
        <div class="form-group col-md-2"><label for="verba">Verba</label><select id="verba" name="verba" class="form-control"><option value="">Todas</option>@foreach($verbas as $value)<option value="{{ $value }}" @selected($filters['verba']===$value)>{{ $value }}</option>@endforeach</select></div>
        <div class="form-group col-md-2"><label for="moeda">Moeda</label><select id="moeda" name="moeda" class="form-control"><option value="">Todas</option>@foreach($moedas as $value)<option value="{{ $value }}" @selected($filters['moeda']===$value)>{{ $value }}</option>@endforeach</select></div>
        <div class="form-group col-md-2"><label for="ativo">Situação</label><select id="ativo" name="ativo" class="form-control"><option value="">Ativos e inativos</option><option value="1" @selected($filters['ativo']==='1')>Ativos</option><option value="0" @selected($filters['ativo']==='0')>Inativos</option></select></div>
        <div class="form-group col-md-3"><label for="fornecedor">Fornecedor</label><input type="text" id="fornecedor" name="fornecedor" class="form-control" value="{{ $filters['fornecedor'] }}"></div>
        <div class="form-group col-md-3"><label for="preco_min">Preço mínimo</label><input type="number" id="preco_min" name="preco_min" step="0.01" min="0" class="form-control" value="{{ $filters['preco_min'] }}"></div>
      </div>
    </div>
  </form>

  @php
    $tombados = $totals['tombado'];
    $percent = fn($value) => $tombados > 0 ? number_format(($value * 100) / $tombados, 1, ',', '.') . '%' : '0,0%';
  @endphp
  <div class="sp-cards">
    <div class="sp-card sp-blue"><div class="sp-label">Aguardando processamento</div><div class="sp-value">{{ number_format($totals['aguardando'],0,',','.') }}</div><div class="sp-percent">{{ $percent($totals['aguardando']) }} do total</div></div>
    <div class="sp-card sp-orange"><div class="sp-label">Em Processamento Técnico</div><div class="sp-value">{{ number_format($totals['em_processamento'],0,',','.') }}</div><div class="sp-percent">{{ $percent($totals['em_processamento']) }} do total</div></div>
    <div class="sp-card sp-green"><div class="sp-label">Processado</div><div class="sp-value">{{ number_format($totals['processado'],0,',','.') }}</div><div class="sp-percent">{{ $percent($totals['processado']) }} do total</div></div>
    <div class="sp-card sp-dark"><div class="sp-label">Total no período</div><div class="sp-value">{{ number_format($totals['total'],0,',','.') }}</div><div class="sp-note">{{ $filters['data_inicio'] || $filters['data_fim'] ? 'itens com data no período' : 'itens no acervo (com e sem data)' }}</div></div>
  </div>

  <div class="sp-distribution">
    <h5>Distribuição por situação</h5>
    <div class="sp-bar">
      @if($tombados>0)
        @foreach([['aguardando','sp-blue-bg'],['em_processamento','sp-orange-bg'],['processado','sp-green-bg'],['outros','sp-dark-bg']] as [$key,$class])
          @if($totals[$key]>0)<span class="{{ $class }}" style="width:{{ ($totals[$key]*100)/$tombados }}%"></span>@endif
        @endforeach
      @endif
    </div>
    <div class="sp-legend">
      <span><i class="sp-marker" style="background:#2d7ff9"></i>Aguardando · {{ number_format($totals['aguardando'],0,',','.') }}</span>
      <span><i class="sp-marker" style="background:#f5a623"></i>Em Processamento · {{ number_format($totals['em_processamento'],0,',','.') }}</span>
      <span><i class="sp-marker" style="background:#27ae60"></i>Processado · {{ number_format($totals['processado'],0,',','.') }}</span>
      @if($totals['outros']>0)<span><i class="sp-marker" style="background:#22303f"></i>Outros status · {{ number_format($totals['outros'],0,',','.') }}</span>@endif
    </div>
  </div>

  @if(count($rows)===0)
    <div class="alert alert-info">Nenhum registro com os filtros selecionados.</div>
  @else
  <div class="table-responsive">
    <table class="table table-bordered table-striped sp-table">
      <thead><tr><th>Período</th><th>Tombado</th><th>Aguardando Processamento</th><th>Em Processamento Técnico</th><th>Processado</th><th>Outros status</th><th>Total</th></tr></thead>
      <tbody>
      @foreach($rows as $row)
        <tr class="{{ $row['sem_data']?'sp-semdata':'' }}"><td>{{ $row['periodo'] }}</td><td>{{ number_format($row['tombado'],0,',','.') }}</td><td>{{ number_format($row['aguardando'],0,',','.') }}</td><td>{{ number_format($row['em_processamento'],0,',','.') }}</td><td>{{ number_format($row['processado'],0,',','.') }}</td><td>{{ number_format($row['outros'],0,',','.') }}</td><td>{{ number_format($row['total'],0,',','.') }}</td></tr>
      @endforeach
      </tbody>
      <tfoot><tr class="sp-total"><td>TOTAL</td><td>{{ number_format($totals['tombado'],0,',','.') }}</td><td>{{ number_format($totals['aguardando'],0,',','.') }}</td><td>{{ number_format($totals['em_processamento'],0,',','.') }}</td><td>{{ number_format($totals['processado'],0,',','.') }}</td><td>{{ number_format($totals['outros'],0,',','.') }}</td><td>{{ number_format($totals['total'],0,',','.') }}</td></tr></tfoot>
    </table>
  </div>
  @endif

  <small class="text-muted">
    Tombo preenchido identifica um item tombado. Itens sem tombo aparecem apenas no Total.
    @if(!$filters['data_inicio'] && !$filters['data_fim']) A linha “Sem data” reúne datas vazias ou fora da faixa válida. @endif
    @if($filters['data_campo'] !== 'tombamento') Os totais mudam porque a base do período é a data de {{ $filters['data_campo'] === 'processamento' ? 'processamento (entrada)' : 'processado (saída)' }}. @endif
  </small>
</div>
@endsection
