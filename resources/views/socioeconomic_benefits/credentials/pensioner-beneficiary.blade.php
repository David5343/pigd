<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <style>
        @page { size: letter portrait; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; font-family: DejaVu Sans, sans-serif; color: #111; }
        .page { position: relative; width: 612pt; height: 792pt; background: #fff; }
        .credential {
            position: absolute; top: 22pt; left: 42pt;
            width: 17.4cm; height: 5.3cm; overflow: hidden;
        }
        .background { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
        .photo-frame {
            position: absolute; top: 21%; left: -0.8%; width: 14%; height: 59%;
            overflow: hidden; border: 1px solid #222; background: #fff;
        }
        .photo { display: block; width: 100%; height: 100%; }
        .family-data {
            position: absolute; top: 23%; left: 15%; width: 38%;
            font-size: 6.9pt; font-weight: bold; line-height: 1.3;
        }
        .data-line { margin-bottom: 1.2pt; }
        .dependency { height: 20pt; overflow: hidden; line-height: 1.25; }
        .dependency-continuation { display: block; }
        .issue-date, .valid-date {
            position: absolute; left: 15%; width: 35%; font-size: 6.9pt; font-weight: bold;
        }
        .issue-date { top: 67%; }
        .valid-date { top: 76%; }
        .full-name {
            position: absolute; top: 88%; left: 3%; width: 50%;
            font-size: 8.4pt; font-weight: bold; text-transform: uppercase;
        }
        .reverse-legend {
            position: absolute; top: 83.16%; left: 54.6%; right: 1.15%;
            font-size: 4pt; line-height: 1.2;
        }
        .reverse-legend p { margin: 0; }
        .barcode { position: absolute; top: 4%; left: 58%; width: 38%; height: 17%; }
        .barcode img { display: block; width: 100%; height: 100%; }
        .pensioner-data {
            position: absolute; top: 24%; left: 57%; width: 22%;
            font-size: 6.4pt; font-weight: bold; line-height: 1.3;
        }
        .pensioner-heading { margin-bottom: 4pt; font-size: 7.4pt; }
        .pensioner-line { margin-bottom: 2pt; overflow: hidden; }
        .authority-signature-box {
            position: absolute; top: 25%; left: 80%; width: 17%; height: 38%;
            border: 1px solid #111; background: rgba(255, 255, 255, 0.7);
        }
        .authority-signature { position: absolute; top: 3%; left: 3%; width: 94%; height: 94%; }
        .authority-label {
            position: absolute; top: 69%; left: 78%; width: 22%;
            font-size: 5.7pt; font-weight: bold; line-height: 1.25; text-align: center;
        }
        .credential-id {
            position: absolute; top: 42.1%; left: 52.4%; width: 36pt; height: 6pt;
            transform: rotate(-90deg); transform-origin: center center;
            font-size: 4.2pt; font-weight: bold; line-height: 6pt; text-align: center; white-space: nowrap;
        }
        .divider {
            position: absolute; top: 0; left: 8.7cm;
            height: 100%; border-left: 1pt dashed #111;
        }
        .credential-outline {
            position: absolute; top: 0; right: 0; bottom: 0; left: 0; z-index: 10;
            border: 1px dotted #222; pointer-events: none;
        }
    </style>
</head>

<body>
    @php
        $dependencyWords = explode(' ', $dependencyName);
        $lastDependencyWord = array_pop($dependencyWords);
        $dependencyPrefix = implode(' ', $dependencyWords);
    @endphp
    <div class="page">
        <div class="credential">
            <img class="background" src="{{ $backgroundDataUri }}" alt="">
            <div class="photo-frame">
                <img class="photo" src="{{ $photoDataUri }}" alt="">
            </div>
            <div class="family-data">
                <div class="data-line">FOLIO AFILIACIÓN: {{ $beneficiary->file_number }}</div>
                <div class="data-line">CURP: {{ $curp ?: 'NO DISPONIBLE' }}</div>
                <div class="data-line">PARENTESCO: {{ $beneficiary->relationship ?: 'NO ESPECIFICADO' }}</div>
                <div class="data-line dependency">
                    DEPENDENCIA: {{ $dependencyPrefix }}
                    <span class="dependency-continuation">{{ $lastDependencyWord }}</span>
                </div>
            </div>
            <div class="issue-date">
                EMISIÓN: {{ Carbon\Carbon::parse($credential->issued_at)->format('d/m/Y') }}
            </div>
            <div class="valid-date">
                VIGENCIA: {{ Carbon\Carbon::parse($credential->expires_at)->format('d/m/Y') }}
            </div>
            <div class="full-name">{{ $fullName }}</div>
            <div class="reverse-legend">
                <p>En caso de extravío, el portador deberá reportarlo a la autoridad correspondiente, así como también a su corporación a la cual se encuentra adscrito (a).</p>
                <p>9na. Sur Poniente #462 entre 3a. y 4a. Poniente, Barrio Los Milagros, C.P. 29066, Tuxtla Gutiérrez, Chiapas.</p>
            </div>
            @if ($barcodeDataUri)
                <div class="barcode"><img src="{{ $barcodeDataUri }}" alt=""></div>
            @endif
            <div class="pensioner-data">
                <div class="pensioner-heading">TITULAR DE PENSIÓN</div>
                <div class="pensioner-line">NOMBRE: {{ $pensionerName ?: 'NO DISPONIBLE' }}</div>
                <div class="pensioner-line">NOI: {{ $pensionerNoiNumber ?: 'NO DISPONIBLE' }}</div>
                <div class="pensioner-line">FOLIO: {{ $pensionerFileNumber ?: 'NO DISPONIBLE' }}</div>
                <div class="pensioner-line">RFC: {{ $pensionerRfc ?: 'NO DISPONIBLE' }}</div>
            </div>
            <div class="credential-id">{{ $credential->id }}</div>
            <div class="authority-signature-box">
                <img class="authority-signature" src="{{ $authoritySignatureDataUri }}" alt="">
            </div>
            <div class="authority-label">
                DR. DELMAR H. ROMÁN LLAVEN<br>
                COORDINADOR GENERAL
            </div>
            <div class="divider" aria-hidden="true"></div>
            <div class="credential-outline" aria-hidden="true"></div>
        </div>
    </div>
</body>

</html>
