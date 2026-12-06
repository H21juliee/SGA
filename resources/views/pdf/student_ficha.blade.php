<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Ficha de Inscripción - {{ $student->full_name }}</title>
    <style>
        /* Hoja Oficio (legal): 612 x 1008 pt. Márgenes uniformes de 10 mm por lado. */
        @page {
            size: legal portrait;
            margin: 10mm;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7.6pt;
            line-height: 1.2;
            color: #000;
        }

        .page {
            width: 96%;
            margin: 16px;
        }

        .page-2 {
            page-break-before: always;
        }

        table.g {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.g td {
            border: 0.8pt solid #000;
            padding: 3pt 3.5pt;
            vertical-align: middle;
            overflow: hidden;
        }

        table.g+table.g {
            margin-top: -0.8pt;
        }

        .bar {
            background: #c9c9c9;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8pt;
        }

        .bar-title {
            background: #bdbdbd;
            font-weight: bold;
            text-align: center;
            font-size: 11pt;
            letter-spacing: 1pt;
            padding: 3.5pt;
        }

        .shade {
            background: #ececec;
        }

        .b {
            font-weight: bold;
        }

        .lbl {
            font-weight: bold;
        }

        .v {
            text-transform: uppercase;
        }

        .v-geo {
            font-size: 6.4pt;
            line-height: 1.15;
        }

        .c {
            text-align: center;
        }

        .r {
            text-align: right;
        }

        .small {
            font-size: 6.6pt;
        }

        .tiny {
            font-size: 6pt;
        }

        /* Círculo de selección estilo planilla */
        .o {
            display: inline-block;
            width: 8.5pt;
            height: 8.5pt;
            border: 0.8pt solid #000;
            border-radius: 50%;
            text-align: center;
            line-height: 8pt;
            font-size: 6.5pt;
            font-weight: bold;
            vertical-align: middle;
            margin: 0 2pt 0 1pt;
        }

        table.in {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.in td {
            border: none;
            padding: 0;
        }

        table.docs td {
            padding: 2pt 1.5pt;
            text-align: center;
            font-size: 6.6pt;
        }

        .head td {
            border: none !important;
            vertical-align: middle;
        }

        .logo-img {
            max-width: 50pt;
            max-height: 50pt;
        }

        .nw {
            white-space: nowrap;
        }

        .sign td {
            height: 62pt;
            vertical-align: bottom;
            text-align: center;
            font-weight: bold;
        }

        .note {
            font-size: 6.4pt;
            line-height: 1.3;
            text-align: justify;
            margin-top: 4pt;
        }

        .code {
            font-size: 6.5pt;
            text-align: right;
            margin-top: 2pt;
        }
    </style>
</head>

<body>
    @php
        $p = $profile;
        $schoolName = strtoupper($settings['school_name'] ?? 'INSTITUCIÓN EDUCATIVA');
        $schoolAddress = strtoupper($settings['school_address'] ?? ($settings['address'] ?? ''));
        $schoolCode = strtoupper($settings['school_code'] ?? ($settings['dea_code'] ?? ''));

        // Logo institucional desde configuración (incrustado en base64 para DomPDF)
        $rawLogo = ltrim((string) ($settings['logo_path'] ?? ''), '/');
        $logoFile = null;
        if ($rawLogo !== '') {
            foreach (
                [storage_path('app/public/' . $rawLogo), public_path($rawLogo), public_path('storage/' . $rawLogo)]
                as $candidate
            ) {
                if (is_file($candidate)) {
                    $logoFile = $candidate;
                    break;
                }
            }
        }
        $logoBase64 = $logoFile
            ? 'data:image/' .
                (strtolower(pathinfo($logoFile, PATHINFO_EXTENSION)) ?: 'png') .
                ';base64,' .
                base64_encode(file_get_contents($logoFile))
            : null;

        // Helpers
        $o = fn(bool $v): string => '<span class="o">' . ($v ? 'X' : '&nbsp;') . '</span>';
        $yn = fn(bool $isYes, bool $isNo): string => '<span class="nw">Sí' .
            $o($isYes) .
            '</span> <span class="nw">No' .
            $o($isNo) .
            '</span>';
        $up = fn($v): string => strtoupper($v instanceof \BackedEnum ? (string) $v->value : (string) $v);
        $fmtDate = fn($d): string => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '____/____/______';
        $age = fn($d): string => $d ? (string) \Carbon\Carbon::parse($d)->age : '';
        $val = fn($v, string $fallback = ''): string => e($v !== null && $v !== '' ? $v : $fallback);

        // Datos académicos
        $yearLabel = $activeYear?->name ?? '20___ - 20___';
        $gradeOrder =
            (int) ($currentEnrollment?->section?->gradeLevel?->order_num ??
                ($student->targetGradeLevel?->order_num ?? 0));
        $sectionName = $currentEnrollment?->section?->name ?? '';
        $enrollType = $up($currentEnrollment?->enrollment_type);
        $isRep = in_array($enrollType, ['REPEATER', 'REPEATING', 'REP'], true);
        $isNI =
            !$isRep &&
            ($student->entry_type === 'new' || $student->entry_type === 'transfer') &&
            $student->enrollments->count() <= 1;
        $isReg = !$isNI && !$isRep;
        $pendingSubjects = $student->subjectDebts?->map(fn($d) => $d->subject?->name)->filter()->implode(', ') ?? '';

        // Recaudos
        $docsList = collect($p?->documents_consignment ?? []);
        $doc = function (string $code) use ($docsList): ?bool {
            $f = $docsList->firstWhere('code', $code);
            return $f ? (bool) ($f['delivered'] ?? false) : null;
        };

        $livesWith = $p?->lives_with ?? [];
        $interest = array_values(array_filter($p?->interest_groups ?? []));
        $learning = $p?->learning_difficulties ?? [];
        $services = $p?->functioning_services ?? [];
        $facilities = $p?->community_institutions ?? [];
        $missions = $p?->social_missions ?? [];
        $problems = $p?->school_problems ?? [];
        $extra = $up($p?->additional_services);
        $religion = $up($p?->religion);
        $visit = $up($p?->doctor_visit_frequency);
        $relDetail = $up($p?->relatives_in_school_detail);
        $relKinship = str_contains($relDetail, '—') ? trim(explode('—', $relDetail)[1] ?? '') : '';

        $motherIsRep = $student->mother_id && (int) $student->mother_id === (int) $student->guardian_id;
        $fatherIsRep = $student->father_id && (int) $student->father_id === (int) $student->guardian_id;
        $otherRep = !$motherIsRep && !$fatherIsRep ? $student->guardian : null;

        $edu = function ($actual, string $opt) use ($up): bool {
            $a = $up($actual);
            return match ($opt) {
                'SECUNDARIA' => in_array($a, ['SECUNDARIA', 'BACHILLER', 'TECNICO MEDIO'], true),
                'UNIVERSITARIA' => in_array($a, ['UNIVERSITARIA', 'UNIVERSITARIO', 'T.S.U.'], true),
                default => $a === $opt,
            };
        };
        $workIs = function ($type, string $kind) use ($up): bool {
            $t = $up($type);
            return match ($kind) {
                'PERM' => str_contains($t, 'FIJO') || str_contains($t, 'PERMANENTE'),
                'TEMP' => str_contains($t, 'CONTRATADO') ||
                    str_contains($t, 'EVENTUAL') ||
                    str_contains($t, 'TEMPORAL'),
                'IND' => str_contains($t, 'INDEPENDIENTE'),
                default => false,
            };
        };
    @endphp

    {{-- Bloque reutilizable: datos de Madre / Padre / Representante (misma estructura de la planilla) --}}
    @php
        $personRows = function ($person) use ($o, $val, $fmtDate, $age, $edu, $workIs, $up) {
            $has = (bool) $person;
            $html = '';
            $html .=
                '<tr>' .
                '<td colspan="4"><span class="lbl">C.I.:</span> <span class="v">' .
                $val($person?->cedula) .
                '</span></td>' .
                '<td colspan="8"><span class="lbl">Apellidos:</span> <span class="v">' .
                $val($person?->last_name) .
                '</span></td>' .
                '<td colspan="8"><span class="lbl">Nombres:</span> <span class="v">' .
                $val($person?->first_name) .
                '</span></td>' .
                '</tr>';
            $html .=
                '<tr>' .
                '<td colspan="4"><span class="lbl">Fecha de Nac.:</span> ' .
                ($has ? $fmtDate($person->birth_date) : '___/___/_____') .
                '</td>' .
                '<td colspan="7"><span class="lbl">Lugar de Nac.:</span> <span class="v v-geo">' .
                $val($person?->full_birth_place) .
                '</span></td>' .
                '<td colspan="6"><span class="lbl">Nacionalidad:</span> V' .
                $o($person?->nationality === 'V') .
                ' E' .
                $o($person?->nationality === 'E') .
                '</td>' .
                '<td colspan="3"><span class="lbl">Edad:</span> ' .
                ($has ? $age($person->birth_date) : '') .
                '</td>' .
                '</tr>';
            $html .=
                '<tr>' .
                '<td colspan="4"><span class="lbl">Nivel de instrucción:</span></td>' .
                '<td colspan="3">Primaria' .
                $o($edu($person?->education_level, 'PRIMARIA')) .
                '</td>' .
                '<td colspan="3">Secundaria' .
                $o($edu($person?->education_level, 'SECUNDARIA')) .
                '</td>' .
                '<td colspan="3">Universitaria' .
                $o($edu($person?->education_level, 'UNIVERSITARIA')) .
                '</td>' .
                '<td colspan="3">Postgrado' .
                $o($edu($person?->education_level, 'POSTGRADO')) .
                '</td>' .
                '<td colspan="4">Completa' .
                $o($up($person?->education_status) === 'COMPLETA') .
                ' Incompleta' .
                $o($up($person?->education_status) === 'INCOMPLETA') .
                '</td>' .
                '</tr>';
            $html .=
                '<tr>' .
                '<td colspan="4"><span class="lbl">Trabaja:</span> Sí' .
                $o((bool) $person?->is_working) .
                ' No' .
                $o($has && !$person->is_working) .
                '</td>' .
                '<td colspan="7">Para el Sector Público' .
                $o(str_contains($up($person?->work_sector), 'PUBLICO')) .
                ' Privado' .
                $o(str_contains($up($person?->work_sector), 'PRIVADO')) .
                '</td>' .
                '<td colspan="9"><span class="lbl">Profesión u ocupación:</span> <span class="v">' .
                $val($person?->occupation) .
                '</span></td>' .
                '</tr>';
            $html .=
                '<tr>' .
                '<td colspan="5"><span class="lbl">En caso de trabajar ¿El trabajo es?:</span></td>' .
                '<td colspan="4">Permanente' .
                $o($workIs($person?->work_type, 'PERM')) .
                '</td>' .
                '<td colspan="4">Temporal' .
                $o($workIs($person?->work_type, 'TEMP')) .
                '</td>' .
                '<td colspan="7">Trabajador independiente' .
                $o($workIs($person?->work_type, 'IND')) .
                '</td>' .
                '</tr>';
            $html .=
                '<tr><td colspan="20"><span class="lbl">Dirección de Habitación:</span> <span class="v v-geo">' .
                $val($person?->full_address) .
                '</span></td></tr>';
            $html .=
                '<tr>' .
                '<td colspan="6"><span class="lbl">N° Telefónico fijo:</span> ' .
                $val($person?->phone_home) .
                '</td>' .
                '<td colspan="6"><span class="lbl">N° Telefónico celular:</span> ' .
                $val($person?->phone) .
                '</td>' .
                '<td colspan="8"><span class="lbl">e-mail:</span> ' .
                e(strtolower((string) $person?->email)) .
                '</td>' .
                '</tr>';
            return $html;
        };
        $cols = str_repeat('<col style="width:5%">', 20);
    @endphp

    {{-- ===================================================== --}}
    {{-- PÁGINA 1 (ANVERSO)                                     --}}
    {{-- ===================================================== --}}
    <div class="page">

        {{-- Cintillo institucional (configuración del sistema) --}}
        <table class="g head" style="margin-bottom: 3pt;">
            <tr>
                <td style="width: 42%;">
                    <div class="tiny b">REPÚBLICA BOLIVARIANA DE VENEZUELA</div>
                    <div style="font-size: 8pt;">Ministerio del Poder Popular para la</div>
                    <div style="font-size: 17pt; font-weight: bold; letter-spacing: 1pt;">EDUCACIÓN</div>
                </td>
                <td style="width: 16%;" class="c">
                    @if ($logoBase64)
                        <img src="{{ $logoBase64 }}" class="logo-img" alt="Logo">
                    @endif
                </td>
                <td style="width: 42%;" class="c">
                    <div style="font-size: 9.5pt; font-weight: bold; font-style: italic;">{{ $schoolName }}</div>
                    @if ($schoolAddress)
                        <div style="font-size: 8pt; font-style: italic;">{{ $schoolAddress }}</div>
                    @endif
                    @if ($schoolCode)
                        <div class="small">CÓD. DEA: {{ $schoolCode }}</div>
                    @endif
                </td>
            </tr>
        </table>

        {{-- Recuadro administrativo --}}
        <table class="g">
            {!! '<colgroup>' . $cols . '</colgroup>' !!}
            <tr>
                <td colspan="20" class="bar-title">FICHA DE INSCRIPCIÓN</td>
            </tr>
            <tr class="c">
                <td colspan="3" rowspan="2" class="b">Estudiante<br><br>Foto</td>
                <td colspan="3" class="b small">AÑO ESCOLAR</td>
                <td colspan="6" class="b small">ADSCRITO A LA COORDINACIÓN PEDAGÓGICA DE:</td>
                <td colspan="3" class="b small">CONDICIÓN</td>
                <td colspan="2" class="b small">SECCIÓN</td>
                <td colspan="3" class="b small">MATERIA(S) PENDIENTE(S)</td>
            </tr>
            <tr class="c">
                <td colspan="3" class="b">{{ $yearLabel }}</td>
                <td colspan="6">
                    @for ($g = 1; $g <= 5; $g++)
                        {{ $g }}º{!! $o($gradeOrder === $g) !!}
                    @endfor
                </td>
                <td colspan="3" class="small">
                    NI{!! $o($isNI) !!}REG{!! $o($isReg) !!}REP{!! $o($isRep) !!}</td>
                <td colspan="2" class="b">{{ $sectionName }}</td>
                <td colspan="3" class="small v">{{ $pendingSubjects ?: 'NINGUNA' }}</td>
            </tr>
            <tr>
                <td colspan="20" class="c small b shade">[Observación.- Este renglón será llenado sólo por
                    funcionarios de la institución]</td>
            </tr>
        </table>

        @php
            $docCols = [
                ['Partida Nac.', 'birth_certificate'],
                ['Cédula Est.', 'student_id_card'],
                ['Cédula Repr.', 'guardian_id_card'],
                ['Boleta / Notas / Boletín', 'academic_certificate'],
                ['Fotos Est.', 'student_photos'],
                ['Fotos Repr.', 'guardian_photos'],
                ['Hist. SIGE', 'sige_history'],
                ['Const. Residencia', 'residence_proof'],
                ['Acuerdos Conv.', 'coexistence_agreements'],
            ];
        @endphp
        <table class="g docs">
            <tr>
                <td rowspan="2" class="b" style="width: 13%;">Documentos<br>que consigna</td>
                @foreach ($docCols as [$label, $code])
                    <td class="b shade">{{ $label }}</td>
                @endforeach
            </tr>
            <tr>
                @foreach ($docCols as [$label, $code])
                    @php $st = $doc($code); @endphp
                    <td>Sí{!! $o($st === true) !!}No{!! $o($st === false) !!}</td>
                @endforeach
            </tr>
        </table>

        <table class="g">
            {!! '<colgroup>' . $cols . '</colgroup>' !!}
            <tr>
                <td colspan="20"><span class="lbl">Medida de protección / Autorización:</span> <span
                        class="v">{{ $otherRep ? ($p?->representative_reason ?: '') : '' }}</span></td>
            </tr>

            {{-- 1.- DATOS DEL ESTUDIANTE --}}
            <tr>
                <td colspan="20" class="bar">1.- Datos del Estudiante</td>
            </tr>
            <tr>
                <td colspan="4"><span class="lbl">C.I.:</span> {{ $student->cedula ?: 'EN TRÁMITE' }}</td>
                <td colspan="6"><span class="lbl">Apellidos:</span> <span
                        class="v">{{ $student->last_name }}</span></td>
                <td colspan="6"><span class="lbl">Nombres:</span> <span
                        class="v">{{ $student->first_name }}</span></td>
                <td colspan="4"><span class="lbl">Sexo:</span> M{!! $o($student->gender === 'M') !!} F{!! $o($student->gender === 'F') !!}
                </td>
            </tr>
            <tr>
                <td colspan="4"><span class="lbl">Fecha de Nac.:</span> {{ $fmtDate($student->birth_date) }}</td>
                <td colspan="2"><span class="lbl">Edad:</span> {{ $age($student->birth_date) }}</td>
                <td colspan="9"><span class="lbl">Lugar de Nac.:</span> <span
                        class="v v-geo">{{ $student->full_birth_place }}</span></td>
                <td colspan="5"><span class="lbl">Nacionalidad:</span> V{!! $o($student->nationality === 'V') !!}
                    E{!! $o($student->nationality === 'E') !!}</td>
            </tr>
            <tr>
                <td colspan="14"><span class="lbl">Dirección de Habitación:</span> <span
                        class="v v-geo">{{ $student->full_address }}</span></td>
                <td colspan="6"><span class="lbl">Sector:</span> <span
                        class="v">{{ $student->community?->name }}</span></td>
            </tr>
            <tr>
                <td colspan="6"><span class="lbl">N° Telefónico fijo:</span> {{ $student->phone_home }}</td>
                <td colspan="6"><span class="lbl">N° Telefónico celular:</span> {{ $student->phone_mobile }}</td>
                <td colspan="8"><span class="lbl">e-mail:</span> {{ strtolower((string) $student->email) }}</td>
            </tr>
            <tr>
                <td colspan="9"><span class="lbl">Vive con:</span> Madre{!! $o(in_array('Madre', $livesWith, true)) !!}
                    Padre{!! $o(in_array('Padre', $livesWith, true)) !!} Otro(s){!! $o(in_array('Otros', $livesWith, true)) !!}</td>
                <td colspan="11"><span class="lbl">Parentesco (otros):</span> <span
                        class="v">{{ $otherRep?->relationship }}</span></td>
            </tr>
            <tr>
                <td colspan="10"><span class="lbl">¿Cuántas personas integran el grupo familiar?:</span>
                    {{ $p?->family_group_count }}</td>
                <td colspan="10"><span class="lbl">¿Cuántas aportan económicamente?:</span>
                    {{ $p?->economic_contributors_count }}</td>
            </tr>
            <tr>
                <td colspan="4"><span class="lbl">Religión que profesa:</span></td>
                <td colspan="3">Católica{!! $o(str_contains($religion, 'CAT')) !!}</td>
                <td colspan="3">Evangélica{!! $o(str_contains($religion, 'EVANG')) !!}</td>
                <td colspan="4">Testigo de Jehová{!! $o(str_contains($religion, 'JEHOV')) !!}</td>
                <td colspan="6"><span class="lbl">Otra:</span> <span
                        class="v">{{ $religion && !str_contains($religion, 'CAT') && !str_contains($religion, 'EVANG') && !str_contains($religion, 'JEHOV') ? $p?->religion : '' }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="12"><span class="lbl">Practica actividades Extracátedra
                        (cultural/deportiva/científica/académica)?:</span> Sí{!! $o((bool) $p?->extracurricular_activities) !!}
                    No{!! $o(!$p?->extracurricular_activities) !!}</td>
                <td colspan="8"><span class="lbl">¿Cuál?:</span> <span
                        class="v">{{ $p?->extracurricular_activities_detail }}</span></td>
            </tr>
            <tr>
                <td colspan="5"><span class="lbl">Presenta Constancia:</span> Sí{!! $o((bool) $p?->extracurricular_has_certificate) !!}
                    No{!! $o(!$p?->extracurricular_has_certificate) !!}</td>
                <td colspan="3" class="small b">Grupo de interés que desea integrar</td>
                <td colspan="4"><span class="lbl">1</span> <span
                        class="v small">{{ $interest[0] ?? '' }}</span></td>
                <td colspan="4"><span class="lbl">2</span> <span
                        class="v small">{{ $interest[1] ?? '' }}</span></td>
                <td colspan="4"><span class="lbl">3</span> <span
                        class="v small">{{ $interest[2] ?? '' }}</span></td>
            </tr>
            <tr>
                <td colspan="5"><span class="lbl">Acceso a internet:</span> {!! $yn((bool) $p?->has_internet, !$p?->has_internet) !!}</td>
                <td colspan="5"><span class="lbl">Usa el comedor:</span> {!! $yn((bool) $p?->uses_canteen, !$p?->uses_canteen) !!}</td>
                <td colspan="5"><span class="lbl">Comunidad Indígena:</span> <span
                        class="v">{{ $p?->indigenous_community }}</span></td>
                <td colspan="5"><span class="lbl">Cédula Indígena:</span> {!! $yn((bool) $p?->has_indigenous_id, !$p?->has_indigenous_id) !!}</td>
            </tr>
            <tr>
                <td colspan="7"><span class="lbl">Hay familiares estudiando en la institución:</span>
                    Sí{!! $o((bool) $p?->has_relatives_in_school) !!} No{!! $o(!$p?->has_relatives_in_school) !!}</td>
                <td colspan="7">
                    @for ($g = 1; $g <= 5; $g++)
                        {{ $g }}º{!! $o(str_contains($relDetail, $g . '°') || str_contains($relDetail, $g . 'º')) !!}
                    @endfor
                </td>
                <td colspan="6"><span class="lbl">Parentesco:</span> <span
                        class="v">{{ $relKinship }}</span></td>
            </tr>
            <tr>
                <td colspan="14"><span class="lbl">De quién recibe apoyo para actividades escolares:</span> <span
                        class="v">{{ $p?->homework_support_person }}</span></td>
                <td colspan="6"><span class="lbl">Canaima:</span> Sí{!! $o((bool) $p?->has_canaima) !!}
                    No{!! $o(!$p?->has_canaima) !!}</td>
            </tr>
            <tr>
                <td colspan="7"><span class="lbl">Viene de aula integrada:</span> Sí{!! $o((bool) $p?->from_integrated_classroom) !!}
                    No{!! $o(!$p?->from_integrated_classroom) !!}</td>
                <td colspan="13"><span class="lbl">Motivo:</span> <span
                        class="v">{{ $p?->integrated_classroom_reason }}</span></td>
            </tr>

            {{-- INFORMACIÓN DE SALUD --}}
            <tr>
                <td colspan="20" class="bar">Información de Salud</td>
            </tr>
            <tr>
                <td colspan="15"><span class="lbl">1.</span> ¿Tiene alguna enfermedad que requiera periódicamente
                    tratamiento o control médico?</td>
                <td colspan="5" class="c">Sí{!! $o((bool) $p?->has_medical_condition) !!} No{!! $o(!$p?->has_medical_condition) !!}</td>
            </tr>
            <tr>
                <td colspan="10"><span class="lbl">¿Cuál?:</span> <span
                        class="v">{{ $p?->medical_condition_detail }}</span></td>
                <td colspan="4"><span class="lbl">Grupo Sanguíneo:</span> {{ $p?->blood_type }}</td>
                <td colspan="3"><span class="lbl">Talla:</span> {{ $p?->height ? $p->height . ' cm' : '' }}
                </td>
                <td colspan="3"><span class="lbl">Peso:</span> {{ $p?->weight ? $p->weight . ' kg' : '' }}</td>
            </tr>
            <tr>
                <td colspan="6"><span class="lbl">¿Tiene algún tipo de alergia?:</span> {!! $yn((bool) $p?->has_allergies, !$p?->has_allergies) !!}
                </td>
                <td colspan="7"><span class="lbl">¿Cuál?:</span> <span
                        class="v">{{ $p?->allergies_detail }}</span></td>
                <td colspan="7"><span class="lbl">Medicación Ed. Física:</span> {!! $yn((bool) $p?->requires_pe_medication, !$p?->requires_pe_medication) !!}</td>
            </tr>
            <tr>
                <td colspan="15"><span class="lbl">2.</span> En caso de ser afirmativa cualquiera de las dos
                    anteriores, consigna <span class="b">CONSTANCIA MÉDICA VIGENTE</span></td>
                <td colspan="5" class="c">Sí{!! $o((bool) $p?->has_medical_certificate) !!} No{!! $o(!$p?->has_medical_certificate) !!}</td>
            </tr>
            <tr>
                <td colspan="14">Presenta dificultades en el aprendizaje (lenguaje, auditivos, motrices,
                    intelectuales, emocionales, otras):
                    <span class="v b">{{ !empty($learning) ? implode(', ', $learning) : '' }}</span>
                </td>
                <td colspan="6" class="c">Sí{!! $o(!empty($learning)) !!} No{!! $o(empty($learning)) !!}</td>
            </tr>
            <tr>
                <td colspan="7"><span class="lbl">¿Cuál?:</span> <span
                        class="v">{{ $p?->learning_difficulties_detail }}</span></td>
                <td colspan="6"><span class="lbl">Consulta Psicopedagógica:</span> {!! $yn((bool) $p?->attends_psychopedagogy, !$p?->attends_psychopedagogy) !!}</td>
                <td colspan="7"><span class="lbl">Informe médico / Especialista:</span> {!! $yn((bool) $p?->has_specialist_report, !$p?->has_specialist_report) !!}
                </td>
            </tr>
            <tr>
                <td colspan="5"><span class="lbl">¿Con qué regularidad visita al médico?:</span></td>
                <td colspan="3">Mensualmente{!! $o(str_contains($visit, 'MENSUAL')) !!}</td>
                <td colspan="4">Trimestralmente{!! $o(str_contains($visit, 'TRIMESTRAL')) !!}</td>
                <td colspan="4">Semestralmente{!! $o(str_contains($visit, 'SEMESTRAL')) !!}</td>
                <td colspan="4">Cuando está enfermo{!! $o(str_contains($visit, 'ENFERMO')) !!}</td>
            </tr>
            <tr>
                <td colspan="7"><span class="lbl">Historia médica en hospital:</span> {!! $yn((bool) $p?->has_hospital_history, !$p?->has_hospital_history) !!}
                </td>
                <td colspan="3"><span class="lbl">N°:</span> {{ $p?->hospital_history_number }}</td>
                <td colspan="6"><span class="lbl">Carnet de discapacidad:</span> {!! $yn((bool) $p?->has_disability_card, !$p?->has_disability_card) !!}</td>
                <td colspan="4"><span class="lbl">N°:</span> {{ $p?->disability_card_number }}</td>
            </tr>

            {{-- 2.- DATOS DE LA MADRE / 3.- DATOS DEL PADRE --}}
            @foreach ([['2.- Datos de la Madre', $student->mother, $motherIsRep], ['3.- Datos del Padre', $student->father, $fatherIsRep]] as [$title, $person, $isLegal])
                <tr>
                    <td colspan="10" class="bar">{{ $title }}</td>
                    <td colspan="10" class="bar r" style="font-size: 6.8pt; padding-right: 5pt;">[REPRESENTANTE
                        LEGAL ante la institución: {!! $yn((bool) $isLegal, !$isLegal) !!}]</td>
                </tr>
                {!! $personRows($person) !!}
                <tr>
                    <td colspan="9"><span class="lbl">Presenta una condición médica u otra índole:</span>
                        Sí{!! $o((bool) $person?->has_health_condition) !!} No{!! $o($person && !$person->has_health_condition) !!}</td>
                    <td colspan="11"><span class="lbl">¿Cuál?:</span> <span
                            class="v">{{ $person?->health_condition_detail }}</span></td>
                </tr>
            @endforeach
        </table>
    </div>

    {{-- ===================================================== --}}
    {{-- PÁGINA 2 (REVERSO)                                     --}}
    {{-- ===================================================== --}}
    <div class="page page-2">
        <table class="g">
            {!! '<colgroup>' . $cols . '</colgroup>' !!}

            {{-- 4.- REPRESENTANTE LEGAL --}}
            <tr>
                <td colspan="20" class="bar">4.- Representante Legal
                    <span style="font-weight: normal; text-transform: none; font-size: 6.8pt;">(En caso de que ninguno
                        de los progenitores asuma el papel de representante legal ante la institución, favor
                        llenar)</span>
                </td>
            </tr>
            @if (!$otherRep && $student->guardian)
                <tr>
                    <td colspan="20" class="c small shade">
                        Representante legal asignado: <span
                            class="b">{{ $motherIsRep ? 'LA MADRE' : 'EL PADRE' }}</span>
                        ({{ $student->guardian->cedula }} — {{ $student->guardian->last_name }},
                        {{ $student->guardian->first_name }}). Ver sección {{ $motherIsRep ? '2' : '3' }}.
                    </td>
                </tr>
            @endif
            {!! $personRows($otherRep) !!}
            <tr>
                <td colspan="6"><span class="lbl">Parentesco:</span> <span
                        class="v">{{ $otherRep?->relationship }}</span></td>
                <td colspan="14"><span class="lbl">Razón por la cual representa al estudiante:</span> <span
                        class="v">{{ $otherRep ? $p?->representative_reason : '' }}</span></td>
            </tr>
            <tr>
                <td colspan="14"><span class="lbl">Consigna autorización firmada por su(s) representante(s)
                        legal(es)</span></td>
                <td colspan="3" class="c">SÍ{!! $o($otherRep && $p?->has_signed_authorization) !!}</td>
                <td colspan="3" class="c">NO{!! $o($otherRep && !$p?->has_signed_authorization) !!}</td>
            </tr>
            <tr>
                <td colspan="20" style="height: 14pt;"></td>
            </tr>

            {{-- 5.- SITUACIÓN HABITACIONAL --}}
            <tr>
                <td colspan="20" class="bar">5.- Situación Habitacional</td>
            </tr>
            @php
                $hType = $up($p?->housing_type);
                $hTen = $up($p?->housing_tenure);
                $hCond = $up($p?->housing_condition);
            @endphp
            <tr>
                <td colspan="4" class="lbl">Tipo de Vivienda:</td>
                <td colspan="3">Casa-Quinta{!! $o(str_contains($hType, 'QUINTA')) !!}</td>
                <td colspan="3">Casa{!! $o($hType === 'CASA') !!}</td>
                <td colspan="3">Rancho{!! $o(str_contains($hType, 'RANCHO')) !!}</td>
                <td colspan="3">Apartamento{!! $o(str_contains($hType, 'APARTAMENTO')) !!}</td>
                <td colspan="4"><span class="lbl">Otro:</span> <span
                        class="v small">{{ $hType && !preg_match('/QUINTA|^CASA$|RANCHO|APARTAMENTO/', $hType) ? $p?->housing_type : '' }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="4" class="lbl">Tenencia de la vivienda:</td>
                <td colspan="3">Propia{!! $o($hTen === 'PROPIA') !!}</td>
                <td colspan="5">Propia pagándola{!! $o(str_contains($hTen, 'PAGAND')) !!}</td>
                <td colspan="4">Alquilada{!! $o(str_contains($hTen, 'ALQUILAD')) !!}</td>
                <td colspan="4"><span class="lbl">Otra forma:</span> <span
                        class="v small">{{ $hTen && !preg_match('/^PROPIA$|PAGAND|ALQUILAD/', $hTen) ? $p?->housing_tenure : '' }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="4" class="lbl">Estado de la Vivienda:</td>
                <td colspan="4">Excelente{!! $o(str_contains($hCond, 'EXCELENTE')) !!}</td>
                <td colspan="4">Buena{!! $o(str_contains($hCond, 'BUEN')) !!}</td>
                <td colspan="4">Regular{!! $o(str_contains($hCond, 'REGULAR')) !!}</td>
                <td colspan="4">Mala{!! $o(str_contains($hCond, 'MAL')) !!}</td>
            </tr>
            <tr class="c">
                <td colspan="2" rowspan="2" class="lbl">Servicios Básicos</td>
                <td colspan="3" class="lbl">Agua</td>
                <td colspan="3" class="lbl">Luz</td>
                <td colspan="3" class="lbl">Cloacas</td>
                <td colspan="3" class="lbl">Teléfono</td>
                <td colspan="3" class="lbl">Internet</td>
                <td colspan="3" class="lbl">TV Cable</td>
            </tr>
            <tr class="c">
                <td colspan="3">Sí{!! $o((bool) $p?->has_water) !!} No{!! $o(!$p?->has_water) !!}</td>
                <td colspan="3">Sí{!! $o((bool) $p?->has_electricity) !!} No{!! $o(!$p?->has_electricity) !!}</td>
                <td colspan="3">Sí{!! $o(str_contains($extra, 'CLOACA')) !!} No{!! $o(!str_contains($extra, 'CLOACA')) !!}</td>
                <td colspan="3">Sí{!! $o(str_contains($extra, 'TEL')) !!} No{!! $o(!str_contains($extra, 'TEL')) !!}</td>
                <td colspan="3">Sí{!! $o((bool) $p?->has_internet) !!} No{!! $o(!$p?->has_internet) !!}</td>
                <td colspan="3">Sí{!! $o(str_contains($extra, 'CABLE')) !!} No{!! $o(!str_contains($extra, 'CABLE')) !!}</td>
            </tr>

            {{-- 6.- DATOS DE LA COMUNIDAD --}}
            <tr>
                <td colspan="20" class="bar">6.- Datos de la Comunidad</td>
            </tr>
            <tr>
                <td colspan="7"><span class="lbl">Nombre de la Comunidad:</span> <span
                        class="v">{{ $p?->community_name ?: $student->community?->name }}</span></td>
                <td colspan="6"><span class="lbl">Pertenece a Consejo Comunal:</span> Sí{!! $o((bool) $p?->belongs_to_communal_council) !!}
                    No{!! $o(!$p?->belongs_to_communal_council) !!}</td>
                <td colspan="7"><span class="lbl">Nombre de algún miembro:</span> <span
                        class="v">{{ $p?->communal_council_member_name }}</span></td>
            </tr>
            <tr>
                <td colspan="20"><span class="lbl">Teléfono de consejo comunal:</span>
                    {{ $p?->communal_council_phone }}</td>
            </tr>
            <tr>
                <td colspan="4" class="lbl">¿Cuáles servicios funcionan?</td>
                <td colspan="16">
                    @foreach (['Electricidad', 'Aguas blancas', 'Cloacas', 'Aseo urbano', 'Telefonía', 'Transporte público', 'Gas comunal'] as $s)
                        {{ $s }}{!! $o(in_array($s, $services, true)) !!}&nbsp;
                    @endforeach
                </td>
            </tr>
            <tr>
                <td colspan="4" class="lbl">¿Cuál es la calidad de estos servicios?</td>
                @php $sq = $up($p?->services_quality); @endphp
                <td colspan="4">Excelente{!! $o($sq === 'EXCELENTE') !!}</td>
                <td colspan="4">Bueno{!! $o($sq === 'BUENO') !!}</td>
                <td colspan="4">Regular{!! $o($sq === 'REGULAR') !!}</td>
                <td colspan="4">Deficiente{!! $o($sq === 'DEFICIENTE') !!}</td>
            </tr>
            <tr>
                <td colspan="6"><span class="lbl">El grupo familiar se beneficia y/o participa en alguna de las
                        misiones sociales del gobierno:</span></td>
                <td colspan="3" class="c">Sí{!! $o(!empty($missions)) !!} No{!! $o(empty($missions)) !!}</td>
                <td colspan="11" class="small">
                    <span class="lbl">Cuál:</span>
                    @foreach (['Robinson', 'Rivas', 'Sucre', 'Negra Hipólita', 'Barrio Adentro', 'Mercal', 'PDVAL', 'Amor Mayor', 'Vivienda Venezuela', 'Otra'] as $m)
                        {{ $m }}{!! $o(in_array($m, $missions, true)) !!}
                    @endforeach
                </td>
            </tr>
            <tr>
                <td colspan="20"><span class="lbl">Qué actividades culturales se realizan en tu comunidad:</span>
                    <span class="v">{{ $p?->community_cultural_activities }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="4" class="lbl">En tu comunidad hay:</td>
                <td colspan="16">
                    @foreach (['Parques', 'Canchas deportivas', 'Plazas', 'Biblioteca', 'Organizaciones religiosas', 'Centros / Módulos de salud'] as $f)
                        {{ $f }}{!! $o(in_array($f, $facilities, true)) !!}&nbsp;
                    @endforeach
                </td>
            </tr>

            {{-- 7.- PROBLEMAS EN EL LICEO --}}
            <tr>
                <td colspan="20" class="bar">7.- Problemas en el Liceo</td>
            </tr>
            @php
                $probRows = [
                    [
                        'Comercio de drogas',
                        'Consumo de drogas',
                        'Inseguridad',
                        'Falta de cooperación estudiantil',
                        'Bullying',
                    ],
                    [
                        'Deserción Escolar',
                        'Mal trato por parte de los docentes hacia los estudiantes',
                        'Infraestructura',
                    ],
                    ['Falta de apoyo de la madre y padre, representante o responsable'],
                ];
            @endphp
            @foreach ($probRows as $i => $row)
                <tr>
                    @if ($i === 0)
                        <td colspan="5" rowspan="3" class="small">¿Cuáles son los cuatro (4) principales
                            problemas que tú consideras son los más comunes en el Liceo?</td>
                    @endif
                    <td colspan="15" class="small">
                        @foreach ($row as $prob)
                            {{ $prob }}{!! $o(in_array($prob, $problems, true)) !!}&nbsp;&nbsp;
                        @endforeach
                        @if ($i === 2)
                            <span class="lbl">Otros:</span> <span
                                class="v">{{ $p?->school_problems_other }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            <tr>
                <td colspan="20" class="lbl">Otros Datos y/u Observaciones de Interés</td>
            </tr>
            <tr>
                <td colspan="20" style="height: 88pt; vertical-align: top;"><span
                        class="v">{{ $p?->observations }}</span></td>
            </tr>

            {{-- DECLARACIÓN Y FIRMAS --}}
            <tr>
                <td colspan="20" class="b" style="font-size: 7.4pt;">
                    DECLARAMOS: La información suministrada es fidedigna; Nos comprometemos a cumplir a cabalidad las
                    normas de convivencia de la institución que conocemos plenamente; y en cada año escolar será nuestro
                    deber actualizar la información estudiantil. Firman conformes:
                </td>
            </tr>
            <tr class="c b">
                <td colspan="6">Representante</td>
                <td colspan="5">Estudiante</td>
                <td colspan="3">Fecha</td>
                <td colspan="6">Docente que realiza la inscripción</td>
            </tr>
            <tr class="sign">
                <td colspan="6"></td>
                <td colspan="5"></td>
                <td colspan="3">____/____/______</td>
                <td colspan="6"></td>
            </tr>
        </table>

        <p class="note">
            <strong>Recaudos:</strong> 1.- Original y copia de partida de nacimiento del estudiante; 2.- (02) copias de
            cédulas de identidad, del estudiante y representante; 3.- Original y copia de boleta de promoción, boletín o
            notas certificadas, del estudiante; 4.- Original y copia de constancia de residencia, del estudiante; 5.-
            (02) Fotografía(s), del estudiante y representante; 6.- Original y copia de constancias o informe médico,
            deportivo y/o cultural, del estudiante, cuando aplique por la información suministrada; 7.- Historial SIGE
            (cuando aplique); 8.- Acuerdos de convivencia.
            La Boleta de Promoción es sólo para estudiantes de nuevo ingreso que cursarán estudios en Primer Año; las
            Notas Certificadas sólo para estudiantes de nuevo ingreso que cursarán estudios de Segundo a Quinto Año; el
            Boletín sólo para estudiantes regulares que cursarán estudios de Segundo a Quinto Año.
        </p>
        <div class="code">Generado por LEMBRA · {{ now()->format('d/m/Y h:i A') }}</div>
    </div>
</body>

</html>
