<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    @php
        $count = $students->count();
        // Ajuste dinámico para garantizar que toda la nómina quepa en 1 sola hoja horizontal (Letter Landscape ~576pt alto útil)
        if ($count <= 28) {
            $cellPadY   = '2.8px';
            $fontSize   = '8.5px';
            $headSize   = '8.5px';
            $rowLine    = '1.15';
        } elseif ($count <= 36) {
            $cellPadY   = '2px';
            $fontSize   = '8px';
            $headSize   = '8px';
            $rowLine    = '1.1';
        } elseif ($count <= 44) {
            $cellPadY   = '1.4px';
            $fontSize   = '7.2px';
            $headSize   = '7.5px';
            $rowLine    = '1.05';
        } else {
            $cellPadY   = '1px';
            $fontSize   = '6.6px';
            $headSize   = '7px';
            $rowLine    = '1.0';
        }

        $blankCols = 11;
        $logoFullPath = !empty($settings['logo_path']) ? storage_path('app/public/' . $settings['logo_path']) : null;
        $hasLogo = $logoFullPath && file_exists($logoFullPath);
        $gradeLabel = mb_strtoupper((string) ($section->gradeLevel->name ?? ''), 'UTF-8');
        $sectionLabel = mb_strtoupper((string) ($section->name ?? ''), 'UTF-8');
        $planCode = $year->studyPlan?->code ?? '—';
        $schoolName = $settings['school_name'] ?? 'Institución Educativa';
        $locationParts = array_filter([
            $settings['municipality'] ?? null,
            !empty($settings['state']) ? 'Estado ' . $settings['state'] : null,
        ]);
        $locationLine = implode(', ', $locationParts);
        $schoolCode = $settings['school_code'] ?? '—';
    @endphp
    <style>
        @page {
            size: letter landscape;
            margin: 14px 18px 12px 18px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            margin: 0;
            padding: 0;
            color: #111827;
            font-size: {{ $fontSize }};
            position: relative;
        }

        .watermark {
            position: fixed;
            top: 26%;
            left: 50%;
            margin-left: -135px;
            width: 270px;
            height: 270px;
            opacity: 0.09;
            z-index: -1;
            text-align: center;
        }

        .watermark img {
            max-width: 270px;
            max-height: 270px;
            object-fit: contain;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            vertical-align: top;
            padding: 0;
        }

        .membrete {
            font-size: 7.5px;
            line-height: 1.25;
            color: #111827;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-table th,
        .meta-table td {
            border: 1px solid #374151;
            padding: 2px 6px;
            font-size: 8.5px;
            line-height: 1.15;
        }

        .title-cell {
            text-align: center;
            font-size: 11px !important;
            font-weight: bold;
            letter-spacing: 0.4px;
            padding: 3px 6px !important;
        }

        .nomina-table {
            margin-top: 2px;
        }

        .nomina-table th,
        .nomina-table td {
            border: 1px solid #374151;
            padding: {{ $cellPadY }} 3.5px;
            line-height: {{ $rowLine }};
        }

        .nomina-table thead th {
            font-size: {{ $headSize }};
            font-weight: bold;
            text-align: center;
            background: rgba(243, 244, 246, 0.75);
        }

        .nomina-table tbody td {
            font-size: {{ $fontSize }};
        }

        .col-num {
            width: 24px;
            text-align: center;
        }

        .col-cedula {
            width: 72px;
            text-align: left;
            white-space: nowrap;
        }

        .col-apellidos {
            width: 145px;
            text-align: left;
        }

        .col-nombres {
            width: 155px;
            text-align: left;
        }

        .col-sexo {
            width: 28px;
            text-align: center;
        }

        .col-blank {
            width: auto;
        }

        .orientador-row td {
            font-weight: bold;
            font-size: 8px !important;
            padding: 2.5px 5px !important;
            text-align: left !important;
        }

        .summary-wrap {
            margin-top: 8px;
            width: 100%;
        }

        .summary-table {
            width: 95px;
            margin-left: 330px;
            border-collapse: collapse;
        }

        .summary-table td {
            border: 1px solid #374151;
            padding: 2px 8px;
            font-size: 8.5px;
            font-weight: bold;
            text-align: center;
        }
    </style>
</head>
<body>
    @if($hasLogo)
        <div class="watermark">
            <img src="{{ $logoFullPath }}" alt="Escudo">
        </div>
    @endif

    <table class="header-table">
        <tr>
            <td style="width: 25%; padding-right: 8px;">
                <div class="membrete">
                    República Bolivariana de Venezuela<br>
                    Ministerio del Poder Popular para la Educación<br>
                    <strong>{{ $schoolName }}</strong><br>
                    @if($locationLine !== '')
                        {{ $locationLine }}<br>
                    @endif
                    Código Plantel: {{ $schoolCode }}
                </div>
            </td>
            <td style="width: 75%;">
                <table class="meta-table">
                    <tr>
                        <td colspan="4" class="title-cell">
                            NÓMINA DE {{ $gradeLabel }} SECCIÓN "{{ $sectionLabel }}"
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 26%; height: 15px;">&nbsp;</td>
                        <td style="width: 22%; text-align: center; font-weight: bold;">Código/plan</td>
                        <td style="width: 14%; text-align: center; font-weight: bold;">{{ $planCode }}</td>
                        <td style="width: 38%; text-align: center; font-weight: bold;">AÑO ESCOLAR {{ $year->name }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="nomina-table">
        <thead>
            <tr class="orientador-row">
                <td colspan="{{ 5 + $blankCols }}">ORIENTADOR(A):</td>
            </tr>
            <tr>
                <th class="col-num">N°</th>
                <th class="col-cedula">Cédula</th>
                <th class="col-apellidos">Apellidos</th>
                <th class="col-nombres">Nombres</th>
                <th class="col-sexo">SEXO</th>
                @for($c = 0; $c < $blankCols; $c++)
                    <th class="col-blank">&nbsp;</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @forelse($students as $i => $student)
                @php
                    $rawGender = strtoupper(trim((string) ($student->gender ?? '')));
                    $sex = match (true) {
                        in_array($rawGender, ['M', 'MASCULINO'], true) => 'M',
                        in_array($rawGender, ['F', 'FEMENINO'], true)  => 'F',
                        default => '—',
                    };
                @endphp
                <tr>
                    <td class="col-num">{{ $i + 1 }}</td>
                    <td class="col-cedula">{{ $student->cedula ?: '—' }}</td>
                    <td class="col-apellidos">{{ mb_strtoupper((string) $student->last_name, 'UTF-8') }}</td>
                    <td class="col-nombres">{{ mb_strtoupper((string) $student->first_name, 'UTF-8') }}</td>
                    <td class="col-sexo">{{ $sex }}</td>
                    @for($c = 0; $c < $blankCols; $c++)
                        <td class="col-blank">&nbsp;</td>
                    @endfor
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 5 + $blankCols }}" style="text-align: center; padding: 10px;">
                        No hay estudiantes activos inscritos en esta sección.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary-wrap">
        <table class="summary-table">
            <tr>
                <td style="width: 45%;">M</td>
                <td style="width: 55%;">{{ $maleCount }}</td>
            </tr>
            <tr>
                <td>F</td>
                <td>{{ $femaleCount }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
