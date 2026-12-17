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
            top: 22pt;
            left: 42pt;
            width: 17.4cm;
            height: 5.3cm;
            overflow: hidden;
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
            top: 41.98pt;
            left: 1.25pt;
            width: 68.25pt;
            height: 88.38pt;
            overflow: hidden;
            border: 1px solid #222;
            background: #fff;
        }

        .photo {
            display: block;
            width: 100%;
            height: 100%;
        }

        .family-data {
            position: absolute;
            top: 22%;
            left: 15%;
            width: 34%;
            font-size: 6.6pt;
            font-weight: bold;
            line-height: 1.25;
        }

        .data-line {
            margin-bottom: 1pt;
            overflow: hidden;
        }

        .dependency {
            height: 18pt;
            overflow: hidden;
        }

        .issue-date {
            position: absolute;
            top: 65%;
            left: 15%;
            width: 34%;
            font-size: 6.5pt;
            font-weight: bold;
        }

        .valid-date {
            position: absolute;
            top: 74%;
            left: 15%;
            width: 34%;
            font-size: 6.5pt;
            font-weight: bold;
        }

        .full-name {
            position: absolute;
            top: 88%;
            left: 3%;
            width: 47%;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        .barcode {
            position: absolute;
            top: 4%;
            left: 56%;
            width: 40%;
            height: 17%;
        }

        .barcode img {
            display: block;
            width: 100%;
            height: 100%;
        }

        .divider {
            position: absolute;
            top: 0;
            left: 50%;
            height: 100%;
            border-left: 1pt dashed #111;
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

        .credential-outline {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            z-index: 10;
            border: 1pt dotted #222;
            pointer-events: none;
        }

        .insured-data {
            position: absolute;
            top: 24%;
            left: 54%;
            width: 24%;
            font-size: 6.8pt;
            font-weight: bold;
            line-height: 1.3;
        }

        .insured-heading {
            margin-bottom: 4pt;
            font-size: 8pt;
        }

        .insured-line {
            margin-bottom: 2pt;
            overflow: hidden;
        }

        .authority-signature-box {
            position: absolute;
            top: 25%;
            left: 80%;
            width: 18%;
            height: 42%;
            border: 1px solid #111;
            background: rgba(255, 255, 255, 0.7);
        }

        .authority-signature {
            position: absolute;
            top: 3%;
            left: 3%;
            width: 94%;
            height: 94%;
        }

        .authority-label {
            position: absolute;
            top: 69%;
            left: 78%;
            width: 22%;
            font-size: 5.2pt;
            font-weight: bold;
            line-height: 1.2;
            text-align: center;
        }
    </style>
</head>

<body>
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
                <div class="data-line dependency">DEPENDENCIA: {{ $dependencyName ?: 'NO ESPECIFICADA' }}</div>
            </div>

            <div class="divider" aria-hidden="true"></div>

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
                <div class="barcode">
                    <img src="{{ $barcodeDataUri }}" alt="">
                </div>
            @endif

            <div class="insured-data">
                <div class="insured-heading">DATOS DEL TITULAR</div>
                <div class="insured-line">NOMBRE: {{ $insuredName ?: 'NO DISPONIBLE' }}</div>
                <div class="insured-line">FOLIO AFILIACIÓN: {{ $insuredFileNumber ?: 'NO DISPONIBLE' }}</div>
                <div class="insured-line">RFC: {{ $insuredRfc ?: 'NO DISPONIBLE' }}</div>
            </div>

            <div class="authority-signature-box">
                <img class="authority-signature" src="{{ $authoritySignatureDataUri }}" alt="">
            </div>
            <div class="authority-label">
                DR. DELMAR H. ROMÁN LLAVEN<br>
                COORDINADOR GENERAL
            </div>

            <div class="credential-outline" aria-hidden="true"></div>
        </div>
    </div>
</body>

</html>
