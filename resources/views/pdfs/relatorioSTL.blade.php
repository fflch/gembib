@php
    $totalFormatado = $formattedTotal ?? number_format((float) ($total ?? 0), 2, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        body {
            color: #000;
            font-family: Arial, sans-serif;
            font-size: 10px;
            margin: 0;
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
            margin-top: 6px;
        }

        .data-table {
            border-collapse: collapse;
            font-family: Arial, sans-serif;
            font-size: 10px;
            table-layout: fixed;
            width: 100%;
        }

        .data-table th:nth-child(1),
        .data-table td:nth-child(1) { width: 8% !important; }

        .data-table th:nth-child(2),
        .data-table td:nth-child(2) { width: 30% !important; }

        .data-table th:nth-child(3),
        .data-table td:nth-child(3) { width: 40% !important; }

        .data-table th:nth-child(4),
        .data-table td:nth-child(4) { width: 12% !important; }

        .data-table th:nth-child(5),
        .data-table td:nth-child(5) { width: 10% !important; }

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
    <table class="header-table">
        <tr>
            <td class="logo-cell">
                <img class="logo" src="{{ public_path('images/logo.png') }}" alt="Logo da Biblioteca Florestan Fernandes">
            </td>
            <td class="header-content">
                <span class="main-title">BIBLIOTECA FLORESTAN FERNANDES (FFLCH/USP)</span>
                <span class="subtitle">Serviço Técnico de Livros (11)3091-4818 - stlfflch@usp.br</span>
                <span class="report-title">RELATÓRIO STL</span>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <colgroup>
            <col style="width: 8%;">
            <col style="width: 30%;">
            <col style="width: 40%;">
            <col style="width: 12%;">
            <col style="width: 10%;">
        </colgroup>
        <thead>
            <tr>
                <th>Tombo</th>
                <th>Autor</th>
                <th>Título</th>
                <th>Status</th>
                <th>Data de Finalização</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($itens as $item)
                <tr>
                    <td class="text-center">{{ $item->tombo }}</td>
                    <td class="text-left">{{ $item->autor }}</td>
                    <td class="text-left">{{ $item->titulo }}</td>
                    <td class="text-center">{{ $item->status }}</td>
                    <td class="text-center">
                        @if (!empty($item->getRawOriginal('data_processado')))
                            {{ \Carbon\Carbon::createFromFormat('Y-m-d', substr((string) $item->getRawOriginal('data_processado'), 0, 10))->format('d/m/Y') }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="report-footer">
        <div>Quantidade de registros: {{ $itens->count() }}</div>
        <div>Total de processados: R$ {{ $totalFormatado }}</div>
    </div>
</body>
</html>
