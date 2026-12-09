<?php

declare(strict_types=1);

namespace App\Services\Docs;

/**
 * Centraliza los nombres exactos del menú, etiquetas de permisos en la UI y traducciones al español.
 */
class SystemLabels
{
    public function __construct(
        private readonly SectionUiCatalog $uiCatalog,
    ) {
    }
    /**
     * Metadatos de cada sección alineados con el menú de AppLayout.vue.
     *
     * @return array{title: string, menuPath: string, purpose: string, uiFlow: string}
     */
    public function sectionMeta(string $sectionKey): array
    {
        $map = [
            'dashboard' => [
                'title' => 'Dashboard',
                'menuPath' => 'Principal > Dashboard',
                'purpose' => 'Ofrece una vista ejecutiva del estado actual del plantel: métricas de matrícula, asistencia, calificaciones y accesos rápidos según el rol del usuario.',
                'uiFlow' => 'Muestra tarjetas KPI (Estudiantes Activos, Inscritos en Año, Año Escolar y Lapsos Abiertos), barras de Progreso Global de Calificaciones por lapso, resumen de Asistencia de Hoy, Actividad Reciente del Sistema y 5 Acciones Rápidas.',
            ],
            'admin-students' => [
                'title' => 'Estudiantes — Directorio',
                'menuPath' => 'Principal > Estudiantes > Directorio',
                'purpose' => 'Permite consultar el directorio institucional de estudiantes, ver su ficha integral, descargar la ficha en PDF y actualizar sus datos.',
                'uiFlow' => 'Incluye buscador por nombre o cédula, filtros desplegables (Año de Estudio, Sección, Estatus del Alumno y orden Asc/Desc), acceso directo a Nueva Inscripción y acciones por estudiante para Ver Expediente o imprimir la Ficha de Inscripción (PDF Oficio).',
            ],
            'admin-students-create' => [
                'title' => 'Estudiantes — Nueva Inscripción',
                'menuPath' => 'Principal > Estudiantes > Nueva Inscripción',
                'purpose' => 'Gestiona el registro de nuevos estudiantes en el plantel (verificación previa de cédula, datos personales, ficha socioeconómica, salud, procedencia y representante).',
                'uiFlow' => 'Opera mediante un asistente (wizard) de 7 pasos: 1) Padres y Rep. (con buscador de cédula V-/E-/P- y acordeones de Madre/Padre), 2) Estudiante, 3) Familiar, 4) Salud, 5) Vivienda y Comunidad, 6) Liceo y Obs., y 7) Recaudos.',
            ],
            'admin-guardians' => [
                'title' => 'Estudiantes — Padres y Representantes',
                'menuPath' => 'Principal > Estudiantes > Padres y Representantes',
                'purpose' => 'Administra el directorio de padres y representantes legales, sus datos de contacto, ocupación y el vínculo con los estudiantes representados.',
                'uiFlow' => 'Presenta tarjetas KPI (Total Registrados, Rep. Legales, Madres, Padres), buscador por cédula/nombre/teléfono/correo, filtros rápidos por tipo y tarjetas con acciones para Editar Datos y Ver Perfil y Estudiantes Vinculados.',
            ],
            'admin-enrollments' => [
                'title' => 'Estudiantes — Matriculación',
                'menuPath' => 'Principal > Estudiantes > Matriculación',
                'purpose' => 'Gestiona la asignación de estudiantes a secciones en el año escolar activo, incluyendo matriculación individual, matriculación automática masiva, transferencias de sección y cambios de estado.',
                'uiFlow' => 'Usa selectores en cascada de Año (Nivel) y Sección, buscador de matriculados, ordenamiento (Apellido, Cédula, Fecha) y acciones para matricular, transferir de sección o cambiar estado.',
            ],
            'attendance' => [
                'title' => 'Asistencias — Pase de Lista y Control',
                'menuPath' => 'Principal > Asistencias > Pase de Lista / Control',
                'purpose' => 'Permite a los docentes registrar la asistencia diaria por materia y sección, y a coordinación supervisar el cumplimiento y desbloquear registros cuando sea necesario.',
                'uiFlow' => 'En Pase de Lista ofrece filtros por Año Escolar y Nivel con tarjetas por materia/sección (Pasar Lista, Ver Historial). En Control cuenta con pestañas Por Fecha (Diario) con KPIs (Cargadas, Pendientes, Ausentes, Tardanzas, Justificados) y Consolidado por Lapso.',
            ],
            'grades' => [
                'title' => 'Calificaciones — Notas',
                'menuPath' => 'Principal > Calificaciones > Notas',
                'purpose' => 'Facilita la carga y edición de calificaciones por sección, materia, grupo de creación y lapso académico, validando la escala vigente (1 a 20) y la carga docente.',
                'uiFlow' => 'Presenta selectores de Año Escolar, Lapso, Año/Grado, Sección y Estado de Carga, alerta de docentes pendientes por asignar y acceso a la grilla interactiva de calificación.',
            ],
            'revisions' => [
                'title' => 'Calificaciones — Revisiones',
                'menuPath' => 'Principal > Calificaciones > Revisiones',
                'purpose' => 'Gestiona las evaluaciones de revisión para estudiantes con materias pendientes o reprobadas al cierre del año escolar.',
                'uiFlow' => 'Filtra por Año Escolar, Año y Sección, mostrando tarjetas por asignatura con estudiantes pendientes de revisión para acceder a su grilla de notas.',
            ],
            'admin-council-adjustments' => [
                'title' => 'Calificaciones — Ajuste de Consejo',
                'menuPath' => 'Principal > Calificaciones > Ajuste de Consejo',
                'purpose' => 'Permite registrar los ajustes de notas aprobados en consejo docente, manteniendo trazabilidad de la nota original y la ajustada.',
                'uiFlow' => 'Mediante selectores en cascada (Año, Sección y Lapso) carga la grilla de ajustes y advierte con un banner cuando se edita un lapso inactivo.',
            ],
            'admin-school-years' => [
                'title' => 'Planificación — Períodos Escolares',
                'menuPath' => 'Académico > Planificación > Períodos Escolares',
                'purpose' => 'Administra los años escolares, la activación del período vigente, la apertura o cierre de lapsos académicos y el proceso de promoción de estudiantes.',
                'uiFlow' => 'Muestra tarjetas por período con acciones Hacer Activo, Editar, Cerrar y Promover, interruptores por lapso, barra de progreso de carga de notas del pensum y consulta de faltantes.',
            ],
            'admin-sections' => [
                'title' => 'Planificación — Años y Secciones',
                'menuPath' => 'Académico > Planificación > Años y Secciones',
                'purpose' => 'Organiza las secciones por año/grado escolar, su capacidad y la asignación de coordinadores de año.',
                'uiFlow' => 'Incluye selector de Período Escolar, botón Nueva Sección y acordeones por año (1° a 5°) con asignación de coordinador (+ Asignar) y tarjetas de secciones con cupo y enlace Ver Matrícula.',
            ],
            'admin-pensum' => [
                'title' => 'Planificación — Pensum y Materias',
                'menuPath' => 'Académico > Planificación > Pensum y Materias',
                'purpose' => 'Define el plan de estudio oficial (pensum) y la vinculación de materias por nivel académico.',
                'uiFlow' => 'Permite seleccionar el plan de estudio (ej. 31059 — Educación Media General), consultar/editar/crear planes y gestionar acordeones de 1° a 5° año con meta horaria y áreas de formación.',
            ],
            'admin-subjects' => [
                'title' => 'Planificación — Materias (Catálogo)',
                'menuPath' => 'Académico > Planificación > Pensum y Materias',
                'purpose' => 'Administra el catálogo maestro de asignaturas y grupos de formación que alimentan el pensum y la carga académica.',
                'uiFlow' => 'Provee operaciones de creación, edición, eliminación y creación rápida de materias y grupos de formación.',
            ],
            'admin-academic-loads' => [
                'title' => 'Planificación — Carga Académica',
                'menuPath' => 'Académico > Planificación > Carga Académica',
                'purpose' => 'Asigna qué docente imparte cada materia en cada sección durante el año escolar activo.',
                'uiFlow' => 'Cuenta con pestañas Por Docente (Rápido) —con buscador de docente, acordeones 1er a 5to Año y opción Quitar asignación— y Por Sección.',
            ],
            'admin-creation-groups' => [
                'title' => 'Planificación — Grupos de Creación',
                'menuPath' => 'Académico > Planificación > Grupos de Creación',
                'purpose' => 'Gestiona los grupos de creación, recreación y producción, su docente responsable y la inscripción de estudiantes.',
                'uiFlow' => 'Filtra por Año Escolar y organiza por acordeones (1° a 5°), mostrando tarjetas de grupos con docente asignado, botón Integrantes y creación de nuevos grupos por año.',
            ],
            'reports' => [
                'title' => 'Documentos PDF',
                'menuPath' => 'Académico > Documentos PDF',
                'purpose' => 'Genera documentos institucionales en PDF listos para imprimir: boletines de calificaciones, sábanas de notas, listas de estudiantes y constancias.',
                'uiFlow' => 'Selector de Año Escolar y acordeones de 1° a 5° con tarjetas por sección para descargar Sábanas de Notas (Lapso 1, 2, 3), Ver Boletines y Nómina.',
            ],
            'analytics' => [
                'title' => 'Estadísticas',
                'menuPath' => 'Académico > Estadísticas',
                'purpose' => 'Presenta indicadores gráficos y comparativos sobre rendimiento académico, matrícula y asistencia.',
                'uiFlow' => 'Incluye exportación a Excel e Informe PDF, filtros colapsables (Año, Lapso, Grado, Sección), resumen KPI (Aprobación, Promedio, Evaluados) y gráficos de distribución y materias con mayor índice de aplazados.',
            ],
            'import' => [
                'title' => 'Importación',
                'menuPath' => 'Sistema > Importación',
                'purpose' => 'Permite la carga masiva de estudiantes, docentes y materias mediante archivos Excel/CSV con validación previa de estructura.',
                'uiFlow' => 'Ofrece descarga de plantilla .xlsx, tabla de especificación de columnas requeridas y formulario de carga de archivo para Estudiantes y Docentes.',
            ],
            'admin-users' => [
                'title' => 'Administración — Usuarios',
                'menuPath' => 'Sistema > Administración > Usuarios',
                'purpose' => 'Gestiona las cuentas de acceso al sistema (directivos, coordinadores, docentes y personal administrativo), sus roles y el restablecimiento de contraseñas.',
                'uiFlow' => 'Buscador y filtros desplegables (Estatus del Personal y Rol), botón Nuevo Registro y tarjetas con Ver Detalles, Editar, Transferir titularidad de SuperAdmin y Generar Nueva Contraseña Temporal.',
            ],
            'admin-roles' => [
                'title' => 'Administración — Roles y Permisos',
                'menuPath' => 'Sistema > Administración > Roles y Permisos',
                'purpose' => 'Configura los perfiles de acceso y los permisos granulares que determinan qué secciones y acciones puede ejecutar cada usuario.',
                'uiFlow' => 'Muestra botón Nuevo Rol y tarjetas por rol (protegiendo SuperAdmin) con opciones Editar Rol y Eliminar.',
            ],
            'admin-audit' => [
                'title' => 'Administración — Auditoría',
                'menuPath' => 'Sistema > Administración > Auditoría',
                'purpose' => 'Muestra la bitácora de trazabilidad con las acciones críticas realizadas por los usuarios en el sistema.',
                'uiFlow' => 'Dispone de dos pestañas: Log de Acciones e Historial de Cambios (con detalles expandibles), además de buscador y filtros por módulo, acción y rango de fechas.',
            ],
            'admin-settings' => [
                'title' => 'Configuración — Plantel',
                'menuPath' => 'Sistema > Configuración > Plantel',
                'purpose' => 'Administra los datos institucionales del plantel (nombre, código DEA, dirección, directivos, logotipo y módulos habilitados).',
                'uiFlow' => 'Formulario único con carga de Logo del Plantel (PNG/JPG/SVG máx. 2 MB) y campos de Nombre, Código, Municipio, Estado, Director(a) y Control de Estudio.',
            ],
            'admin-communities' => [
                'title' => 'Configuración — Comunidades y Sectores',
                'menuPath' => 'Sistema > Configuración > Comunidades y Sectores',
                'purpose' => 'Mantiene el catálogo de comunidades y sectores geográficos asociados a la ficha de los estudiantes.',
                'uiFlow' => 'Botón Nueva Comunidad, buscador, filtros de estado (Todas, Activas, Inactivas) y listado paginado con Editar nombre y Desactivar comunidad.',
            ],
            'auth' => [
                'title' => 'Acceso y Recuperación de Contraseña',
                'menuPath' => 'Acceso al Sistema (Pantalla de Login / Recuperación)',
                'purpose' => 'Controla el inicio de sesión, cierre de sesión y el flujo seguro de recuperación o configuración inicial de contraseña.',
                'uiFlow' => 'Flujo guiado de autenticación, cierre de sesión y recuperación por pregunta de seguridad.',
            ],
            'login' => [
                'title' => 'Inicio de Sesión',
                'menuPath' => 'Acceso al Sistema (Login)',
                'purpose' => 'Valida las credenciales de acceso para ingresar al sistema.',
                'uiFlow' => 'Formulario con Correo Electrónico, Contraseña y botón Ingresar al Sistema.',
            ],
            'password' => [
                'title' => 'Configuración de Contraseña',
                'menuPath' => 'Acceso al Sistema (Configuración inicial de contraseña)',
                'purpose' => 'Exige establecer una contraseña definitiva cuando el usuario ingresa por primera vez o tras un restablecimiento.',
                'uiFlow' => 'Pantalla obligatoria de cambio de clave y pregunta de seguridad antes de habilitar el acceso al Dashboard.',
            ],
            'admin-geo' => [
                'title' => 'Catálogo Geográfico (Soporte)',
                'menuPath' => 'Servicio interno para formularios (Estados, Municipios, Parroquias)',
                'purpose' => 'Provee la consulta jerárquica de estados, municipios y parroquias para los formularios de inscripción.',
                'uiFlow' => 'Endpoints JSON consumidos en cascada por los formularios de Estudiantes y Representantes.',
            ],
            'admin-grade-levels' => [
                'title' => 'Niveles Académicos (Soporte)',
                'menuPath' => 'Servicio interno de grados/años escolares',
                'purpose' => 'Expone y valida los niveles o años académicos configurados en el sistema.',
                'uiFlow' => 'Servicio interno de soporte para actualización de niveles académicos.',
            ],
            'admin-lapses' => [
                'title' => 'Lapsos Académicos (Soporte)',
                'menuPath' => 'Servicio interno de lapsos',
                'purpose' => 'Consulta los lapsos académicos asociados al período escolar.',
                'uiFlow' => 'Endpoint JSON de consulta rápida de lapsos.',
            ],
            'admin-subject-debts' => [
                'title' => 'Materias Pendientes (Soporte)',
                'menuPath' => 'Módulo de soporte a calificaciones y matriculación',
                'purpose' => 'Registra y resuelve las materias pendientes que arrastran los estudiantes de años anteriores.',
                'uiFlow' => 'Gestionado desde el expediente del estudiante para registrar, actualizar o eliminar materias pendientes.',
            ],
        ];

        if (isset($map[$sectionKey])) {
            return $map[$sectionKey];
        }

        $title = ucwords(str_replace(['-', '_'], ' ', $sectionKey));

        return [
            'title' => $title,
            'menuPath' => $title,
            'purpose' => "Gestiona las operaciones correspondientes a {$title}.",
            'uiFlow' => "Interfaz operativa de {$title}.",
        ];
    }

