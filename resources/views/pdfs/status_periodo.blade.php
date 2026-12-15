<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <style>
    @page { margin: 24px 28px 42px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #263238; }
    .header { width: 100%; border-collapse: collapse; border-bottom: 2px solid #1769aa; margin-bottom: 8px; }
    .header td { vertical-align: middle; padding: 0 0 6px; }
    .logo-cell { width: 86px; }
    .logo { width: 78px; height: auto; }
    .heading { padding-left: 8px !important; }
    .heading-title { color: #1769aa; font-size: 14px; font-weight: bold; margin-bottom: 2px; }
    .heading-subtitle { color: #687782; font-size: 7px; }
    .filter-summary { color: #59636e; font-size: 7px; margin: 0 0 8px; }
    .summary { page-break-inside: avoid; }
    .cards { width: 100%; border-collapse: separate; border-spacing: 3px 0; margin: 0 -3px 7px; }
    .card { border: 1px solid #d5dce2; border-top: 3px solid #22303f; padding: 5px 6px; width: 25%; }
    .card.blue { border-top-color: #2d7ff9; }
    .card.orange { border-top-color: #f5a623; }
    .card.green { border-top-color: #27ae60; }
    .card.dark { border-top-color: #22303f; background: #22303f; color: #fff; }
    .label { color: #59636e; font-size: 6px; font-weight: bold; text-transform: uppercase; }
    .dark .label, .dark .percent { color: #d7e0e8; }
    .value { font-size: 14px; line-height: 17px; font-weight: bold; }
    .blue .value { color: #2d7ff9; }
    .orange .value { color: #f5a623; }
    .green .value { color: #27ae60; }
    .percent { color: #777; font-size: 6px; }
    .distribution { border: 1px solid #d5dce2; padding: 6px; margin-bottom: 6px; page-break-inside: avoid; }
    .distribution-title { font-weight: bold; margin-bottom: 5px; }
    .bar { width: 100%; height: 8px; background: #eef1f4; }
    .bar span { float: left; height: 8px; }
    .blue-bg { background: #2d7ff9; }
    .orange-bg { background: #f5a623; }
    .green-bg { background: #27ae60; }
    .dark-bg { background: #22303f; }
    .legend { margin-top: 5px; font-size: 6px; color: #59636e; }
    .legend-item { margin-right: 10px; white-space: nowrap; }
    .marker { display: inline-block; width: 6px; height: 6px; margin-right: 3px; }
    .note { color: #687782; font-size: 6px; line-height: 1.35; margin: 5px 0 7px; }
    table.data { width: 100%; border-collapse: collapse; font-size: 7px; }
    table.data thead { display: table-header-group; }
    table.data th { background: #1769aa; color: #fff; padding: 4px 3px; text-align: right; }
    table.data td { border-bottom: 1px solid #dfe3e6; padding: 3px; text-align: right; }
    table.data th:first-child, table.data td:first-child { text-align: left; }
    table.data tbody tr:nth-child(even) { background: #f3f5f7; }
    .semdata { font-style: italic; }
    .total { font-weight: bold; background: #e7edf2; border-top: 2px solid #1769aa; }
    .footer { position: fixed; bottom: -25px; left: 0; right: 0; text-align: center; color: #8a969f; font-size: 6px; }
  </style>
</head>
<body>
  <table class="header">
    <tr>
      <td class="logo-cell"><img class="logo" src="{{ $logo }}" alt="FFLCH-USP"></td>
      <td class="heading">
        <div class="heading-title">Relatórios GEMBIB</div>
        <div class="heading-subtitle">Relatórios GEMBIB — Acervo Bibliográfico · {{ $dataGeracao }}</div>
      </td>
    </tr>
  </table>
  <div class="filter-summary">{{ $subtitulo }}</div>

  @php
    $tombados = $totals['tombado'];
    $percent = fn($value) => $tombados > 0
      ? number_format(($value * 100) / $tombados, 1, ',', '.') . '%'
      : '0,0%';
  @endphp

  <div class="summary">
    <table class="cards">
      <tr>
        <td class="card blue">
          <div class="label">Aguardando processamento</div>
          <div class="value">{{ number_format($totals['aguardando'], 0, ',', '.') }}</div>
          <div class="percent">{{ $percent($totals['aguardando']) }} do total</div>
        </td>
        <td class="card orange">
          <div class="label">Em processamento técnico</div>
          <div class="value">{{ number_format($totals['em_processamento'], 0, ',', '.') }}</div>
          <div class="percent">{{ $percent($totals['em_processamento']) }} do total</div>
        </td>
        <td class="card green">
          <div class="label">Processado</div>
          <div class="value">{{ number_format($totals['processado'], 0, ',', '.') }}</div>
          <div class="percent">{{ $percent($totals['processado']) }} do total</div>
        </td>
        <td class="card dark">
          <div class="label">Total no período</div>
          <div class="value">{{ number_format($totals['total'], 0, ',', '.') }}</div>
          <div class="percent">{{ $filters['data_inicio'] || $filters['data_fim'] ? 'itens com data no período' : 'itens no acervo (com e sem data)' }}</div>
        </td>
      </tr>
    </table>

    <div class="distribution">
      <div class="distribution-title">Distribuição por situação</div>
      <div class="bar">
        @if($tombados > 0)
          @if($totals['aguardando'] > 0)<span class="blue-bg" style="width:{{ ($totals['aguardando'] * 100) / $tombados }}%"></span>@endif
          @if($totals['em_processamento'] > 0)<span class="orange-bg" style="width:{{ ($totals['em_processamento'] * 100) / $tombados }}%"></span>@endif
          @if($totals['processado'] > 0)<span class="green-bg" style="width:{{ ($totals['processado'] * 100) / $tombados }}%"></span>@endif
          @if($totals['outros'] > 0)<span class="dark-bg" style="width:{{ ($totals['outros'] * 100) / $tombados }}%"></span>@endif
        @endif
      </div>
      <div class="legend">
        <span class="legend-item"><i class="marker blue-bg"></i>Aguardando · {{ number_format($totals['aguardando'], 0, ',', '.') }}</span>
        <span class="legend-item"><i class="marker orange-bg"></i>Em Processamento · {{ number_format($totals['em_processamento'], 0, ',', '.') }}</span>
        <span class="legend-item"><i class="marker green-bg"></i>Processado · {{ number_format($totals['processado'], 0, ',', '.') }}</span>
        @if($totals['outros'] > 0)
          <span class="legend-item"><i class="marker dark-bg"></i>Outros status · {{ number_format($totals['outros'], 0, ',', '.') }}</span>
        @endif
      </div>
    </div>
  </div>

  <div class="note">
    Tombo preenchido identifica item tombado; item sem tombo aparece apenas no Total.
    @if(!$filters['data_inicio'] && !$filters['data_fim'])
      A linha “Sem data” reúne datas vazias ou fora da faixa válida.
    @endif
    @if($filters['data_campo'] !== 'tombamento')
      Os totais refletem a base de data selecionada.
    @endif
  </div>

  @if(count($rows) === 0)
    <p>Nenhum registro com os filtros selecionados.</p>
  @else
    <table class="data">
      <thead>
        <tr>
          <th style="width:9%">Período</th>
          <th style="width:9%">Tombado</th>
          <th style="width:17%">Aguardando Processamento</th>
          <th style="width:19%">Em Processamento Técnico</th>
          <th style="width:10%">Processado</th>
          <th style="width:13%">Outros status</th>
          <th style="width:8%">Total</th>
        </tr>
      </thead>
      <tbody>
        @foreach($rows as $row)
          <tr class="{{ $row['sem_data'] ? 'semdata' : '' }}">
            <td>{{ $row['periodo'] }}</td>
            <td>{{ number_format($row['tombado'], 0, ',', '.') }}</td>
            <td>{{ number_format($row['aguardando'], 0, ',', '.') }}</td>
            <td>{{ number_format($row['em_processamento'], 0, ',', '.') }}</td>
            <td>{{ number_format($row['processado'], 0, ',', '.') }}</td>
            <td>{{ number_format($row['outros'], 0, ',', '.') }}</td>
            <td>{{ number_format($row['total'], 0, ',', '.') }}</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr class="total">
          <td>TOTAL</td>
          <td>{{ number_format($totals['tombado'], 0, ',', '.') }}</td>
          <td>{{ number_format($totals['aguardando'], 0, ',', '.') }}</td>
          <td>{{ number_format($totals['em_processamento'], 0, ',', '.') }}</td>
          <td>{{ number_format($totals['processado'], 0, ',', '.') }}</td>
          <td>{{ number_format($totals['outros'], 0, ',', '.') }}</td>
          <td>{{ number_format($totals['total'], 0, ',', '.') }}</td>
        </tr>
      </tfoot>
    </table>
  @endif

  <div class="footer">Sistema de Relatórios e Estatísticas GEMBIB — gerado em {{ $dataGeracao }}.</div>
</body>
</html>
