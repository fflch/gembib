@php
    $orientacaoInformada = strtolower(trim((string) ($orientacao ?? 'landscape')));
    $orientacaoPagina = in_array($orientacaoInformada, ['portrait', 'landscape'], true)
        ? $orientacaoInformada
        : 'landscape';
    $modoRetrato = $orientacaoPagina === 'portrait';
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 {{ $orientacaoPagina }};
            margin: 8mm;
        }

        body {
            color: #000;
            font-family: Arial, sans-serif;
            font-size: {{ $modoRetrato ? '8px' : '10px' }};
            margin: 0;
        }

        .header-table {
            border-collapse: collapse;
            margin-bottom: 14px;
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
            margin-top: 6px;
        }

        .data-table {
            border-collapse: collapse;
            font-family: Arial, sans-serif;
            font-size: {{ $modoRetrato ? '7px' : '9px' }};
            table-layout: fixed;
            width: 100%;
        }

        @if ($modoRetrato)
        .data-table th:nth-child(1),
        .data-table td:nth-child(1),
        .data-table th:nth-child(2),
        .data-table td:nth-child(2),
        .data-table th:nth-child(3),
        .data-table td:nth-child(3) { width: 8% !important; }

        .data-table th:nth-child(4),
        .data-table td:nth-child(4) { width: 5% !important; }

        .data-table th:nth-child(5),
        .data-table td:nth-child(5) { width: 14% !important; }

        .data-table th:nth-child(6),
        .data-table td:nth-child(6) { width: 7% !important; }

        .data-table th:nth-child(7),
        .data-table td:nth-child(7) { width: 12% !important; }

        .data-table th:nth-child(8),
        .data-table td:nth-child(8) { width: 13% !important; }

        .data-table th:nth-child(9),
        .data-table td:nth-child(9) { width: 25% !important; }
        @else
        .data-table th:nth-child(1),
        .data-table td:nth-child(1),
        .data-table th:nth-child(2),
        .data-table td:nth-child(2) { width: 7% !important; }

        .data-table th:nth-child(3),
        .data-table td:nth-child(3) { width: 8% !important; }

        .data-table th:nth-child(4),
        .data-table td:nth-child(4) { width: 6% !important; }

        .data-table th:nth-child(5),
        .data-table td:nth-child(5) { width: 16% !important; }

        .data-table th:nth-child(6),
        .data-table td:nth-child(6) { width: 8% !important; }

        .data-table th:nth-child(7),
        .data-table td:nth-child(7) { width: 12% !important; }

        .data-table th:nth-child(8),
        .data-table td:nth-child(8) { width: 14% !important; }

        .data-table th:nth-child(9),
        .data-table td:nth-child(9) { width: 22% !important; }
        @endif

        .data-table th,
        .data-table td {
            border: 1px solid #dee2e6;
            overflow-wrap: break-word;
            padding: 4px 3px;
            vertical-align: middle;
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

        .report-footer {
            font-size: 11px;
            font-weight: bold;
            margin-top: 10px;
            text-align: left;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td class="logo-cell">
                <img class="logo" src="{{ public_path('images/logo.png') }}" alt="Logo da Biblioteca Florestan Fernandes">
            </td>
            <td class="header-content">
                <span class="main-title">BIBLIOTECA FLORESTAN FERNANDES (FFLCH/USP)</span>
                <span class="subtitle">Serviço Técnico de Livros (11)3091-4818 - stlfflch@usp.br</span>
                <span class="report-title">RELATÓRIO DE CONTROLE STL</span>
            </td>
        </tr>
    </table>

    <table class="data-table">
        @if ($modoRetrato)
            <colgroup>
                <col style="width: 8%;">
                <col style="width: 8%;">
                <col style="width: 8%;">
                <col style="width: 5%;">
                <col style="width: 14%;">
                <col style="width: 7%;">
                <col style="width: 12%;">
                <col style="width: 13%;">
                <col style="width: 25%;">
            </colgroup>
        @else
        <colgroup>
            <col style="width: 7%;">
            <col style="width: 7%;">
            <col style="width: 8%;">
            <col style="width: 6%;">
            <col style="width: 16%;">
            <col style="width: 8%;">
            <col style="width: 12%;">
            <col style="width: 14%;">
            <col style="width: 22%;">
        </colgroup>
        @endif
        <thead>
            <tr>
                <th>Início</th>
                <th>Fim</th>
                <th>Títulos novos</th>
                <th>Volumes</th>
                <th>Consistência do Acervo</th>
                <th>Multimeios</th>
                <th>Serviços Técnicos</th>
                <th>Remoções do Acervo</th>
                <th>Outro tipo de material</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($registros as $registro)
                <tr>
                    <td class="text-center">{{ $registro->inicio }}</td>
                    <td class="text-center">{{ $registro->fim }}</td>
                    <td class="text-center">{{ $registro->titulos_novos }}</td>
                    <td class="text-center">{{ $registro->volumes }}</td>
                    <td class="text-center">{{ $registro->consistencia_acervo }}</td>
                    <td class="text-center">{{ $registro->multimeios }}</td>
                    <td class="text-center">{{ $registro->servicos_tecnicos }}</td>
                    <td class="text-center">{{ $registro->remocoes_acervo }}</td>
                    <td class="text-center">{{ $registro->outro_material }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="report-footer">
        Quantidade de registros: {{ $registros->count() }}
    </div>
</body>
</html>
