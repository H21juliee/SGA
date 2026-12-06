<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 8mm 10mm; }

        body {
            font-family: DejaVu Sans, sans-serif;
            margin: 0;
            padding: 0;
            color: #1f2937;
            font-size: 8px;
        }

        /* ===== MEMBRETE INSTITUCIONAL ===== */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .header-table td {
            border: 1px solid #4b5563;
            padding: 3px 6px;
            vertical-align: middle;
        }
        .logo-cell {
            width: 56px;
            text-align: center;
        }
        .logo-cell img {
            max-width: 48px;
            max-height: 48px;
        }
        .title-row {
            background: #1e3a5f;
            color: #ffffff;
            text-align: center;
            font-weight: bold;
            font-size: 10px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            padding: 4px 6px !important;
        }
        .lbl {
            font-size: 7px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: bold;
        }
        .val {
            font-size: 8.5px;
            color: #111827;
            font-weight: bold;
        }

        /* ===== TABLA DE SÁBANA ===== */
        .sabana-table {
            width: 100%;
            border-collapse: collapse;
        }
        .sabana-table th,
        .sabana-table td {
            border: 1px solid #6b7280;
            padding: 2px 0;
            text-align: center;
            line-height: 1.1;
            overflow: hidden;
            word-wrap: break-word;
        }
        .sabana-table thead th {
            background: #e5e7eb;
            color: #111827;
            font-weight: bold;
            font-size: 7px;
            text-transform: uppercase;
        }
        .sabana-table thead th.sub-header {
            font-size: 6px;
            padding: 2px 0;
        }
        .sabana-table thead th.current-lapse-th {
            background: #dbeafe;
            color: #1e3a8a;
        }
        .sabana-table thead th.adj-th {
            background: #fef3c7;
            color: #92400e;
        }
        .sabana-table tbody td {
            font-size: 7.5px;
        }
        .sabana-table tbody td.left-align {
            text-align: left;
            padding-left: 3px;
            white-space: nowrap;
            overflow: hidden;
        }
        .sabana-table tbody td.cedula-cell {
            white-space: nowrap;
            font-size: 7px;
        }
        .sabana-table tbody td.current-lapse-td {
            font-weight: bold;
        }
        .sabana-table tbody td.adj-cell {
            background: #ffffff !important;
        }
        .sabana-table tbody td.failed {
            color: #b91c1c;
            font-weight: bold;
        }
        .sabana-table tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }

        /* ===== PIE DE FIRMAS ===== */
        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }
        .signatures td {
            width: 33.33%;
            text-align: center;
            padding: 0 18px;
            vertical-align: bottom;
        }
        .sig-line {
            border-top: 1px solid #374151;
            padding-top: 3px;
            font-size: 7.5px;
            font-weight: bold;
            color: #374151;
        }
    </style>
