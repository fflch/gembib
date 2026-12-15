@php
    $orientacaoInformada = strtolower(trim((string) ($orientacao ?? 'portrait')));
    $orientacaoPagina = in_array($orientacaoInformada, ['portrait', 'landscape'], true)
        ? $orientacaoInformada
        : 'portrait';
    $modoPaisagem = $orientacaoPagina === 'landscape';
    $tituloPdf = trim((string) ($titulo_relatorio ?? '')) ?: 'RELATÓRIO DE AQUISIÇÃO';
    $totalPdf = isset($formattedTotal)
        ? $formattedTotal
        : number_format((float) ($total ?? 0), 2, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 {{ $orientacaoPagina }};
            margin: 10mm;
        }

        body {
            color: #000;
            font-family: Arial, sans-serif;
            font-size: 10px;
            margin: 0;
        }

        .report-container {
            width: 100%;
        }

        .header-table {
            border-collapse: collapse;
            margin-bottom: 12px;
            table-layout: fixed;
            width: 100%;
        }

        .header-table td {
            vertical-align: middle;
        }

        .logo-cell {
            text-align: left;
            width: 15%;
        }

        .logo {
            height: auto;
            max-width: 100px;
            width: 100px;
        }

        .header-content {
            padding: 0 10px;
            text-align: center;
        }

        .main-title {
            display: block;
            font-size: 14px;
            font-weight: bold;
        }

        .subtitle {
            display: block;
            font-size: 10px;
            margin-top: 3px;
        }

        .report-title {
            display: block;
            font-size: 12px;
            font-weight: bold;
            margin-top: 7px;
            overflow-wrap: break-word;
        }

        .data-table {
            border-collapse: collapse;
            font-family: Arial, sans-serif;
            font-size: 10px;
            table-layout: fixed;
            width: 100%;
        }

        .landscape-table th:nth-child(1),
        .landscape-table td:nth-child(1) { width: 7% !important; }

        .landscape-table th:nth-child(2),
        .landscape-table td:nth-child(2) { width: 32% !important; }

        .landscape-table th:nth-child(3),
        .landscape-table td:nth-child(3) { width: 44% !important; }

        .landscape-table th:nth-child(4),
        .landscape-table td:nth-child(4),
        .landscape-table th:nth-child(5),
        .landscape-table td:nth-child(5) { width: 5% !important; }

        .landscape-table th:nth-child(6),
        .landscape-table td:nth-child(6) { width: 7% !important; }

        .data-table th,
        .data-table td {
            border: 1px solid #dee2e6;
            overflow-wrap: break-word;
            padding: 4px;
            vertical-align: top;
            white-space: normal;
            word-wrap: break-word;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table th {
            background: #e0e0e0;
            border-bottom: 2px solid #000;
            font-weight: bold;
            text-align: center;
        }

        .data-table tbody tr:nth-child(even) {
            background: #f0f0f0;
        }

        .data-table tbody tr {
            page-break-inside: avoid;
        }

        .text-center {
            text-align: center;
        }

        .text-left {
            text-align: left;
        }

        .report-footer {
            font-size: 11px;
            font-weight: bold;
            margin-top: 10px;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="report-container">
        <table class="header-table">
            <tr>
                <td class="logo-cell">
                    <img class="logo" src="{{ public_path('images/logo.png') }}" alt="Logo da Biblioteca Florestan Fernandes">
                </td>
                <td class="header-content">
                    <span class="main-title">BIBLIOTECA FLORESTAN FERNANDES (FFLCH/USP)</span>
                    <span class="subtitle">Serviço de Aquisição e Intercâmbio (11)3091-4502 - saifflch@usp.br</span>
                    <span class="report-title">{{ $tituloPdf }}</span>
                </td>
            </tr>
        </table>

        <table class="data-table {{ $modoPaisagem ? 'landscape-table' : 'portrait-table' }}">
            @if ($modoPaisagem)
                <colgroup>
                    <col style="width: 7%;">
                    <col style="width: 32%;">
                    <col style="width: 44%;">
                    <col style="width: 5%;">
                    <col style="width: 5%;">
                    <col style="width: 7%;">
                </colgroup>
            @else
                <colgroup>
                    <col style="width: 15%;">
                    <col style="width: 30%;">
                    <col style="width: 40%;">
                    <col style="width: 15%;">
                </colgroup>
            @endif
            <thead>
                <tr>
                    <th>Tombo</th>
                    <th>Autor</th>
                    <th>Título</th>
                    @if ($modoPaisagem)
                        <th>Volume</th>
                        <th>Parte</th>
                    @endif
                    <th>Preço</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($itens as $item)
                    <tr>
                        <td class="text-center">{{ $item->tombo }}</td>
                        <td class="text-left">{{ $item->autor }}</td>
                        <td class="text-left">{{ $item->titulo }}</td>
                        @if ($modoPaisagem)
                            <td class="text-center">{{ $item->volume }}</td>
                            <td class="text-center">{{ $item->parte }}</td>
                        @endif
                        <td class="text-center">
                            {{ $item->getRawOriginal('preco') === null ? '-' : $item->preco }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="report-footer">
            <div>Quantidade: {{ $itens->count() }}</div>
            <div>Total: R$ {{ $totalPdf }}</div>
        </div>
    </div>
</body>
</html>
