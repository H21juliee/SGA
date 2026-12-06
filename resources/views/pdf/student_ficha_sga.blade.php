<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Ficha Integral LEMBRA - {{ $student->full_name }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 8mm 10mm;
        }

        * {
            /* margin: 2px; */
            margin-top: 0;
            margin-bottom: 0;
            margin-left: 4px;
            margin-right: 4px;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7.5pt;
            line-height: 1.25;
            color: #1e293b;
        }

        /* Franja tricolor institucional */
        .ribbon {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5pt;
        }

        .ribbon td {
            height: 2.5pt;
            padding: 0;
            border: none;
        }

        /* Cabecera */
        .header-tbl {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6pt;
            border-bottom: 1.5pt solid #003399;
        }

        .header-tbl td {
            border: none;
            vertical-align: middle;
            padding-bottom: 4pt;
        }

        .logo-box {
            width: 36pt;
            height: 36pt;
            border: 1pt solid #cbd5e1;
            background: #f8fafc;
            text-align: center;
            vertical-align: middle;
        }

        .logo-img {
            max-width: 33pt;
            max-height: 33pt;
        }

        .doc-badge {
            background: #003399;
            color: #ffffff;
            padding: 4pt 7pt;
            text-align: right;
            font-weight: bold;
            font-size: 8.5pt;
            letter-spacing: 0.4pt;
        }

        .doc-sub {
            font-size: 6.6pt;
            color: #dbeafe;
            font-weight: normal;
            margin-top: 1pt;
        }

        /* Tarjetas de sección */
        .card {
            border: 0.7pt solid #cbd5e1;
            margin-bottom: 5pt;
            page-break-inside: avoid;
        }

        .card-head {
            margin: 0;
            background: #f1f5f9;
            border-bottom: 0.7pt solid #cbd5e1;
            border-left: 2.8pt solid #003399;
            padding: 2.8pt 6pt;
            font-weight: bold;
            font-size: 7.6pt;
            text-transform: uppercase;
            color: #0f172a;
            letter-spacing: 0.2pt;
        }

        .card-body {
            padding: 3.5pt 6pt;
        }

        /* Grillas de datos */
        table.grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.grid td {
            border: none;
            padding: 1.8pt 3.5pt;
            vertical-align: top;
            word-wrap: break-word;
        }

        .lbl {
            display: block;
            font-size: 6.2pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 0.5pt;
        }

        .val {
            font-size: 7.4pt;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
        }

        .val-normal {
            font-size: 7.2pt;
            font-weight: normal;
            color: #334155;
        }

        .val-email {
            font-size: 7.2pt;
            font-weight: bold;
            color: #0f172a;
            text-transform: lowercase;
        }

        /* Resumen superior */
        .hero {
            background: #f8fafc;
            border: 0.8pt solid #cbd5e1;
            border-left: 3pt solid #003399;
            padding: 4.5pt 7pt;
            margin-bottom: 5pt;
            page-break-inside: avoid;
        }

        .hero-name {
            font-size: 10.5pt;
            font-weight: bold;
            color: #003399;
            text-transform: uppercase;
        }

        .pill {
            display: inline-block;
            padding: 1pt 4.5pt;
            font-size: 6.6pt;
            font-weight: bold;
            text-transform: uppercase;
            border: 0.6pt solid #94a3b8;
            background: #ffffff;
            color: #1e293b;
            margin-right: 3pt;
            margin-top: 2pt;
        }

        .pill-blue {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1d4ed8;
        }

        .pill-green {
            background: #ecfdf5;
            border-color: #6ee7b7;
            color: #047857;
        }

        .pill-amber {
            background: #fffbeb;
            border-color: #fcd34d;
            color: #b45309;
        }

        /* Tabla compacta de grupo parental y firmas */
        table.tbl {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.tbl th,
        table.tbl td {
            border: 0.6pt solid #cbd5e1;
            padding: 2pt 4pt;
            font-size: 7pt;
            vertical-align: middle;
        }

        table.tbl th {
            background: #f1f5f9;
            font-weight: bold;
            text-transform: uppercase;
            color: #475569;
            text-align: left;
            font-size: 6.4pt;
        }

        .st-ok {
            color: #047857;
            font-weight: bold;
        }

        .st-no {
            color: #b45309;
            font-weight: bold;
        }

        .sign-tbl {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4pt;
            page-break-inside: avoid;
        }

        .sign-tbl td {
            border: 0.6pt solid #cbd5e1;
            height: 34pt;
            vertical-align: bottom;
            text-align: center;
            padding: 3pt;
            font-size: 7pt;
            font-weight: bold;
            color: #334155;
        }

        .footer {
            margin-top: 4pt;
            font-size: 6.3pt;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>

<body>
    @php
        $p = $profile;
        $schoolName = strtoupper($settings['school_name'] ?? 'LICEO “LUIS ENRIQUE MÁRQUEZ BARILLAS”');
        $schoolAddress = strtoupper($settings['school_address'] ?? ($settings['address'] ?? ''));
        $schoolCode = strtoupper($settings['school_code'] ?? ($settings['dea_code'] ?? ''));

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

        $fmtDate = fn($d): string => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : 'No especificada';
        $ageText = fn($d): string => $d ? \Carbon\Carbon::parse($d)->age . ' años' : '—';
        $yn = fn($v): string => $v ? 'SÍ' : 'NO';

        $yearLabel = $activeYear?->name ?? 'Año Escolar Activo';
        $gradeName =
            $currentEnrollment?->section?->gradeLevel?->name
                ?? ($eligibleGradeLevel?->name ?? ($student->targetGradeLevel?->name ?? 'Por asignar'));
        $sectionName = $currentEnrollment?->section?->name
            ? "Sección {$currentEnrollment->section->name}"
            : 'Sin sección asignada';

        $entryLabel = $conditionLabel ?? match ($student->entry_type) {
            'transfer' => 'Traslado',
            'new' => 'Nuevo Ingreso',
            default => 'Regular',
        };

        $motherIsRep = $student->mother_id && (int) $student->mother_id === (int) $student->guardian_id;
        $fatherIsRep = $student->father_id && (int) $student->father_id === (int) $student->guardian_id;
        $repRoleLabel = $motherIsRep
            ? 'Madre'
            : ($fatherIsRep
                ? 'Padre'
                : ($student->guardian?->relationship ?:
                'Representante Legal'));

        $docs = collect($p?->documents_consignment ?? []);
        $pendingDebts = $student->subjectDebts?->map(fn($d) => $d->subject?->name)->filter()->implode(', ') ?? '';
    @endphp

    <!-- Franja Tricolor Institucional -->
    <table class="ribbon">
        <tr>
            <td style="width: 34%; background: #FFCC00;"></td>
            <td style="width: 33%; background: #003399; text-align: center; vertical-align: middle; line-height: 2.5pt;">
                @for ($s = 0; $s < 8; $s++)
                    <span style="display: inline-block; width: 3pt; height: 0.9pt; background: #ffffff; margin: 0 2.2pt; vertical-align: middle;"></span>
                @endfor
            </td>
            <td style="width: 33%; background: #CF142B;"></td>
        </tr>
    </table>

    <!-- Cabecera Dinámica -->
    <table class="header-tbl">
        <tr>
            <td style="width: 9%;">
                <div class="logo-box">
                    @if ($logoBase64)
                        <img src="{{ $logoBase64 }}" class="logo-img" alt="Logo">
                    @else
                        <span style="font-size: 8pt; font-weight: bold; color: #003399;">LEMBRA</span>
                    @endif
                </div>
            </td>
            <td style="width: 55%; padding-left: 8pt;">
                <div style="font-size: 7pt; font-weight: bold; color: #64748b; text-transform: uppercase;">
                    Ministerio del Poder Popular para la Educación
                </div>
                <div style="font-size: 10.5pt; font-weight: bold; color: #0f172a; text-transform: uppercase;">
                    {{ $schoolName }}
                </div>
                @if ($schoolCode || $schoolAddress)
                    <div style="font-size: 7.2pt; color: #475569; margin-top: 1pt;">
                        {{ $schoolCode ? "Cód. DEA: {$schoolCode}" : '' }}{{ $schoolCode && $schoolAddress ? ' · ' : '' }}{{ $schoolAddress }}
                    </div>
                @endif
            </td>
            <td style="width: 36%;">
                <div class="doc-badge">
                    FICHA INTEGRAL DE INSCRIPCIÓN
                    <div class="doc-sub">Año Escolar: {{ $yearLabel }} · {{ now()->format('d/m/Y') }}</div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Resumen Principal del Estudiante -->
    <div class="hero">
        <table class="grid">
            <tr>
                <td style="width: 74%;">
                    <div class="hero-name">{{ $student->last_name }}, {{ $student->first_name }}</div>
                    <div>
                        <span class="pill pill-blue">{{ $student->cedula ?: 'Cédula en trámite' }}</span>
                        <span class="pill">{{ $gradeName }} · {{ $sectionName }}</span>
                        <span class="pill pill-green">{{ $entryLabel }}</span>
                        @if ($pendingDebts)
                            <span class="pill pill-amber">Pendientes: {{ $pendingDebts }}</span>
                        @endif
                    </div>
                </td>
                <td style="width: 26%; text-align: right; vertical-align: middle;">
                    <div
                        style="display: inline-block; width: 38pt; height: 42pt; border: 0.8pt dashed #94a3b8; text-align: center; line-height: 42pt; font-size: 6.5pt; color: #64748b; background: #fff;">
                        FOTO
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- 1. Datos Personales y Ubicación -->
    <div class="card">
        <div class="card-head">1. Datos de Identificación y Ubicación del Estudiante</div>
        <div class="card-body">
            <table class="grid">
                <tr>
                    <td style="width: 25%;"><span class="lbl">Fecha de Nacimiento</span><span
                            class="val">{{ $fmtDate($student->birth_date) }}
                            ({{ $ageText($student->birth_date) }})</span></td>
                    <td style="width: 25%;"><span class="lbl">Lugar de Nacimiento</span><span
                            class="val">{{ $student->full_birth_place ?: '—' }}</span></td>
                    <td style="width: 25%;"><span class="lbl">Sexo / Nacionalidad</span><span
                            class="val">{{ $student->gender === 'F' ? 'Femenino' : 'Masculino' }} ·
                            {{ $student->nationality === 'E' ? 'Extranjera' : 'Venezolana' }}</span></td>
                    <td style="width: 25%;"><span class="lbl">Comunidad / Sector</span><span
                            class="val">{{ $student->community?->name ?: '—' }}</span></td>
                </tr>
                <tr>
                    <td><span class="lbl">Teléfono Móvil</span><span
                            class="val">{{ $student->phone_mobile ?: '—' }}</span></td>
                    <td><span class="lbl">Teléfono Fijo</span><span
                            class="val">{{ $student->phone_home ?: '—' }}</span></td>
                    <td colspan="2"><span class="lbl">Correo Electrónico</span><span
                            class="val-email">{{ $student->email ?: '—' }}</span></td>
                </tr>
                <tr>
                    <td colspan="4"><span class="lbl">Dirección de Habitación</span><span
                            class="val">{{ $student->full_address ?: '—' }}</span></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- 2. Representante Legal, Madre y Padre -->
    <div class="card">
        <div class="card-head">2. Representante Legal y Grupo Parental</div>
        <div class="card-body">
            @if ($student->guardian)
                <table class="grid" style="margin-bottom: 5pt; background: #f8fafc; border: 0.6pt solid #cbd5e1;">
                    <tr>
                        <td style="width: 30%;"><span class="lbl">Representante Legal
                                ({{ $repRoleLabel }})</span><span class="val">{{ $student->guardian->last_name }},
                                {{ $student->guardian->first_name }}</span></td>
                        <td style="width: 20%;"><span class="lbl">Cédula</span><span
                                class="val">{{ $student->guardian->cedula }}</span></td>
                        <td style="width: 25%;"><span class="lbl">Teléfonos</span><span
                                class="val">{{ $student->guardian->phone ?: '—' }} /
                                {{ $student->guardian->phone_home ?: '—' }}</span></td>
                        <td style="width: 25%;"><span class="lbl">Ocupación</span><span
                                class="val">{{ $student->guardian->occupation ?: ($student->guardian->is_working ? 'Trabaja' : 'No trabaja') }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2"><span class="lbl">Dirección</span><span
                                class="val-normal">{{ $student->guardian->full_address ?: '—' }}</span></td>
                        <td><span class="lbl">Instrucción</span><span
                                class="val">{{ $student->guardian->education_level ?: '—' }}
                                {{ $student->guardian->education_status ? "({$student->guardian->education_status})" : '' }}</span>
                        </td>
                        <td><span class="lbl">Correo</span><span
                                class="val-email">{{ $student->guardian->email ?: '—' }}</span></td>
                    </tr>
                    @if (!$motherIsRep && !$fatherIsRep && ($p?->representative_reason || $p?->has_signed_authorization))
                        <tr>
                            <td colspan="3"><span class="lbl">Razón de Representación</span><span
                                    class="val">{{ $p?->representative_reason ?: '—' }}</span></td>
                            <td><span class="lbl">Autorización Firmada</span><span
                                    class="val">{{ $yn($p?->has_signed_authorization) }}</span></td>
                        </tr>
                    @endif
                </table>
            @endif

            @if ($student->mother || $student->father)
                <table class="tbl">
                    <thead>
                        <tr>
                            <th style="width: 12%;">Vínculo</th>
                            <th style="width: 28%;">Nombres y Apellidos</th>
                            <th style="width: 14%;">Cédula</th>
                            <th style="width: 18%;">Teléfonos</th>
                            <th style="width: 28%;">Instrucción / Ocupación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($student->mother)
                            <tr>
                                <td class="b">MADRE {{ $motherIsRep ? '(Rep.)' : '' }}</td>
                                <td class="v">{{ $student->mother->last_name }},
                                    {{ $student->mother->first_name }}</td>
                                <td>{{ $student->mother->cedula }}</td>
                                <td>{{ $student->mother->phone ?: '—' }}</td>
                                <td class="v">{{ $student->mother->education_level }} ·
                                    {{ $student->mother->occupation ?: '—' }}</td>
                            </tr>
                        @endif
                        @if ($student->father)
                            <tr>
                                <td class="b">PADRE {{ $fatherIsRep ? '(Rep.)' : '' }}</td>
                                <td class="v">{{ $student->father->last_name }},
                                    {{ $student->father->first_name }}</td>
                                <td>{{ $student->father->cedula }}</td>
                                <td>{{ $student->father->phone ?: '—' }}</td>
                                <td class="v">{{ $student->father->education_level }} ·
                                    {{ $student->father->occupation ?: '—' }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <!-- 3. Entorno Familiar y Educativo -->
    <div class="card">
        <div class="card-head">3. Entorno Familiar, Intereses y Recursos</div>
        <div class="card-body">
            <table class="grid">
                <tr>
                    <td style="width: 28%;"><span class="lbl">Vive con</span><span
                            class="val">{{ !empty($p?->lives_with) ? implode(', ', $p->lives_with) : '—' }}</span>
                    </td>
                    <td style="width: 24%;"><span class="lbl">Grupo Familiar / Aportantes</span><span
                            class="val">{{ $p?->family_group_count ?? '—' }} pers. /
                            {{ $p?->economic_contributors_count ?? '—' }} aportan</span></td>
                    <td style="width: 24%;"><span class="lbl">Religión</span><span
                            class="val">{{ $p?->religion ?: '—' }}</span></td>
                    <td style="width: 24%;"><span class="lbl">Apoyo Escolar</span><span
                            class="val">{{ $p?->homework_support_person ?: '—' }}</span></td>
                </tr>
                <tr>
                    <td><span class="lbl">Actividades Extraescolares</span><span
                            class="val">{{ $p?->extracurricular_activities ? ($p->extracurricular_activities_detail ?: 'SÍ') : 'NO' }}</span>
                    </td>
                    <td><span class="lbl">Grupos de Interés</span><span
                            class="val">{{ !empty(array_filter($p?->interest_groups ?? [])) ? implode(', ', array_filter($p->interest_groups)) : '—' }}</span>
                    </td>
                    <td><span class="lbl">Canaima / Comedor PAE</span><span class="val">Canaima:
                            {{ $yn($p?->has_canaima) }} · PAE: {{ $yn($p?->uses_canteen) }}</span></td>
                    <td><span class="lbl">Familiares en el Plantel</span><span
                            class="val">{{ $p?->has_relatives_in_school ? ($p->relatives_in_school_detail ?: 'SÍ') : 'NO' }}</span>
                    </td>
                </tr>
                @if ($p?->from_integrated_classroom || $p?->indigenous_community || $p?->has_indigenous_id)
                    <tr>
                        <td colspan="2"><span class="lbl">Aula Integrada</span><span
                                class="val">{{ $p?->from_integrated_classroom ? ($p->integrated_classroom_reason ?: 'SÍ') : 'NO' }}</span>
                        </td>
                        <td colspan="2"><span class="lbl">Comunidad / Cédula Indígena</span><span
                                class="val">{{ $p?->indigenous_community ?: 'No aplica' }} (Cédula:
                                {{ $yn($p?->has_indigenous_id) }})</span></td>
                    </tr>
                @endif
            </table>
        </div>
    </div>

    <!-- 4. Información Médica y Salud -->
    <div class="card">
        <div class="card-head">4. Información Médica y Salud</div>
        <div class="card-body">
            <table class="grid">
                <tr>
                    <td style="width: 20%;"><span class="lbl">Grupo Sanguíneo</span><span
                            class="val">{{ $p?->blood_type ?: '—' }}</span></td>
                    <td style="width: 20%;"><span class="lbl">Talla / Peso</span><span
                            class="val">{{ $p?->height ? "{$p->height} cm" : '—' }} /
                            {{ $p?->weight ? "{$p->weight} kg" : '—' }}</span></td>
                    <td style="width: 30%;"><span class="lbl">Visita al Médico</span><span
                            class="val">{{ $p?->doctor_visit_frequency ?: '—' }}</span></td>
                    <td style="width: 30%;"><span class="lbl">Constancia Médica / Ed. Física</span><span
                            class="val">Const.: {{ $yn($p?->has_medical_certificate) }} · Med. EF:
                            {{ $yn($p?->requires_pe_medication) }}</span></td>
                </tr>
                <tr>
                    <td colspan="2"><span class="lbl">Condición Médica / Tratamiento</span><span
                            class="val">{{ $p?->has_medical_condition ? ($p->medical_condition_detail ?: 'SÍ') : 'NINGUNA' }}</span>
                    </td>
                    <td colspan="2"><span class="lbl">Alergias</span><span
                            class="val">{{ $p?->has_allergies ? ($p->allergies_detail ?: 'SÍ') : 'NINGUNA' }}</span>
                    </td>
                </tr>
                <tr>
                    <td colspan="2"><span class="lbl">Dificultades de Aprendizaje</span><span
                            class="val">{{ !empty($p?->learning_difficulties) ? implode(', ', $p->learning_difficulties) : 'NINGUNA' }}</span>
                    </td>
                    <td><span class="lbl">Psicopedagogía / Inf. Esp.</span><span
                            class="val">{{ $yn($p?->attends_psychopedagogy) }} /
                            {{ $yn($p?->has_specialist_report) }}</span></td>
                    <td><span class="lbl">Hist. Hosp. / Carnet Disc.</span><span
                            class="val">{{ $p?->has_hospital_history ? ($p->hospital_history_number ?: 'SÍ') : 'NO' }}
                            / {{ $p?->has_disability_card ? ($p->disability_card_number ?: 'SÍ') : 'NO' }}</span></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- 5. Vivienda, Comunidad y Percepción Institucional -->
    <div class="card">
        <div class="card-head">5. Situación Habitacional, Comunidad y Observaciones</div>
        <div class="card-body">
            <table class="grid">
                <tr>
                    <td style="width: 34%;"><span class="lbl">Vivienda (Tipo / Tenencia / Estado)</span><span
                            class="val">{{ $p?->housing_type ?: '—' }} · {{ $p?->housing_tenure ?: '—' }} ·
                            {{ $p?->housing_condition ?: '—' }}</span></td>
                    <td style="width: 33%;"><span class="lbl">Servicios Básicos en Hogar</span><span
                            class="val">Agua: {{ $yn($p?->has_water) }} · Luz: {{ $yn($p?->has_electricity) }} ·
                            Internet: {{ $yn($p?->has_internet) }}</span></td>
                    <td style="width: 33%;"><span class="lbl">Consejo Comunal</span><span
                            class="val">{{ $p?->belongs_to_communal_council ? ($p->communal_council_member_name ?: 'SÍ') : 'NO' }}
                            {{ $p?->communal_council_phone ? "({$p->communal_council_phone})" : '' }}</span></td>
                </tr>
                <tr>
                    <td colspan="2"><span class="lbl">Servicios Comunitarios y Calidad</span><span
                            class="val">{{ !empty($p?->functioning_services) ? implode(', ', $p->functioning_services) : '—' }}
                            ({{ $p?->services_quality ?: 'N/E' }})</span></td>
                    <td><span class="lbl">Misiones Sociales</span><span
                            class="val">{{ !empty($p?->social_missions) ? implode(', ', $p->social_missions) : 'NINGUNA' }}</span>
                    </td>
                </tr>
                @if (!empty($p?->school_problems) || $p?->observations)
                    <tr>
                        <td colspan="3">
                            <span class="lbl">Principales Problemas Reportados y Observaciones</span>
                            <span class="val-normal">
                                {{ !empty($p?->school_problems) ? implode(' · ', $p->school_problems) : '' }}
                                {{ $p?->observations ? " | Obs: {$p->observations}" : '' }}
                            </span>
                        </td>
                    </tr>
                @endif
            </table>
        </div>
    </div>

    <!-- 6. Control de Recaudos (Cuadrícula Compacta Abreviada) -->
    @if ($docs->isNotEmpty())
        @php
            $shortNames = [
                'birth_certificate' => 'Partida Nac.',
                'student_id_card' => 'Cédula Est.',
                'student_photos' => 'Fotos Est.',
                'academic_certificate' => 'Boleta / Notas',
                'conduct_withdrawal_letter' => 'Const. Retiro',
                'medical_health_certificate' => 'Cert. Salud',
                'sige_history' => 'Hist. SIGE',
                'guardian_id_card' => 'Cédula Rep.',
                'guardian_photos' => 'Fotos Rep.',
                'residence_proof' => 'Const. Residencia',
                'employment_proof' => 'Const. Trabajo',
                'legal_guardianship_document' => 'Tutela Legal',
                'coexistence_agreements' => 'Acuerdos Conv.',
            ];
            $consignedCount = $docs->filter(fn($d) => !empty($d['delivered']))->count();
            $docRows = $docs->values()->chunk(5);
        @endphp
        <div class="card">
            <div class="card-head">6. Control de Recaudos ({{ $consignedCount }}/{{ $docs->count() }} Consignados)
            </div>
            <div class="card-body" style="padding: 3pt 5pt;">
                <table class="grid">
                    @foreach ($docRows as $row)
                        <tr>
                            @foreach ($row as $d)
                                @php
                                    $ok = !empty($d['delivered']);
                                    $label =
                                        $shortNames[$d['code'] ?? ''] ??
                                        \Illuminate\Support\Str::limit($d['name'] ?? '', 18);
                                @endphp
                                <td style="width: 20%; padding: 1.5pt 2pt; font-size: 6.9pt;">
                                    <span
                                        style="display: inline-block; width: 8pt; height: 8pt; border: 0.7pt solid {{ $ok ? '#047857' : '#94a3b8' }}; text-align: center; line-height: 7.5pt; font-size: 6.2pt; font-weight: bold; color: {{ $ok ? '#047857' : '#94a3b8' }}; vertical-align: middle; margin-right: 2pt;">{{ $ok ? 'X' : '' }}</span>
                                    <span class="{{ $ok ? 'st-ok' : 'val-normal' }}"
                                        style="font-size: 6.9pt;">{{ $label }}</span>
                                </td>
                            @endforeach
                            @for ($i = $row->count(); $i < 5; $i++)
                                <td style="width: 20%;"></td>
                            @endfor
                        </tr>
                    @endforeach
                </table>
            </div>
        </div>
    @endif

    <!-- Declaración y Firmas -->
    <div style="font-size: 6.8pt; color: #334155; text-align: justify; margin-top: 3pt; page-break-inside: avoid;">
        <strong>Declaración de Conformidad:</strong> La información suministrada en esta ficha es fidedigna; nos
        comprometemos a cumplir las normas y acuerdos de convivencia de la institución y a mantener actualizados los
        datos estudiantiles en cada año escolar.
    </div>
    <table class="sign-tbl">
        <tr>
            <td style="width: 28%;">Representante Legal</td>
            <td style="width: 28%;">Estudiante</td>
            <td style="width: 16%;">____ / ____ / ______<br>Fecha</td>
            <td style="width: 28%;">Docente / Funcionario que Inscribe</td>
        </tr>
    </table>

    <div class="footer">
        Documento generado por LEMBRA · {{ $schoolName }} · {{ now()->format('d/m/Y h:i A') }}
    </div>
</body>

</html>
