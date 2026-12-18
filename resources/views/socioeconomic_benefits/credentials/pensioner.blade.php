<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: letter portrait;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            font-family: DejaVu Sans, sans-serif;
            color: #111;
        }

        .page {
            position: relative;
            width: 612pt;
            height: 792pt;
            background: #fff;
        }

        .credential {
            position: absolute;
            left: 42pt;
            top: 22pt;
            width: 17.4cm;
            height: 5.3cm;
            overflow: hidden;
        }

        .credential-outline {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            z-index: 10;
            border: 1px dotted #222;
            pointer-events: none;
        }

        .divider {
            position: absolute;
            top: 0;
            left: 8.7cm;
            height: 100%;
            border-left: 1pt dashed #111;
        }

        .background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }

        .photo-frame {
            position: absolute;
            top: 21%;
            left: -0.8%;
            width: 14%;
            height: 59%;
            overflow: hidden;
            border: 1px solid #222;
            background: #fff;
        }

        .photo {
            display: block;
            width: 100%;
            height: 100%;
        }

        .pensioner-data {
            position: absolute;
            top: 25%;
            left: 15%;
            width: 38%;
            font-size: 6.8pt;
            font-weight: bold;
            line-height: 1.35;
        }

        .data-line {
            margin-bottom: 1.2pt;
        }

        .dependency {
            height: 20pt;
            overflow: hidden;
            line-height: 1.25;
        }

        .dependency-continuation {
            display: block;
        }

        .issue-date {
            position: absolute;
            top: 63%;
            left: 15%;
            width: 22%;
            font-size: 6.5pt;
            font-weight: bold;
        }

        .valid-date {
            position: absolute;
            top: 72%;
            left: 15%;
            width: 24%;
            font-size: 6.5pt;
            font-weight: bold;
        }

        .full-name {
            position: absolute;
            top: 88%;
            left: 3%;
            width: 50%;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        .reverse-legend {
            position: absolute;
            top: 83.16%;
            left: 54.6%;
            right: 1.15%;
            font-size: 4pt;
            line-height: 1.2;
        }

        .reverse-legend p {
            margin: 0;
        }

        .barcode {
            position: absolute;
            top: 4%;
            left: 58%;
            width: 38%;
            height: 17%;
        }

        .signature-box {
            position: absolute;
            top: 25%;
            height: 38%;
            border: 1px solid #111;
            background: rgba(255, 255, 255, 0.7);
            text-align: center;
        }

        .holder-signature-box {
            left: 58%;
            width: 17%;
        }

        .authority-signature-box {
            left: 80%;
            width: 17%;
        }

        .signature-image {
            position: absolute;
            top: 3%;
            left: 3%;
            width: 94%;
            height: 94%;
        }

        .credential-id {
            position: absolute;
            top: 42.1%;
            left: 52.4%;
            width: 36pt;
            height: 6pt;
            transform: rotate(-90deg);
            transform-origin: center center;
            font-size: 4pt;
            font-weight: bold;
            line-height: 6pt;
            text-align: center;
            white-space: nowrap;
        }

        .signature-label {
            position: absolute;
            top: 69%;
            font-size: 5.4pt;
            font-weight: bold;
            text-align: center;
            line-height: 1.25;
        }

        .holder-signature-label {
            left: 57%;
            width: 20%;
        }

        .authority-signature-label {
            left: 78%;
            width: 22%;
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

            <div class="pensioner-data">
                <div class="data-line">NOI: {{ $pensioner->noi_number }}</div>
                <div class="data-line">RFC: {{ $pensioner->rfc }}</div>
                <div class="data-line">CURP: {{ $curp }}</div>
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

            <div class="barcode">
                <img src="{{ $barcodeDataUri }}" alt="" style="display:block; width:100%; height:100%;">
            </div>

            <div class="signature-box holder-signature-box">
                <img class="signature-image" src="{{ $signatureDataUri }}" alt="">
            </div>
            <div class="credential-id">{{ $credential->id }}</div>
            <div class="signature-box authority-signature-box">
                <img class="signature-image" src="{{ $authoritySignatureDataUri }}" alt="">
            </div>
            <div class="signature-label holder-signature-label">FIRMA DEL DERECHOHABIENTE</div>
            <div class="signature-label authority-signature-label">
                DR. DELMAR H. ROMÁN LLAVEN<br>
                COORDINADOR GENERAL
            </div>
            <div class="divider" aria-hidden="true"></div>
            <div class="credential-outline" aria-hidden="true"></div>
        </div>
    </div>
</body>

</html>