    /**
     * Traduce un middleware Spatie ('permission:...' o 'role:...') a sus etiquetas de interfaz en español.
     */
    public function translatePermissionMiddleware(string $middleware): string
    {
        if (str_starts_with($middleware, 'role:')) {
            $roles = substr($middleware, 5);

            return 'Rol: ' . str_replace('|', ' o ', $roles);
        }

        if (!str_starts_with($middleware, 'permission:')) {
            return $middleware;
        }

        $rawPerms = substr($middleware, 11);
        $codes = array_filter(array_map('trim', explode('|', $rawPerms)));
        $labels = array_map(fn (string $code): string => $this->permissionLabel($code), $codes);

        return implode(' o ', $labels);
    }

    /**
     * Etiqueta exacta del permiso tal como se muestra en la pantalla de Roles y Permisos.
     */
    public function permissionLabel(string $permissionCode): string
    {
        $labels = [
            // Estudiantes — Directorio y Registro
            'students.view' => 'Ver directorio de estudiantes',
            'students.create' => 'Registrar nuevo estudiante (Inscripción)',
            'students.edit' => 'Editar datos del estudiante',
            'students.delete' => 'Retirar / Eliminar estudiante',

            // Estudiantes — Matriculación
            'enrollments.view' => 'Ver matriculación por sección',
            'enrollments.create' => 'Matricular estudiante en sección',
            'enrollments.edit' => 'Editar matrícula',
            'enrollments.delete' => 'Eliminar matrícula',
            'enrollments.update_status' => 'Cambiar estado de matrícula (retirado, etc.)',
            'enrollments.transfer' => 'Transferir de sección',

            // Asistencia
            'attendance.view' => 'Ver asistencia',
            'attendance.manage' => 'Registrar / Editar asistencia',
            'attendance.lock' => 'Bloquear asistencia',
            'attendance.coordinate' => 'Coordinar y desbloquear asistencia',

            // Calificaciones
            'grades.view' => 'Ver notas',
            'grades.edit' => 'Cargar / Editar notas',
            'revisions.view' => 'Ver revisiones',
            'revisions.edit' => 'Cargar / Editar revisiones',
            'council.view' => 'Ver ajuste de consejo',
            'council.manage' => 'Ajustar nota de consejo',
            'council.batch_update' => 'Guardado masivo de ajustes de consejo',

            // Planificación
            'school_years.view' => 'Ver períodos escolares',
            'school_years.manage' => 'Crear / Editar períodos escolares',
            'school_years.toggle' => 'Cambiar período escolar activo',
            'school_years.toggle_lapse' => 'Abrir / Cerrar lapsos académicos',
            'school_years.promote' => 'Cierre de período y promoción masiva',
            'sections.view' => 'Ver años, secciones y coordinadores',
            'sections.manage' => 'Gestionar secciones y coordinadores de año',
            'subjects.view' => 'Ver materias',
            'subjects.manage' => 'Crear / Editar materias',
            'academic_load.view' => 'Ver carga académica docente',
            'academic_load.manage' => 'Crear / Editar carga académica',
            'academic_load.assign' => 'Asignación rápida de carga docente',

            // Reportes
            'reports.generate' => 'Generar estadísticas y reportes generales',
            'reports.view' => 'Acceder al módulo de Documentos PDF',
            'reports.sabanas' => 'Imprimir sábanas de calificaciones por sección',
            'reports.students_list' => 'Imprimir listas de estudiantes por sección',
            'reports.boletines' => 'Ver y descargar boletines de calificaciones',

            // Importación Masiva
            'students.import' => 'Importar estudiantes desde Excel/CSV',
            'subjects.import' => 'Importar materias desde Excel/CSV',
            'teachers.import' => 'Importar docentes desde Excel/CSV',

            // Administración
            'users.view' => 'Ver usuarios',
            'users.manage' => 'Crear / Editar usuarios',
            'users.reset_password' => 'Restablecer contraseña de usuarios',
            'roles.view' => 'Ver roles y permisos',
            'roles.manage' => 'Crear / Editar / Eliminar roles',
            'settings.manage' => 'Configuración institucional del plantel',
            'audit.view' => 'Ver registro de auditoría y trazabilidad',
        ];

        return $labels[$permissionCode] ?? $permissionCode;
    }

