<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Expediente electrónico - {{ $name }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 5cm 1.25cm 1cm 2cm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            color: #242424;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            line-height: 1.45;
        }

        .institutional-header {
            position: fixed;
            top: -3.75cm;
            left: 0;
            right: 0;
            height: 150px;
            border-bottom: 1px solid #999;
            padding-bottom: 8px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            vertical-align: middle;
        }

        .header-logo {
            width: auto;
            height: 120px;
            max-width: 100px;
        }

        .header-logo-right {
            width: 102px;
            max-height: 96px;
            height: auto;
        }

        .institution-name {
            padding: 0 8px;
            color: #651f34;
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            line-height: 1.2;
            text-transform: uppercase;
        }

        .document-label {
            margin-top: 5px;
            font-size: 11px;
            font-weight: bold;
        }

        .generated-at {
            margin-top: 2px;
            font-size: 9px;
            font-weight: normal;
        }

        .institutional-footer {
            position: fixed;
            right: 0;
            bottom: 0;
            left: 0;
            height: 38px;
            border-top: 1px solid #222;
            padding-top: 7px;
            text-align: center;
            font-size: 9px;
            line-height: 1.5;
        }

        .identity {
            width: 100%;
            border: 1px solid #d5d0cc;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .identity td {
            padding: 9px;
            vertical-align: middle;
        }

        .photo-cell {
            width: 105px;
            padding: 0 0 2mm 2mm !important;
            text-align: left;
            vertical-align: bottom !important;
        }

        .person-photo {
            width: 82px;
            height: 105px;
            border: 1px solid #b9b3af;
        }

        .photo-placeholder {
            width: 82px;
            height: 105px;
            border: 1px solid #b9b3af;
            background: #f3f1ef;
            color: #666;
            text-align: center;
            font-size: 9px;
            font-weight: bold;
            padding-top: 42px;
        }

        .identity-label {
            color: #651f34;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .person-name {
            margin: 4px 0 8px;
            color: #651f34;
            font-size: 17px;
            font-weight: bold;
        }

        .status {
            display: inline-block;
            margin-top: 6px;
            border: 1px solid #bcaeb2;
            padding: 3px 7px;
            font-size: 9px;
            font-weight: bold;
        }

        .section {
            margin-bottom: 12px;
            page-break-inside: avoid;
        }

        .section-title {
            margin: 0;
            border-bottom: 1px solid #651f34;
            padding: 5px 7px;
            background: #f2eeee;
            color: #651f34;
            font-size: 14px;
            font-weight: bold;
        }

        .fields {
            width: 100%;
            border-collapse: collapse;
        }

        .fields td {
            width: 50%;
            border-bottom: 1px solid #e8e4e1;
            padding: 5px 7px;
            vertical-align: top;
        }

        .field-label {
            display: block;
            color: #000;
            font-size: 13px;
            font-weight: bold;
        }

        .field-value {
            display: block;
            margin-top: 1px;
            font-size: 13px;
            overflow-wrap: break-word;
        }

        .records {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .records th,
        .records td {
            border: 1px solid #d7d2ce;
            padding: 5px;
            font-size: 13px;
            text-align: left;
            overflow-wrap: break-word;
        }

        .records th {
            background: #f2eeee;
            color: #651f34;
            font-size: 14px;
        }

        .empty-records {
            padding: 8px;
            color: #666;
            font-style: italic;
        }

        .confidential-note {
            margin-top: 15px;
            color: #666;
            font-size: 8px;
            text-align: center;
        }
    </style>
</head>
<body>
    <header class="institutional-header">
        <table class="header-table">
            <tr>
                <td style="width: 82px; text-align: left;">
                    @if ($leftLogoDataUri)
                        <img src="{{ $leftLogoDataUri }}" class="header-logo" alt="">
                    @endif
                </td>
                <td class="institution-name">
                    Fideicomiso de Prestaciones de Seguridad Social<br>
                    para los Trabajadores del Sector Policial Operativo<br>
                    al Servicio del Poder Ejecutivo del Estado de Chiapas
                    <div class="document-label">Expediente electrónico · {{ $typeLabel }}</div>
                    <div class="generated-at">Generado: {{ $generatedAt }}</div>
                </td>
                <td style="width: 88px; text-align: right;">
                    @if ($rightLogoDataUri)
                        <img src="{{ $rightLogoDataUri }}" class="header-logo-right" alt="">
                    @endif
                </td>
            </tr>
        </table>
    </header>

    <footer class="institutional-footer">
        9na Sur Poniente 462, Barr. Los Milagros.<br>
        C.P. 29066, Tuxtla Gutiérrez, Chiapas.
    </footer>

    @php
        $statusKey = mb_strtolower(trim((string) $status));
        $statusColors = match ($statusKey) {
            'activo' => ['background' => '#dcfce7', 'text' => '#166534', 'border' => '#bbf7d0'],
            'preafiliado' => ['background' => '#fef9c3', 'text' => '#854d0e', 'border' => '#fde68a'],
            'bloqueado' => ['background' => '#f3f4f6', 'text' => '#374151', 'border' => '#e5e7eb'],
            'baja' => ['background' => '#fee2e2', 'text' => '#991b1b', 'border' => '#fecaca'],
            'baja por aplicar' => $typeLabel === 'Titular'
                ? ['background' => '#fee2e2', 'text' => '#991b1b', 'border' => '#fecaca']
                : ['background' => '#ffedd5', 'text' => '#9a3412', 'border' => '#fed7aa'],
            default => ['background' => '#f3f4f6', 'text' => '#374151', 'border' => '#e5e7eb'],
        };
    @endphp

    <main>
        <table class="identity">
            <tr>
                <td class="photo-cell">
                    @if ($photoDataUri)
                        <img src="{{ $photoDataUri }}" class="person-photo" alt="Fotografía">
                    @else
                        <div class="photo-placeholder">FOTOGRAFÍA<br>NO DISPONIBLE</div>
                    @endif
                </td>
                <td>
                    <div class="identity-label">Identificación del derechohabiente</div>
                    <div class="person-name">{{ $name }}</div>
                    <div><strong>{{ $folioLabel }}:</strong> {{ $folio }}</div>
                    <div><strong>Tipo:</strong> {{ $typeLabel }}</div>
                    <div class="status"
                        style="background-color: {{ $statusColors['background'] }}; color: {{ $statusColors['text'] }}; border-color: {{ $statusColors['border'] }};">
                        {{ $status }}
                    </div>
                </td>
            </tr>
        </table>

        @foreach ($sections as $section)
            <section class="section">
                <h2 class="section-title">{{ $section['title'] }}</h2>

                @if (isset($section['fields']))
                    <table class="fields">
                        @foreach (array_chunk($section['fields'], 2, true) as $fieldPair)
                            <tr>
                                @foreach ($fieldPair as $label => $value)
                                    <td>
                                        <span class="field-label">{{ $label }}</span>
                                        <span class="field-value">{{ filled($value) ? $value : 'No disponible' }}</span>
                                    </td>
                                @endforeach
                                @if (count($fieldPair) === 1)
                                    <td></td>
                                @endif
                            </tr>
                        @endforeach
                    </table>
                @else
                    @if (count($section['rows']) > 0)
                        <table class="records">
                            <thead>
                                <tr>
                                    @foreach ($section['headers'] as $header)
                                        <th>{{ $header }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($section['rows'] as $row)
                                    <tr>
                                        @foreach ($row as $value)
                                            <td>{{ filled($value) ? $value : 'No disponible' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="empty-records">Sin registros disponibles.</div>
                    @endif
                @endif
            </section>
        @endforeach

        <p class="confidential-note">
            Documento con información personal. Su consulta, impresión y resguardo corresponden a usuarios autorizados.
        </p>
    </main>
</body>
</html>
