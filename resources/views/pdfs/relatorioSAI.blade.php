@php
    $orientacaoInformada = mb_strtolower(trim((string) ($orientacao ?? '')), 'UTF-8');
    $orientacaoPagina = match ($orientacaoInformada) {
        'portrait', 'retrato', 'vertical' => 'portrait',
        'landscape', 'paisagem', 'horizontal' => 'landscape',
        default => 'landscape',
    };
    $logoPdf = !empty($logo) ? $logo : public_path('images/logo.png');
    $totalFormatado = isset($formattedTotal)
        ? $formattedTotal
        : number_format((float) ($total ?? 0), 2, ',', '.');
    $tituloRelatorio = trim((string) ($titulo ?? '')) ?: 'RELATÓRIO SAI';
    if (!in_array($orientacaoPagina, ['portrait', 'landscape'], true)) {
        $orientacaoPagina = 'landscape';
    }
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 {{ $orientacaoPagina }};
            margin: 5mm 10mm 5mm 5mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #000;
            margin: 0;
            padding: 0;
        }

        .report-container {
            width: 100%;
            margin: 0 auto;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .header-table td {
            vertical-align: middle;
        }

        .logo-cell {
            width: 15%;
            text-align: left;
        }

        .logo {
            width: 100px;
            max-width: 100px;
            height: auto;
        }

        .header-content {
            text-align: center;
            padding-right: 20px;
        }

        .main-title {
            font-size: 14px;
            font-weight: bold;
            display: block;
        }

        .subtitle {
            font-size: 10px;
            display: block;
            margin: 3px 0;
        }

        .report-title {
            font-size: 12px;
            font-weight: bold;
            display: block;
            margin-top: 5px;
        }

        .data-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            font-family: Arial, sans-serif;
            font-size: 11px;
            margin-bottom: 15px;
        }

        .data-table th:nth-child(1),
        .data-table td:nth-child(1) { width: 11%; }

        .data-table th:nth-child(2),
        .data-table td:nth-child(2) { width: 21%; }

        .data-table th:nth-child(3),
        .data-table td:nth-child(3) { width: 38%; }

        .data-table th:nth-child(4),
        .data-table td:nth-child(4) { width: 10%; }

        .data-table th:nth-child(5),
        .data-table td:nth-child(5) { width: 10%; }

        .data-table th:nth-child(6),
        .data-table td:nth-child(6) { width: 10%; }

        .data-table thead {
            display: table-header-group;
        }

        .data-table th,
        .data-table td {
            padding: 5px;
            border: 1px solid #dee2e6;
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
            margin-top: 15px;
            font-size: 12px;
            font-weight: bold;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="report-container">
        <table class="header-table">
            <tr>
                <td class="logo-cell">
                    <img class="logo" src="{{ $logoPdf }}" alt="Logo da Biblioteca Florestan Fernandes">
                </td>
                <td class="header-content">
                    <span class="main-title">BIBLIOTECA FLORESTAN FERNANDES (FFLCH/USP)</span>
                    <span class="subtitle">Serviço de Aquisição e Intercâmbio (11)3091-4502 - saifflch@usp.br</span>
                    <span class="report-title">{{ $tituloRelatorio }}</span>
                </td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Tombo</th>
                    <th>Autor</th>
                    <th>Título</th>
                    <th>Volume</th>
                    <th>Parte</th>
                    <th>Preço</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($itens as $item)
                    <tr>
                        <td class="text-center">{{ $item->tombo }}</td>
                        <td class="text-left">{{ $item->autor }}</td>
                        <td class="text-left">{{ $item->titulo }}</td>
                        <td class="text-center">{{ $item->volume }}</td>
                        <td class="text-center">{{ $item->parte }}</td>
                        <td class="text-center">{{ $item->getRawOriginal('preco') === null ? '-' : $item->preco }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="report-footer">
            <div>Quantidade: {{ $itens->count() }}</div>
            <div>Total: R$ {{ $totalFormatado }}</div>
        </div>
    </div>
</body>
</html>