    /**
     * Traduce el nombre de una acción / método de controlador a español claro.
     */
    public function actionLabel(string $method, string $routeName = ''): string
    {
        if ($routeName === 'login' && $method === 'create') {
            return 'Mostrar formulario de acceso';
        }

        if ($method === 'store' && ($routeName === '' || str_starts_with($routeName, 'login'))) {
            return 'Iniciar sesión';
        }

        if ($routeName === 'password.setup' && $method === 'store') {
            return 'Guardar contraseña inicial';
        }

        $byMethod = [
            'index' => 'Listar / Vista principal',
            'create' => 'Formulario de creación',
            'store' => 'Registrar nuevo',
            'show' => 'Ver detalle',
            'edit' => 'Formulario de edición',
            'update' => 'Actualizar registro',
            'destroy' => 'Eliminar registro',
            'batchUpdate' => 'Actualización por lote',
            'datagrid' => 'Cargar grilla de datos',
            'creationGroupDatagrid' => 'Cargar grilla de grupo de creación',
            'export' => 'Exportar datos',
            'import' => 'Importar datos',
            'assignGuardian' => 'Asignar representante al estudiante',
            'autoPreview' => 'Previsualizar matriculación automática',
            'autoCommit' => 'Confirmar matriculación automática',
            'updateStatus' => 'Cambiar estado de matrícula',
            'transfer' => 'Transferir estudiante de sección',
            'coordination' => 'Panel de control de asistencia',
            'coordinationSubjectDetail' => 'Detalle de asistencia por materia',
            'unlock' => 'Desbloquear asistencia',
            'lock' => 'Bloquear asistencia',
            'toggle' => 'Activar o cambiar período',
            'toggleActive' => 'Activar período escolar',
            'toggleLapse' => 'Abrir o cerrar lapso académico',
            'promote' => 'Ejecutar promoción de estudiantes',
            'resetPassword' => 'Restablecer contraseña',
            'assign' => 'Asignar carga docente',
            'assignBatch' => 'Asignación masiva de carga docente',
            'quick' => 'Registro rápido',
            'quickStore' => 'Registro rápido',
            'syncEnrollments' => 'Sincronizar estudiantes del grupo',
            'checkCedula' => 'Verificar cédula existente',
            'downloadFicha' => 'Descargar ficha del estudiante (PDF)',
            'downloadReportCard' => 'Descargar boletín individual (PDF)',
            'downloadBatchReportCards' => 'Descargar boletines por sección (PDF)',
            'printStudents' => 'Imprimir lista de estudiantes (PDF)',
            'printSabana' => 'Imprimir sábana de calificaciones (PDF)',
            'students' => 'Vista de importación de estudiantes',
            'importStudents' => 'Procesar importación de estudiantes',
            'subjects' => 'Vista de importación de materias',
            'importSubjects' => 'Procesar importación de materias',
            'teachers' => 'Vista de importación de docentes',
            'importTeachers' => 'Procesar importación de docentes',
            'findUser' => 'Buscar usuario para recuperación',
            'verifyAndReset' => 'Verificar respuesta y restablecer clave',
            'states' => 'Listar estados',
            'municipalities' => 'Listar municipios por estado',
            'parishes' => 'Listar parroquias por municipio',
            'parish' => 'Consultar detalle de parroquia',
            '__invoke' => 'Vista principal',
        ];

        if (isset($byMethod[$method])) {
            return $byMethod[$method];
        }

        $tail = $routeName !== '' ? (string) last(explode('.', $routeName)) : $method;

        return ucfirst(str_replace(['_', '-'], ' ', $tail));
    }