</head>
<body>
    {{-- ===== MEMBRETE ===== --}}
    <table class="header-table">
        <tr>
            <td colspan="4" class="title-row">
                SÁBANA DE CALIFICACIONES — LAPSO {{ $lapse->number }}
            </td>
        </tr>
        <tr>
            <td class="logo-cell" rowspan="2">
                @if(!empty($settings['logo_path']) && file_exists(storage_path('app/public/' . $settings['logo_path'])))
                    <img src="{{ storage_path('app/public/' . $settings['logo_path']) }}" alt="Logo">
                @else
                    <span class="lbl">LOGO</span>
                @endif
            </td>
            <td style="width: 44%;">
                <span class="lbl">República Bolivariana de Venezuela</span><br>
                <span class="val">MINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN</span>
            </td>
            <td style="width: 28%;">
                <span class="lbl">Plantel:</span><br>
                <span class="val">{{ strtoupper($settings['school_name'] ?? '—') }}</span>
            </td>
            <td style="width: 20%;">
                <span class="lbl">Código del Plantel:</span><br>
                <span class="val">{{ $settings['school_code'] ?? '—' }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="lbl">Municipio / Estado:</span>
                <span class="val">{{ $settings['municipality'] ?? '—' }} — {{ $settings['state'] ?? '—' }}</span>
            </td>
            <td>
                <span class="lbl">Año Escolar:</span>
                <span class="val">{{ $section->schoolYear?->name ?? '—' }}</span>
            </td>
            <td>
                <span class="lbl">Año / Sección:</span>
                <span class="val">{{ $section->gradeLevel?->name ?? '—' }} "{{ $section->name }}"</span>
            </td>
        </tr>
    </table>

    {{-- ===== TABLA DE CALIFICACIONES ===== --}}
    @php
        $colsPerSubject = $relevantLapses->count() + 1;
        $totalSubCols = max(1, $subjects->count() * $colsPerSubject);
        // Ancho útil de la hoja Oficio horizontal: 355.6 mm - 2 × 10 mm de margen = 335.6 mm.
        // DomPDF suma ~0.27 mm de borde por columna al ancho declarado, así que se descuenta
        // para que la tabla nunca se salga del margen derecho (medido con DomPDF, ver pruebas).
        $totalCols = 3 + $totalSubCols;
        $availableWidth = 334 - ($totalCols * 0.27);
        // Columnas de identificación de ancho fijo y compacto (el nombre ya no se ensancha).
        $numWidth = 6;
        $cedulaWidth = 22;
        $nameWidth = 38;
        // Las columnas de notas absorben todo el espacio restante, así la tabla siempre llena la hoja.
        $subColWidth = ($availableWidth - $numWidth - $cedulaWidth - $nameWidth) / $totalSubCols;
        $numWidth = round($numWidth, 2);
        $cedulaWidth = round($cedulaWidth, 2);
        $nameWidth = round($nameWidth, 2);
        $subColWidth = round($subColWidth, 2);
        $tableWidth = round($numWidth + $cedulaWidth + $nameWidth + ($subColWidth * $totalSubCols), 2);
    @endphp
    <table class="sabana-table" style="width: {{ $tableWidth }}mm;">
        <thead>
            <tr>
                <th rowspan="2" style="width: {{ $numWidth }}mm;">N°</th>
                <th rowspan="2" style="width: {{ $cedulaWidth }}mm;">Cédula</th>
                <th rowspan="2" style="width: {{ $nameWidth }}mm; text-align: left; padding-left: 3px;">Apellido y Nombre</th>
                @foreach($subjects as $subject)
                    <th colspan="{{ $colsPerSubject }}" style="width: {{ round($subColWidth * $colsPerSubject, 2) }}mm;" title="{{ $subject->name }}">
                        {{ $subject->code ?: \Illuminate\Support\Str::limit($subject->name, 14, '') }}
                    </th>
                @endforeach
            </tr>
            <tr>
                @foreach($subjects as $subject)
                    @foreach($relevantLapses as $relLapse)
                        <th class="sub-header {{ $relLapse->id === $lapse->id ? 'current-lapse-th' : '' }}" style="width: {{ $subColWidth }}mm;">
                            L{{ $relLapse->number }}
                        </th>
                    @endforeach
                    <th class="sub-header adj-th" style="width: {{ $subColWidth }}mm;">Aj.</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($enrollments as $i => $enrollment)
                @php
                    $firstLast = explode(' ', trim((string) ($enrollment->student->last_name ?? '')))[0] ?? '';
                    $firstName = explode(' ', trim((string) ($enrollment->student->first_name ?? '')))[0] ?? '';
                    $shortName = trim("{$firstLast}, {$firstName}", ', ');
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="cedula-cell">{{ $enrollment->student->cedula }}</td>
                    <td class="left-align">{{ $shortName }}</td>
                    @foreach($subjects as $subject)
                        @foreach($relevantLapses as $relLapse)
                            @php
                                $grade = $enrollment->grades
                                    ->where('subject_id', $subject->id)
                                    ->where('lapse_id', $relLapse->id)
                                    ->first();
                                $score = '—';
                                $isFailed = false;
                                if ($grade) {
                                    $isQualitative = $subject->grading_type === 'qualitative'
                                        || str_contains(mb_strtolower($subject->name), 'grupos de creación');
                                    if ($isQualitative) {
                                        if ($grade->score !== null && is_numeric($grade->score)) {
                                            $num = (int) round((float) $grade->score);
                                            $score = match (true) {
                                                $num >= 19 => 'A',
                                                $num >= 16 => 'B',
                                                $num >= 13 => 'C',
                                                $num >= 10 => 'D',
                                                default    => 'E',
                                            };
                                        } else {
                                            $score = $grade->score ?? '—';
                                        }
                                    } else {
                                        $val = $grade->definitive;
                                        $score = fmod($val, 1) == 0 ? (int) $val : number_format($val, 1);
                                        $isFailed = $val < 9.5;
                                    }
                                }
                            @endphp
                            <td class="{{ $relLapse->id === $lapse->id ? 'current-lapse-td' : '' }} {{ $isFailed ? 'failed' : '' }}">
                                {{ $score }}
                            </td>
                        @endforeach
                        <td class="adj-cell">&nbsp;</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- ===== FIRMAS DE CONSTANCIA ===== --}}
    <table class="signatures">
        <tr>
            <td><div class="sig-line">Coordinador(a) de Año</div></td>
            <td><div class="sig-line">Control de Estudio</div></td>
            <td><div class="sig-line">Fecha / Sello del Plantel</div></td>
        </tr>
    </table>
</body>
</html>