    /**
     * Devuelve un nombre legible en español para un campo de validación, manteniendo su identificador técnico.
     *
     * @param  array<string, string>  $requestAttributes
     */
    public function fieldDisplayLabel(string $field, array $requestAttributes = []): string
    {
        if (isset($requestAttributes[$field]) && $requestAttributes[$field] !== '') {
            return ucfirst($requestAttributes[$field]) . " (`{$field}`)";
        }

        $langKey = 'validation.attributes.' . $field;
        $translated = __($langKey);
        if (is_string($translated) && $translated !== $langKey) {
            return ucfirst($translated) . " (`{$field}`)";
        }

        $dictionary = [
            'student_id' => 'Estudiante',
            'section_id' => 'Sección',
            'grade_level_id' => 'Año / Nivel académico',
            'school_year_id' => 'Período escolar',
            'subject_id' => 'Materia',
            'lapse_id' => 'Lapso académico',
            'guardian_id' => 'Representante',
            'teacher_id' => 'Docente',
            'enrollment_id' => 'Matrícula / Inscripción',
            'creation_group_id' => 'Grupo de creación',
            'community_id' => 'Comunidad / Sector',
            'user_id' => 'Usuario',
            'role_id' => 'Rol',
            'score' => 'Calificación / Nota',
            'adjusted_score' => 'Nota ajustada',
            'original_score' => 'Nota original',
            'status' => 'Estado',
            'date' => 'Fecha',
            'start_date' => 'Fecha de inicio',
            'end_date' => 'Fecha de cierre',
            'name' => 'Nombre',
            'first_name' => 'Nombres',
            'last_name' => 'Apellidos',
            'cedula' => 'Cédula',
            'nationality' => 'Nacionalidad',
            'gender' => 'Sexo / Género',
            'birth_date' => 'Fecha de nacimiento',
            'birth_place' => 'Lugar de nacimiento',
            'email' => 'Correo electrónico',
            'password' => 'Contraseña',
            'phone' => 'Teléfono',
            'phone_home' => 'Teléfono de habitación',
            'phone_mobile' => 'Teléfono celular',
            'address' => 'Dirección',
            'relationship' => 'Parentesco',
            'occupation' => 'Ocupación',
            'keep_previous_section' => 'Mantener sección anterior',
            'assignments' => 'Lista de asignaciones',
            'assignments.*.student_id' => 'Estudiante de la asignación',
            'assignments.*.section_id' => 'Sección de la asignación',
            'changes' => 'Lista de cambios',
            'changes.*.enrollment_id' => 'Matrícula del registro',
            'changes.*.subject_id' => 'Materia del registro',
            'changes.*.lapse_id' => 'Lapso del registro',
            'changes.*.score' => 'Nota del registro',
            'file' => 'Archivo',
            'observations' => 'Observaciones',
            'reason' => 'Motivo',
            'code' => 'Código',
            'description' => 'Descripción',
            'capacity' => 'Capacidad máxima',
            'permissions' => 'Permisos',
            'roles' => 'Roles',
        ];

        if (isset($dictionary[$field])) {
            return $dictionary[$field] . " (`{$field}`)";
        }

        // Fallback legible para campos anidados o en snake_case
        $clean = str_replace(['.*.', '.*', '.', '_'], [' (lista) ', '', ' — ', ' '], $field);

        return ucfirst(trim($clean)) . " (`{$field}`)";
    }

    /**
     * Detalle funcional de la interfaz de usuario y grafo interactivo por sección (verificado en navegador).
     *
     * @return array{
     *     uiActions: array<int, array{title: string, when: string, steps: array<int, string>, result: string}>,
     *     interactiveGraph: array{nodes: array<int, array<string, mixed>>}|null
     * }
     */
    public function uiSectionDetails(string $sectionKey): array
    {
        return $this->uiCatalog->get($sectionKey);
    }
}
