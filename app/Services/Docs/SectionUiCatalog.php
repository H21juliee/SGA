<?php

declare(strict_types=1);

namespace App\Services\Docs;

/**
 * Catálogo de flujos funcionales en interfaz y grafos interactivos por sección,
 * verificado mediante navegación real en el sistema.
 */
class SectionUiCatalog
{
    /**
     * @return array{
     *     uiActions: array<int, array{title: string, when: string, steps: array<int, string>, result: string}>,
     *     interactiveGraph: array{nodes: array<int, array<string, mixed>>}|null
     * }
     */
    public function get(string $sectionKey): array
    {
        $all = array_merge(
            $this->principalSections(),
            $this->academicSections(),
            $this->systemSections(),
            $this->supportSections(),
        );

        return $all[$sectionKey] ?? [
            'uiActions' => [],
            'interactiveGraph' => null,
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function principalSections(): array
    {
        return [
            'dashboard' => [
                'uiActions' => [
                    $this->action('1. Consultar indicadores principales (KPIs)', 'Al iniciar sesión o abrir Principal > Dashboard.', [
                        'El sistema muestra 4 tarjetas resumen: Estudiantes Activos, Inscritos en el Año, Año Escolar vigente y Lapsos Abiertos.',
                    ], 'Permite conocer de un vistazo el estado general de la matrícula y del período activo.'),
                    $this->action('2. Monitorear progreso de notas y asistencia', 'En el bloque central del Dashboard.', [
                        'Revisar las barras de Progreso Global de Calificaciones por cada lapso y el resumen de Asistencia de Hoy.',
                        'Usar los enlaces directos ("Ver Calificaciones →", "Ir a Asistencia") para ir al módulo correspondiente.',
                    ], 'Facilita detectar retrasos en carga de notas o pase de lista.'),
                    $this->action('3. Revisar actividad reciente y usar accesos rápidos', 'En la parte inferior del Dashboard.', [
                        'Consultar las últimas acciones registradas en auditoría ("Ver Auditoría →").',
                        'Usar los 5 botones de Acciones Rápidas según los permisos del usuario.',
                    ], 'Acelera la navegación hacia las tareas más frecuentes.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Dashboard',
                    'Vista ejecutiva inicial del plantel según rol y permisos.',
                    'GET /dashboard · DashboardController@__invoke',
                    [
                        ['branch' => 1, 'edge' => 'Indicadores', 'title' => '1. Tarjetas KPI', 'short' => 'Matrícula, año activo y lapsos abiertos.', 'detail' => 'Resume en tiempo real cuántos estudiantes activos e inscritos existen y cuántos lapsos están habilitados.', 'steps' => ['Abrir Dashboard tras iniciar sesión.'], 'ref' => 'DashboardController@__invoke'],
                        ['branch' => 2, 'edge' => 'Académico', 'title' => '2. Progreso Notas y Asistencia', 'short' => 'Barras por lapso y resumen diario.', 'detail' => 'Muestra el porcentaje de calificaciones cargadas por lapso y la asistencia del día con enlaces directos.', 'steps' => ['Revisar barras de 1er/2do/3er lapso.', 'Pulsar enlaces directos para operar.'], 'ref' => 'Dashboard.vue'],
                        ['branch' => 3, 'edge' => 'Trazabilidad', 'title' => '3. Actividad Reciente', 'short' => 'Últimas acciones de auditoría.', 'detail' => 'Lista los movimientos más recientes del sistema y enlaza al módulo de Auditoría.', 'steps' => ['Consultar últimas acciones.', 'Pulsar "Ver Auditoría →".'], 'ref' => 'Dashboard.vue · AuditController'],
                        ['branch' => 4, 'edge' => 'Atajos', 'title' => '4. Acciones Rápidas', 'short' => '5 accesos directos según permiso.', 'detail' => 'Botones contextuales para ir directo a inscripción, matriculación, notas o reportes.', 'steps' => ['Seleccionar cualquier acceso rápido visible.'], 'ref' => 'Dashboard.vue'],
                    ]
                ),
            ],

            'admin-students' => [
                'uiActions' => [
                    $this->action('1. Buscar y filtrar estudiantes en el directorio', 'Al ingresar a Principal > Estudiantes > Directorio (/admin/students).', [
                        'Escribir nombre, apellido o cédula en el buscador superior ("Buscar por nombre o cédula...").',
                        'Desplegar "Filtros" para acotar por Año de Estudio (1er a 5to Año), Sección, Estatus del Alumno o cambiar el orden (Asc/Desc).',
                        'Pulsar "Restablecer" si se desea limpiar los filtros aplicados.',
                    ], 'El listado se actualiza mostrando solo los estudiantes coincidentes y el contador total.'),
                    $this->action('2. Consultar el expediente integral del estudiante', 'Al hacer clic en "Ver Expediente" en cualquier estudiante del listado.', [
                        'Se abre la ficha completa (/admin/students/{id}).',
                        'Expandir los acordeones de datos personales, ficha socioeconómica y de salud, representante legal, materias pendientes e historial por año escolar.',
                    ], 'Permite revisar toda la trayectoria del alumno en una sola vista.'),
                    $this->action('3. Imprimir o descargar la Ficha de Inscripción (PDF Oficio)', 'Al pulsar "Imprimir / Ver Ficha de Inscripción (PDF Oficio)".', [
                        'Hacer clic en el botón de PDF desde el directorio o el expediente.',
                    ], 'Genera y abre/descarga el documento oficial en PDF tamaño Oficio listo para imprimir.'),
                    $this->action('4. Editar los datos del estudiante y su representante', 'Al pulsar "Editar" (requiere permiso "Editar datos del estudiante").', [
                        'Modificar datos personales, cédula (V-/E-/P-), fecha de nacimiento, teléfonos o dirección en el modal.',
                        'Si se cambia el representante, buscar otro por cédula o registrar uno nuevo y guardar.',
                    ], 'Los datos se actualizan tras validar las reglas del formulario y quedan en auditoría.'),
                    $this->action('5. Gestionar Materias Pendientes desde el expediente', 'Dentro del expediente, en el acordeón "Materias Pendientes".', [
                        'Agregar, editar calificación, cambiar estado o eliminar una materia pendiente del estudiante.',
                    ], 'Mantiene al día el historial de materias pendientes para evaluación y promoción.'),
                ],
                'interactiveGraph' => [
                    'nodes' => [
                        $this->node('n0', null, 0, 760, 420, '', 'Estudiantes — Directorio', 'Centro de consulta, expediente, edición y ficha PDF.', 'Pantalla principal para gestionar a los estudiantes ya registrados en el plantel.', [
                            'Acceder desde el menú: Principal > Estudiantes > Directorio.',
                            'Requiere permiso "Ver directorio de estudiantes".',
                        ], 'GET /admin/students · StudentController@index · Permiso: students.view'),
                        $this->node('n1', 'n0', 1, 360, 230, 'Consulta', '1. Buscador y Filtros', 'Filtra por nombre, cédula, año, sección y estatus.', 'Permite localizar rápidamente a cualquier estudiante sin recorrer páginas largas.', [
                            'Escribir nombre, apellido o cédula en la barra de búsqueda.',
                            'Abrir "Filtros" para elegir Año, Sección, Estatus u orden Asc/Desc.',
                        ], 'GET /admin/students?search=... · Index.vue'),
                        $this->node('n2', 'n1', 1, 180, 470, 'Acceso rápido', 'Ir a Nueva Inscripción', 'Botón "Nuevo" enlaza al asistente de registro.', 'Si el estudiante no existe aún, el botón "Nuevo" lleva al módulo de Nueva Inscripción.', [
                            'Hacer clic en el botón "Nuevo".',
                            'Requiere permiso "Registrar nuevo estudiante (Inscripción)".',
                        ], 'GET /admin/students/create · StudentController@create'),
                        $this->node('n3', 'n0', 2, 1160, 230, 'Expediente', '2. Ver Expediente Integral', 'Ficha completa organizada en acordeones.', 'Muestra datos personales, socioeconómicos, salud, representante, historial académico y materias pendientes.', [
                            'Pulsar "Ver Expediente" en el estudiante.',
                            'Expandir los acordeones según la información a revisar.',
                        ], 'GET /admin/students/{student} · StudentController@show · Show.vue'),
                        $this->node('n4', 'n3', 2, 1360, 450, 'Documento', '3. Descargar Ficha PDF Oficio', 'Genera el comprobante oficial imprimible.', 'Compila los datos del estudiante y su ficha socioeconómica en un PDF tamaño Oficio.', [
                            'Hacer clic en "Imprimir / Ver Ficha de Inscripción (PDF Oficio)".',
                        ], 'GET /admin/students/{student}/ficha-pdf · StudentController@downloadFicha'),
                        $this->node('n5', 'n0', 3, 480, 680, 'Edición', '4. Editar Datos del Estudiante', 'Actualiza datos personales, contacto y representante.', 'Abre un modal con validaciones de formato y permite reasignar representante.', [
                            'Pulsar "Editar" (requiere permiso "Editar datos del estudiante").',
                            'Modificar campos y guardar.',
                        ], 'PUT/PATCH /admin/students/{student} · UpdateStudentRequest.php'),
                        $this->node('n6', 'n3', 4, 1160, 680, 'Soporte', '5. Materias Pendientes', 'Registra y resuelve materias de años previos.', 'Permite agregar, calificar o eliminar materias pendientes desde el expediente.', [
                            'Abrir acordeón "Materias Pendientes" en el expediente.',
                        ], 'POST/PATCH/DELETE /admin/subject-debts · SubjectDebtController'),
                    ],
                ],
            ],

            'admin-guardians' => [
                'uiActions' => [
                    $this->action('1. Consultar KPIs y filtrar representantes', 'Al entrar a Principal > Estudiantes > Padres y Representantes.', [
                        'Visualizar las tarjetas resumen: Total Registrados, Rep. Legales, Madres y Padres.',
                        'Usar el buscador por cédula, nombre, apellido, teléfono o correo, o los botones rápidos (Todos, Rep. Legales, Madres, Padres).',
                    ], 'Muestra las tarjetas de representantes que coinciden con el filtro.'),
                    $this->action('2. Ver perfil y estudiantes vinculados', 'Al hacer clic en "Ver Perfil y Estudiantes Vinculados".', [
                        'Abrir la vista detalle (/admin/guardians/{id}) para consultar sus datos completos y los alumnos a su cargo.',
                    ], 'Permite auditar parentescos y datos de contacto del representante.'),
                    $this->action('3. Registrar o editar datos del representante', 'Al pulsar "Editar Datos" o crear un representante.', [
                        'Actualizar cédula, nombres, teléfonos, correo, ocupación o dirección y guardar.',
                    ], 'Actualiza la información compartida con todos sus estudiantes representados.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Padres y Representantes',
                    'Directorio de padres, madres y representantes legales.',
                    'GET /admin/guardians · GuardianController@index',
                    [
                        ['branch' => 1, 'edge' => 'Búsqueda', 'title' => '1. KPIs y Filtros Rápidos', 'short' => 'Todos, Rep. Legales, Madres y Padres.', 'detail' => 'Muestra contadores globales y permite buscar por cédula, nombre, teléfono o correo.', 'steps' => ['Escribir en el buscador o pulsar un filtro de rol familiar.'], 'ref' => 'GET /admin/guardians · GuardianController@index'],
                        ['branch' => 2, 'edge' => 'Detalle', 'title' => '2. Perfil y Estudiantes', 'short' => 'Consulta ficha y alumnos vinculados.', 'detail' => 'Muestra los datos completos del representante y los estudiantes asociados.', 'steps' => ['Pulsar "Ver Perfil y Estudiantes Vinculados".'], 'ref' => 'GET /admin/guardians/{guardian} · GuardianController@show'],
                        ['branch' => 3, 'edge' => 'Gestión', 'title' => '3. Crear / Editar Datos', 'short' => 'Valida 43 reglas en SaveGuardianRequest.', 'detail' => 'Permite registrar o actualizar datos de contacto y ocupación validando formato de cédula y correo.', 'steps' => ['Pulsar "Editar Datos" y guardar cambios.'], 'ref' => 'POST/PUT /admin/guardians · SaveGuardianRequest.php'],
                    ]
                ),
            ],

            'admin-students-create' => [
                'uiActions' => [
                    $this->action('1. Verificar cédula previa antes de registrar', 'En el Paso 1 del asistente de Nueva Inscripción (/admin/students/create).', [
                        'Seleccionar prefijo (V-, E-, P-), ingresar el número de cédula y pulsar "Buscar".',
                        'Si el representante o estudiante ya existe en el sistema, reutilizar o verificar sus datos.',
                    ], 'Evita registros duplicados desde el inicio del proceso.'),
                    $this->action('2. Completar el asistente guiado de 7 pasos', 'Navegando por las pestañas del wizard.', [
                        'Paso 1: Padres y Representante (acordeones de Madre, Padre y selección Sí/No de representante legal).',
                        'Paso 2: Datos del Estudiante; Paso 3: Datos Familiares; Paso 4: Salud; Paso 5: Vivienda y Comunidad; Paso 6: Liceo de procedencia y Observaciones; Paso 7: Recaudos.',
                    ], 'Organiza los 78 campos requeridos de forma progresiva y entendible.'),
                    $this->action('3. Guardar la inscripción del estudiante', 'Al finalizar el Paso 7 y enviar el formulario.', [
                        'El sistema ejecuta normalizaciones (mayúsculas, limpieza de espacios y teléfonos) y valida las reglas.',
                    ], 'Crea el estudiante, su ficha integral y lo deja disponible en Directorio y Matriculación.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Nueva Inscripción',
                    'Asistente de 7 pasos para registrar un nuevo estudiante.',
                    'GET /admin/students/create · StudentController@create',
                    [
                        ['branch' => 1, 'edge' => 'Pre-chequeo', 'title' => '1. Buscar Cédula Previa', 'short' => 'Evita duplicados con prefijos V-/E-/P-.', 'detail' => 'Consulta al servidor si la cédula ya existe antes de llenar el resto del formulario.', 'steps' => ['Ingresar cédula en Paso 1 y pulsar "Buscar".'], 'ref' => 'GET /admin/students/check-cedula · StudentController@checkCedula'],
                        ['branch' => 2, 'edge' => 'Wizard', 'title' => '2. Pasos 1 al 4 (Familia y Salud)', 'short' => 'Padres, Rep. Legal, Alumno y Salud.', 'detail' => 'Captura datos de madre/padre/representante legal, datos personales del alumno y condiciones médicas.', 'steps' => ['Completar acordeones de Paso 1 y avanzar por Pasos 2, 3 y 4.'], 'ref' => 'Create.vue (Pasos 1-4)'],
                        ['branch' => 2, 'edge' => 'Wizard', 'title' => '3. Pasos 5 al 7 (Entorno y Recaudos)', 'short' => 'Vivienda, Liceo origen y Recaudos.', 'detail' => 'Registra comunidad, sector, plantel de procedencia, observaciones y documentos consignados.', 'steps' => ['Completar Pasos 5, 6 y marcar recaudos en Paso 7.'], 'ref' => 'Create.vue (Pasos 5-7)'],
                        ['branch' => 3, 'edge' => 'Registro', 'title' => '4. Validar y Guardar Alumno', 'short' => 'Normaliza textos y valida 78 reglas.', 'detail' => 'StoreStudentRequest normaliza nombres/direcciones y verifica unicidad y existencia en catálogos.', 'steps' => ['Pulsar botón final de inscripción.'], 'ref' => 'POST /admin/students · StoreStudentRequest.php'],
                    ]
                ),
            ],

            'admin-enrollments' => [
                'uiActions' => [
                    $this->action('1. Seleccionar Año (Nivel) y Sección', 'Al abrir Principal > Estudiantes > Matriculación (/admin/enrollments).', [
                        'Elegir primero el Año (1er a 5to Año) y luego la Sección (A, B, C...) en los selectores en cascada.',
                        'Usar el buscador ("Buscar matriculado...") y el selector de orden (Apellido, Cédula, Fecha).',
                    ], 'Muestra los estudiantes matriculados en esa sección y los estudiantes disponibles para matricular.'),
                    $this->action('2. Matricular estudiante individual o automáticamente', 'Desde el panel de estudiantes disponibles o acción masiva.', [
                        'Para individual: seleccionar al estudiante y asignarlo a la sección elegida.',
                        'Para automática: ejecutar previsualización por nivel (manteniendo o no la sección anterior) y confirmar las asignaciones.',
                    ], 'Crea la matrícula oficial del estudiante en el año escolar activo.'),
                    $this->action('3. Transferir de sección, cambiar estado o asignar representante', 'Sobre un estudiante ya matriculado.', [
                        'Transferir a otra sección disponible del nivel.',
                        'Cambiar el estado de la matrícula (ej. Activo, Retirado) o vincular representante si falta.',
                    ], 'Actualiza la ubicación o estatus académico del alumno sin perder su historial.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Matriculación',
                    'Asignación de estudiantes a secciones del año escolar activo.',
                    'GET /admin/enrollments · EnrollmentController@index',
                    [
                        ['branch' => 1, 'edge' => 'Filtro', 'title' => '1. Año y Sección en Cascada', 'short' => 'Lista matriculados y disponibles.', 'detail' => 'Al elegir nivel y sección carga los alumnos ya inscritos y los elegibles para ese año.', 'steps' => ['Seleccionar Año (Nivel) y luego Sección.', 'Usar buscador y ordenamiento.'], 'ref' => 'GET /admin/enrollments · Index.vue'],
                        ['branch' => 2, 'edge' => 'Individual', 'title' => '2. Matrícula Individual', 'short' => 'Inscribe un alumno en la sección.', 'detail' => 'Valida existencia de estudiante y sección antes de crear la matrícula.', 'steps' => ['Seleccionar alumno disponible y matricular.'], 'ref' => 'POST /admin/enrollments · EnrollmentController@store'],
                        ['branch' => 2, 'edge' => 'Masiva', 'title' => '3. Matriculación Automática', 'short' => 'Previsualiza y confirma por lote.', 'detail' => 'Calcula asignaciones automáticas para el nivel y permite confirmarlas en bloque.', 'steps' => ['Previsualizar asignaciones.', 'Confirmar matriculación masiva.'], 'ref' => 'POST /admin/enrollments/auto-preview & auto-commit'],
                        ['branch' => 3, 'edge' => 'Cambios', 'title' => '4. Transferir o Cambiar Estado', 'short' => 'Mueve de sección o actualiza estatus.', 'detail' => 'Permite transferir al estudiante de sección, cambiar estado (Enum) o asignar representante.', 'steps' => ['Elegir Transferir, Estado o Representante en la fila.'], 'ref' => 'PATCH /admin/enrollments/{id}/transfer & status'],
                    ]
                ),
            ],

            'attendance' => [
                'uiActions' => [
                    $this->action('1. Pase de Lista docente por materia y sección', 'Al abrir Principal > Asistencias > Pase de Lista (/attendance).', [
                        'Filtrar por Año Escolar y Nivel académico.',
                        'En la tarjeta de la materia y sección asignada, pulsar "Pasar Lista" o "Ver Historial".',
                        'Marcar presentes, ausentes, tardanzas o justificados y guardar.',
                    ], 'Registra la asistencia diaria del grupo sujeto a las reglas de bloqueo y carga docente.'),
                    $this->action('2. Control y supervisión por coordinación', 'Al abrir Principal > Asistencias > Control (/attendance/coordination).', [
                        'En la pestaña "Por Fecha (Diario)": filtrar por Fecha, Año/Nivel y Sección; revisar KPIs (Cargadas, Pendientes, Ausentes, Tardanzas, Justificados) y filtrar por Todas / Cargadas / Pendientes.',
                        'En "Consolidado por Lapso": consultar acumulados y usar el botón "Filtros".',
                        'Desbloquear registros cerrados cuando se requiera corrección.',
                    ], 'Permite a coordinación verificar el cumplimiento diario de los docentes.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Asistencias',
                    'Pase de lista diario por materia y control de coordinación.',
                    'GET /attendance · AttendanceController',
                    [
                        ['branch' => 1, 'edge' => 'Docente', 'title' => '1. Seleccionar Materia y Sección', 'short' => 'Filtra por Año Escolar y Nivel.', 'detail' => 'Muestra las tarjetas de asignaturas habilitadas según la carga académica del usuario.', 'steps' => ['Elegir Año Escolar y Nivel.', 'Pulsar "Pasar Lista" o "Ver Historial".'], 'ref' => 'GET /attendance · AttendancePolicy'],
                        ['branch' => 2, 'edge' => 'Registro', 'title' => '2. Registrar Pase de Lista', 'short' => 'Guarda asistencia diaria y observaciones.', 'detail' => 'Valida los datos de asistencia en StoreAttendanceRequest y verifica si el registro no está bloqueado.', 'steps' => ['Marcar estado de cada alumno y guardar.'], 'ref' => 'POST /attendance · StoreAttendanceRequest.php'],
                        ['branch' => 3, 'edge' => 'Control', 'title' => '3. Panel de Coordinación', 'short' => 'Pestañas Diario y Consolidado por Lapso.', 'detail' => 'Muestra KPIs de cumplimiento (Cargadas/Pendientes) y detalle por materia.', 'steps' => ['Elegir fecha y sección en /attendance/coordination.'], 'ref' => 'GET /attendance/coordination · AttendanceController@coordination'],
                        ['branch' => 4, 'edge' => 'Desbloqueo', 'title' => '4. Bloquear / Desbloquear', 'short' => 'Habilita edición extraordinaria.', 'detail' => 'Permite a coordinación desbloquear una fecha cerrada para que el docente corrija.', 'steps' => ['Usar acción de desbloqueo en el panel de control.'], 'ref' => 'DELETE /attendance/lock · Permiso: attendance.coordinate'],
                    ]
                ),
            ],

            'grades' => [
                'uiActions' => [
                    $this->action('1. Filtrar contexto de evaluación', 'Al entrar a Principal > Calificaciones > Notas (/grades).', [
                        'Seleccionar Año Escolar, Lapso, Año/Grado, Sección y Estado de Carga.',
                        'Revisar el aviso informativo si existen docentes pendientes por asignar.',
                    ], 'Muestra las materias o grupos de creación disponibles para cargar o auditar notas.'),
                    $this->action('2. Cargar o editar notas en la grilla', 'Al abrir una materia o grupo de creación en el lapso activo.', [
                        'Ingresar o modificar la calificación numérica de cada estudiante (escala 1 a 20).',
                        'Guardar de forma individual o mediante guardado por lote.',
                    ], 'El sistema valida rango (1–20), permisos de carga docente (GradePolicy) y guarda en base de datos.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Calificaciones — Notas',
                    'Carga y edición de notas por materia, grupo y lapso.',
                    'GET /grades · GradeController@index · GradePolicy',
                    [
                        ['branch' => 1, 'edge' => 'Filtros', 'title' => '1. Seleccionar Lapso y Sección', 'short' => 'Filtra por Año, Lapso, Grado y Sección.', 'detail' => 'Lista las asignaturas del pensum o grupos de creación según permisos del usuario.', 'steps' => ['Elegir Año Escolar, Lapso, Grado y Sección.'], 'ref' => 'GET /grades · GradeController@index'],
                        ['branch' => 2, 'edge' => 'Grilla', 'title' => '2. Abrir Grilla de Calificación', 'short' => 'Carga alumnos de materia o grupo.', 'detail' => 'Verifica si el docente tiene asignada la materia/grupo antes de mostrar la grilla.', 'steps' => ['Abrir la grilla de la materia o grupo de creación.'], 'ref' => 'GET /grades/{section}/{subject}/{lapse}'],
                        ['branch' => 3, 'edge' => 'Guardado', 'title' => '3. Guardar Nota (1 a 20)', 'short' => 'Individual o por lote validando rango.', 'detail' => 'StoreGradeRequest y StoreGradeAction validan escala 1-20 y autorización por GradePolicy.', 'steps' => ['Ingresar notas y guardar cambios.'], 'ref' => 'PATCH /grades & POST /grades/batch · StoreGradeAction'],
                    ]
                ),
            ],

            'revisions' => [
                'uiActions' => [
                    $this->action('1. Filtrar materias con estudiantes a revisión', 'Al abrir Principal > Calificaciones > Revisiones (/revisions).', [
                        'Seleccionar Año Escolar, Año y Sección.',
                    ], 'Muestra únicamente las asignaturas que tienen estudiantes en proceso de revisión.'),
                    $this->action('2. Cargar calificaciones de revisión', 'Al abrir la grilla de una materia.', [
                        'Registrar la nota obtenida en revisión (individual o por lote) y guardar.',
                    ], 'Actualiza el resultado definitivo del estudiante en la asignatura.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Calificaciones — Revisiones',
                    'Evaluaciones de revisión al cierre del año escolar.',
                    'GET /revisions · RevisionController',
                    [
                        ['branch' => 1, 'edge' => 'Consulta', 'title' => '1. Filtrar por Año y Sección', 'short' => 'Muestra materias con alumnos a revisión.', 'detail' => 'Identifica automáticamente las asignaturas con estudiantes pendientes de revisión.', 'steps' => ['Seleccionar Año Escolar, Año y Sección.'], 'ref' => 'GET /revisions · RevisionController@index'],
                        ['branch' => 2, 'edge' => 'Grilla', 'title' => '2. Cargar Grilla de Revisión', 'short' => 'Lista estudiantes convocados.', 'detail' => 'Muestra la nómina específica de revisión para esa materia y sección.', 'steps' => ['Seleccionar la tarjeta de la materia.'], 'ref' => 'GET /revisions/{section}/{subject}'],
                        ['branch' => 3, 'edge' => 'Guardado', 'title' => '3. Guardar Notas de Revisión', 'short' => 'Actualización individual o en lote.', 'detail' => 'Valida las notas ingresadas y actualiza el registro académico.', 'steps' => ['Ingresar calificación y guardar.'], 'ref' => 'PATCH /revisions & POST /revisions/batch'],
                    ]
                ),
            ],

            'admin-council-adjustments' => [
                'uiActions' => [
                    $this->action('1. Seleccionar Año, Sección y Lapso', 'Al entrar a Principal > Calificaciones > Ajuste de Consejo.', [
                        'Elegir Año, luego Sección y finalmente Lapso en los selectores en cascada.',
                        'Observar el banner de advertencia si el lapso seleccionado está inactivo.',
                    ], 'Carga la matriz de notas para aplicar ajustes aprobados en consejo docente.'),
                    $this->action('2. Aplicar ajustes individuales o masivos', 'Sobre la grilla de estudiantes y materias.', [
                        'Ingresar la nota ajustada y guardar de forma individual o masiva.',
                    ], 'Registra el ajuste conservando la trazabilidad de la nota original.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Ajuste de Consejo',
                    'Modificación extraordinaria de notas aprobadas en consejo.',
                    'GET /admin/council-adjustments · CouncilAdjustmentController',
                    [
                        ['branch' => 1, 'edge' => 'Selección', 'title' => '1. Elegir Año, Sección y Lapso', 'short' => 'Selectores en cascada con aviso de lapso.', 'detail' => 'Carga la tabla de estudiantes y materias; advierte si el lapso está cerrado.', 'steps' => ['Seleccionar Año, Sección y Lapso.'], 'ref' => 'GET /admin/council-adjustments'],
                        ['branch' => 3, 'edge' => 'Ajuste', 'title' => '2. Guardar Ajuste Individual / Lote', 'short' => 'Registra nota ajustada y motivo.', 'detail' => 'Valida los valores ingresados y guarda trazabilidad entre nota original y ajustada.', 'steps' => ['Editar nota y pulsar guardar.'], 'ref' => 'PATCH & POST /admin/council-adjustments'],
                    ]
                ),
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function academicSections(): array
    {
        return [
            'admin-school-years' => [
                'uiActions' => [
                    $this->action('1. Crear o editar períodos escolares', 'En Académico > Planificación > Períodos Escolares.', [
                        'Pulsar "Nuevo Período Escolar" o "Editar" en una tarjeta existente para definir nombre y fechas.',
                    ], 'Registra o actualiza el año escolar en el sistema.'),
                    $this->action('2. Activar período y abrir/cerrar lapsos', 'Sobre las tarjetas de cada año escolar.', [
                        'Pulsar "Hacer Activo" para establecer el año vigente en todo el sistema.',
                        'Alternar el estado de cada lapso (Abierto / Cerrado) y consultar "Ver faltantes" en la barra de progreso de notas.',
                    ], 'Controla en qué período y lapsos pueden cargar notas los docentes.'),
                    $this->action('3. Cerrar período y promover estudiantes', 'Al finalizar el año escolar.', [
                        'Pulsar "Cerrar y Promover" para ejecutar el cierre y promoción masiva.',
                    ], 'Procesa el avance de grado de los estudiantes según su rendimiento.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Períodos Escolares',
                    'Gestión de años escolares, lapsos y promoción.',
                    'GET /admin/school-years · SchoolYearController',
                    [
                        ['branch' => 1, 'edge' => 'Catálogo', 'title' => '1. Crear / Editar Período', 'short' => 'Define nombre y fechas del año escolar.', 'detail' => 'Permite registrar nuevos años escolares o ajustar sus fechas.', 'steps' => ['Pulsar "Nuevo Período Escolar" o "Editar".'], 'ref' => 'POST/PUT /admin/school-years'],
                        ['branch' => 2, 'edge' => 'Control', 'title' => '2. Activar Año y Lapsos', 'short' => 'Habilita o cierra la carga académica.', 'detail' => 'Alterna el período activo, abre/cierra lapsos y muestra el progreso de notas faltantes.', 'steps' => ['Pulsar "Hacer Activo" o cambiar estado de lapso.'], 'ref' => 'POST /admin/school-years/{id}/toggle & toggle-lapse'],
                        ['branch' => 4, 'edge' => 'Cierre', 'title' => '3. Cerrar y Promover', 'short' => 'Ejecuta promoción masiva al siguiente año.', 'detail' => 'Cierra el período vigente y calcula la promoción de los estudiantes.', 'steps' => ['Pulsar "Cerrar y Promover" y confirmar.'], 'ref' => 'POST /admin/school-years/{id}/promote'],
                    ]
                ),
            ],

            'admin-sections' => [
                'uiActions' => [
                    $this->action('1. Consultar secciones y cupos por año', 'En Académico > Planificación > Años y Secciones.', [
                        'Elegir el Período Escolar y expandir los acordeones de 1° a 5° Año.',
                        'Revisar ocupación (ej. "Matriculados 2 / 40") y usar "Ver Matrícula" para ir al listado de la sección.',
                    ], 'Muestra la distribución completa de secciones y su disponibilidad.'),
                    $this->action('2. Crear sección o asignar coordinador de año', 'Desde los botones de cada nivel académico.', [
                        'Pulsar "Nueva Sección" para añadir una sección con su capacidad.',
                        'Pulsar "+ Asignar" en la cabecera del año para designar al coordinador responsable.',
                    ], 'Configura la estructura operativa de grados, secciones y coordinadores.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Años y Secciones',
                    'Estructura de secciones, cupos y coordinadores.',
                    'GET /admin/sections · SectionController',
                    [
                        ['branch' => 1, 'edge' => 'Consulta', 'title' => '1. Acordeones 1° a 5° Año', 'short' => 'Muestra tarjetas con ocupación de cupos.', 'detail' => 'Lista las secciones del período seleccionado con enlace directo a Ver Matrícula.', 'steps' => ['Seleccionar período y expandir un año.'], 'ref' => 'GET /admin/sections'],
                        ['branch' => 2, 'edge' => 'Gestión', 'title' => '2. Crear / Editar Sección', 'short' => 'Define letra/nombre y capacidad máxima.', 'detail' => 'Agrega o actualiza secciones dentro de cada grado.', 'steps' => ['Pulsar "Nueva Sección" y completar formulario.'], 'ref' => 'POST/PUT/DELETE /admin/sections'],
                        ['branch' => 3, 'edge' => 'Coordinación', 'title' => '3. Asignar Coordinador de Año', 'short' => 'Vincula docente/coordinador al nivel.', 'detail' => 'Asigna un responsable de coordinación para supervisar todas las secciones del grado.', 'steps' => ['Pulsar "+ Asignar" en el acordeón del grado.'], 'ref' => 'POST /admin/sections/coordinator'],
                    ]
                ),
            ],

            'admin-pensum' => [
                'uiActions' => [
                    $this->action('1. Consultar plan de estudio y carga horaria', 'En Académico > Planificación > Pensum y Materias.', [
                        'Elegir el plan en el selector (ej. "31059 — Educación Media General") o pulsar "Consultar Plan".',
                        'Expandir los acordeones de 1° a 5° Año para ver las áreas de formación, horas y tipo de evaluación.',
                    ], 'Muestra las materias y horas semanales oficiales por año.'),
                    $this->action('2. Crear o editar planes de estudio', 'Con los botones "Nuevo Plan" y "Editar Plan".', [
                        'Configurar las asignaturas asignadas a cada grado y validar las metas horarias.',
                    ], 'Actualiza el pensum que rige las calificaciones y boletines.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Pensum y Materias',
                    'Planes de estudio oficiales y áreas de formación.',
                    'GET /admin/pensum · PensumController',
                    [
                        ['branch' => 1, 'edge' => 'Consulta', 'title' => '1. Seleccionar Plan y Grados', 'short' => 'Acordeones 1°–5° con meta horaria.', 'detail' => 'Muestra las materias, códigos, horas semanales y tipo de evaluación por año.', 'steps' => ['Elegir plan y expandir grados.'], 'ref' => 'GET /admin/pensum'],
                        ['branch' => 3, 'edge' => 'Edición', 'title' => '2. Nuevo / Editar Plan', 'short' => 'Configura materias del pensum.', 'detail' => 'Permite crear o modificar planes de estudio y sus asignaturas.', 'steps' => ['Pulsar "Nuevo Plan" o "Editar Plan".'], 'ref' => 'POST/PUT /admin/pensum · PensumController'],
                    ]
                ),
            ],

            'admin-subjects' => [
                'uiActions' => [
                    $this->action('1. Administrar catálogo maestro de materias', 'Desde la gestión de materias y grupos de formación.', [
                        'Crear, editar o eliminar materias y grupos de formación que alimentan al pensum.',
                    ], 'Mantiene estandarizados los nombres y códigos de asignaturas.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Catálogo de Materias',
                    'Asignaturas y grupos de formación base.',
                    'SubjectController',
                    [
                        ['branch' => 1, 'edge' => 'Catálogo', 'title' => '1. Crear / Editar Materias', 'short' => 'Gestiona asignaturas y códigos.', 'detail' => 'Define las materias disponibles para asociar al pensum y carga docente.', 'steps' => ['Registrar o editar asignatura.'], 'ref' => 'POST/PUT/DELETE /admin/subjects'],
                    ]
                ),
            ],

            'admin-academic-loads' => [
                'uiActions' => [
                    $this->action('1. Asignar carga académica por docente o sección', 'En Académico > Planificación > Carga Académica.', [
                        'Elegir pestaña "Por Docente (Rápido)" o "Por Sección".',
                        'En "Por Docente": buscar al docente, expandir los acordeones de 1er a 5to Año y marcar o quitar asignaciones.',
                    ], 'Vincula docentes con sus materias y secciones para habilitarles carga de notas y asistencia.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Carga Académica',
                    'Asignación de docentes a materias y secciones.',
                    'GET /admin/academic-loads · AcademicLoadController',
                    [
                        ['branch' => 1, 'edge' => 'Vista', 'title' => '1. Pestaña Por Docente / Por Sección', 'short' => 'Dos modos de visualización.', 'detail' => 'Permite trabajar enfocado en un profesor o revisar todas las materias de una sección.', 'steps' => ['Elegir pestaña y Año Escolar.'], 'ref' => 'GET /admin/academic-loads'],
                        ['branch' => 2, 'edge' => 'Asignar', 'title' => '2. Asignar o Quitar Carga', 'short' => 'Asignación individual o masiva.', 'detail' => 'Asocia docente-materia-sección o remueve asignaciones existentes.', 'steps' => ['Seleccionar docente, marcar materias o pulsar "Quitar asignación".'], 'ref' => 'POST /admin/academic-loads/assign & assign-batch'],
                    ]
                ),
            ],

            'admin-creation-groups' => [
                'uiActions' => [
                    $this->action('1. Gestionar grupos de creación por año', 'En Académico > Planificación > Grupos de Creación.', [
                        'Seleccionar Año Escolar y expandir acordeones (1° a 5°).',
                        'Pulsar "Nuevo Grupo" para crear uno con su docente responsable, o pulsar "Integrantes" para inscribir estudiantes.',
                    ], 'Organiza los grupos de recreación, deporte y producción del plantel.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Grupos de Creación',
                    'Grupos estables, docente responsable e integrantes.',
                    'GET /admin/creation-groups · CreationGroupController',
                    [
                        ['branch' => 1, 'edge' => 'Consulta', 'title' => '1. Ver Grupos por Año', 'short' => 'Acordeones 1°–5° con tarjetas de grupo.', 'detail' => 'Muestra nombre del grupo (ej. DEPORTE), cantidad de alumnos y docente.', 'steps' => ['Elegir Año Escolar y expandir grado.'], 'ref' => 'GET /admin/creation-groups'],
                        ['branch' => 2, 'edge' => 'Gestión', 'title' => '2. Crear / Editar Grupo', 'short' => 'Define grupo y docente responsable.', 'detail' => 'Registra nuevos grupos de creación o actualiza su responsable.', 'steps' => ['Pulsar "Nuevo Grupo en X Año".'], 'ref' => 'POST/PUT/DELETE /admin/creation-groups'],
                        ['branch' => 3, 'edge' => 'Alumnos', 'title' => '3. Sincronizar Integrantes', 'short' => 'Asigna estudiantes al grupo.', 'detail' => 'Permite seleccionar los estudiantes participantes del grupo.', 'steps' => ['Pulsar "Integrantes" y guardar lista.'], 'ref' => 'PUT /admin/creation-groups/{id}/enrollments'],
                    ]
                ),
            ],

            'reports' => [
                'uiActions' => [
                    $this->action('1. Generar reportes y documentos PDF por sección', 'En Académico > Documentos PDF (/reports).', [
                        'Elegir Año Escolar y expandir el año académico (1er a 5to Año).',
                        'En la tarjeta de la sección deseada, pulsar "Lapso 1/2/3" (Sábanas de Notas), "Ver Boletines" o "Nómina".',
                    ], 'Genera los documentos oficiales en formato PDF listos para imprimir o entregar.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Documentos PDF',
                    'Emisión de boletines, sábanas de notas y nóminas.',
                    'GET /reports · ReportController',
                    [
                        ['branch' => 1, 'edge' => 'Selección', 'title' => '1. Elegir Año y Sección', 'short' => 'Acordeones 1°–5° con tarjetas.', 'detail' => 'Muestra todas las secciones disponibles con sus botones de descarga.', 'steps' => ['Seleccionar Año Escolar y expandir año.'], 'ref' => 'GET /reports'],
                        ['branch' => 2, 'edge' => 'PDF', 'title' => '2. Sábanas, Boletines y Nómina', 'short' => 'Descarga individual o por sección.', 'detail' => 'Renderiza mediante DomPDF los boletines, sábanas por lapso o listas de alumnos.', 'steps' => ['Pulsar Sábana (Lapso 1/2/3), Ver Boletines o Nómina.'], 'ref' => 'GET /reports/download* & print*'],
                    ]
                ),
            ],

            'analytics' => [
                'uiActions' => [
                    $this->action('1. Analizar indicadores y exportar informes', 'En Académico > Estadísticas (/analytics).', [
                        'Desplegar "Filtros" para acotar por Año, Lapso, Grado o Sección.',
                        'Revisar el Resumen (Aprobación %, Promedio, Evaluados) y los gráficos de aprobación, distribución y top aplazados.',
                        'Usar "Exportar Excel" o "Informe PDF" para descargar el reporte.',
                    ], 'Permite tomar decisiones académicas basadas en métricas visuales.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Estadísticas',
                    'Indicadores gráficos de rendimiento académico.',
                    'GET /analytics · AnalyticsController',
                    [
                        ['branch' => 1, 'edge' => 'Filtros', 'title' => '1. Filtrar Datos y Ver Resumen', 'short' => 'Aprobación %, Promedio y Evaluados.', 'detail' => 'Recalcula las métricas y gráficos según el año, lapso, grado o sección elegida.', 'steps' => ['Abrir "Filtros" y aplicar criterios.'], 'ref' => 'GET /analytics'],
                        ['branch' => 2, 'edge' => 'Gráficos', 'title' => '2. Gráficos de Rendimiento', 'short' => 'Aprobación, distribución y top aplazados.', 'detail' => 'Visualiza la proporción de aprobados/aplazados y materias críticas con Chart.js.', 'steps' => ['Inspeccionar gráficos interactivos.'], 'ref' => 'Analytics/Index.vue'],
                        ['branch' => 3, 'edge' => 'Exportar', 'title' => '3. Exportar Excel o Informe PDF', 'short' => 'Descarga resultados estadísticos.', 'detail' => 'Genera hoja de cálculo o documento PDF con los indicadores filtrados.', 'steps' => ['Pulsar "Exportar Excel" o "Informe PDF".'], 'ref' => 'GET /analytics/export*'],
                    ]
                ),
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function systemSections(): array
    {
        return [
            'import' => [
                'uiActions' => [
                    $this->action('1. Descargar plantilla y subir archivo Excel/CSV', 'En Sistema > Importación (Estudiantes o Docentes).', [
                        'Descargar la plantilla oficial (.xlsx) y revisar la tabla de columnas requeridas en pantalla.',
                        'Cargar el archivo completado y pulsar "Subir archivo" para procesar la importación.',
                    ], 'Registra registros masivos validando formato y evitando duplicados.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Importación Masiva',
                    'Carga de estudiantes y docentes desde Excel/CSV.',
                    'GET/POST /import/* · ImportController',
                    [
                        ['branch' => 1, 'edge' => 'Plantilla', 'title' => '1. Descargar Plantilla .xlsx', 'short' => 'Muestra columnas requeridas y formato.', 'detail' => 'Provee el formato oficial y especifica los campos obligatorios antes de subir.', 'steps' => ['Pulsar "Descargar Plantilla".'], 'ref' => 'GET /import/students & teachers'],
                        ['branch' => 2, 'edge' => 'Proceso', 'title' => '2. Subir y Validar Archivo', 'short' => 'Importa registros masivamente.', 'detail' => 'Valida el archivo recibido y procesa las filas mediante Maatwebsite Excel.', 'steps' => ['Seleccionar archivo y enviar formulario.'], 'ref' => 'POST /import/students & teachers'],
                    ]
                ),
            ],

            'admin-users' => [
                'uiActions' => [
                    $this->action('1. Buscar, filtrar y revisar cuentas de usuario', 'En Sistema > Administración > Usuarios (/admin/users).', [
                        'Usar el buscador o desplegar "Mostrar / Ocultar filtros" (Estatus del Personal y Rol).',
                        'Pulsar "Ver Detalles" en cualquier tarjeta de usuario.',
                    ], 'Muestra el personal registrado con sus roles asignados y estado activo/inactivo.'),
                    $this->action('2. Crear, editar o restablecer contraseña temporal', 'Desde las acciones de cada usuario o "Nuevo Registro".', [
                        'Crear o editar usuarios asignando sus roles.',
                        'Usar "Generar Nueva Contraseña Temporal" o "Transferir titularidad de SuperAdmin" cuando aplique.',
                    ], 'Administra de forma segura el acceso de todo el personal al sistema.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Administración — Usuarios',
                    'Cuentas de acceso, roles y contraseñas temporales.',
                    'GET /admin/users · UserController',
                    [
                        ['branch' => 1, 'edge' => 'Consulta', 'title' => '1. Buscar y Filtrar Personal', 'short' => 'Filtra por estatus y rol.', 'detail' => 'Muestra tarjetas de usuarios con acceso a Ver Detalles.', 'steps' => ['Usar buscador o "Mostrar / Ocultar filtros".'], 'ref' => 'GET /admin/users'],
                        ['branch' => 3, 'edge' => 'Gestión', 'title' => '2. Nuevo / Editar Usuario', 'short' => 'Asigna datos personales y roles.', 'detail' => 'Crea cuentas nuevas o actualiza datos y permisos por rol.', 'steps' => ['Pulsar "Nuevo Registro" o "Editar".'], 'ref' => 'POST/PUT /admin/users'],
                        ['branch' => 4, 'edge' => 'Seguridad', 'title' => '3. Clave Temporal / SuperAdmin', 'short' => 'Restablece acceso o transfiere titularidad.', 'detail' => 'Genera contraseña temporal obligando cambio al próximo ingreso.', 'steps' => ['Pulsar "Generar Nueva Contraseña Temporal".'], 'ref' => 'POST /admin/users/{id}/reset-password'],
                    ]
                ),
            ],

            'admin-roles' => [
                'uiActions' => [
                    $this->action('1. Crear, editar o eliminar roles y permisos', 'En Sistema > Administración > Roles y Permisos (/admin/roles).', [
                        'Revisar las tarjetas de roles (el rol SuperAdmin está protegido como rol del sistema).',
                        'Pulsar "Nuevo Rol" o "Editar Rol" para marcar o desmarcar permisos agrupados por módulo.',
                    ], 'Define exactamente qué secciones y acciones puede ejecutar cada perfil.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Roles y Permisos',
                    'Perfiles de acceso granulares (Spatie).',
                    'GET /admin/roles · RoleController',
                    [
                        ['branch' => 1, 'edge' => 'Consulta', 'title' => '1. Ver Roles Configurados', 'short' => 'SuperAdmin protegido por el sistema.', 'detail' => 'Lista todos los roles con sus permisos asignados.', 'steps' => ['Abrir Administración > Roles y Permisos.'], 'ref' => 'GET /admin/roles'],
                        ['branch' => 3, 'edge' => 'Gestión', 'title' => '2. Nuevo / Editar / Eliminar Rol', 'short' => 'Marca permisos por módulo.', 'detail' => 'Valida nombre único y sincroniza los permisos Spatie seleccionados.', 'steps' => ['Pulsar "Nuevo Rol" o "Editar Rol" y guardar.'], 'ref' => 'POST/PUT/DELETE /admin/roles'],
                    ]
                ),
            ],

            'admin-audit' => [
                'uiActions' => [
                    $this->action('1. Consultar bitácora e historial de cambios', 'En Sistema > Administración > Auditoría (/admin/audit).', [
                        'Alternar entre las pestañas "Log de Acciones" e "Historial de Cambios" (con filas de detalle expandibles).',
                        'Filtrar por descripción, módulo, acción o rango de fechas (Desde / Hasta).',
                    ], 'Permite auditar quién realizó cada cambio crítico y qué valores se modificaron.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Auditoría',
                    'Bitácora de trazabilidad de acciones y cambios.',
                    'GET /admin/audit · AuditController',
                    [
                        ['branch' => 1, 'edge' => 'Pestañas', 'title' => '1. Log de Acciones / Cambios', 'short' => 'Dos vistas con detalle expandible.', 'detail' => 'Muestra tanto eventos generales como diferencias antes/después por campo.', 'steps' => ['Alternar pestañas y expandir filas.'], 'ref' => 'GET /admin/audit'],
                        ['branch' => 2, 'edge' => 'Filtros', 'title' => '2. Filtrar por Módulo y Fechas', 'short' => 'Búsqueda por texto, acción y rango.', 'detail' => 'Acota los registros históricos y permite limpiar filtros rápidamente.', 'steps' => ['Aplicar filtros y pulsar "Limpiar Filtros" al terminar.'], 'ref' => 'Admin/Audit/Index.vue'],
                    ]
                ),
            ],

            'admin-settings' => [
                'uiActions' => [
                    $this->action('1. Actualizar logotipo y datos institucionales', 'En Sistema > Configuración > Plantel (/admin/settings).', [
                        'Subir el Logo del Plantel (PNG/JPG/SVG máx. 2 MB).',
                        'Actualizar Nombre, Código, Municipio, Estado, Director(a) y Control de Estudio y pulsar "Guardar Configuración".',
                    ], 'Personaliza la identidad del sistema y los encabezados de los documentos PDF.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Configuración — Plantel',
                    'Datos institucionales y logotipo oficial.',
                    'GET/POST /admin/settings · SchoolSettingController',
                    [
                        ['branch' => 2, 'edge' => 'Identidad', 'title' => '1. Logo del Plantel', 'short' => 'PNG/JPG/SVG hasta 2 MB.', 'detail' => 'Actualiza la imagen institucional mostrada en barra lateral, login y PDFs.', 'steps' => ['Seleccionar imagen y guardar.'], 'ref' => 'SchoolSettingController@update'],
                        ['branch' => 3, 'edge' => 'Datos', 'title' => '2. Datos Oficiales del Plantel', 'short' => 'Nombre, código DEA y directivos.', 'detail' => 'Valida los campos obligatorios del plantel para constancias y boletines.', 'steps' => ['Editar campos y pulsar "Guardar Configuración".'], 'ref' => 'POST /admin/settings'],
                    ]
                ),
            ],

            'admin-communities' => [
                'uiActions' => [
                    $this->action('1. Gestionar catálogo de comunidades y sectores', 'En Sistema > Configuración > Comunidades y Sectores (/admin/communities).', [
                        'Buscar por nombre o filtrar por estado (Todas, Activas, Inactivas).',
                        'Pulsar "Nueva Comunidad", "Editar nombre" o "Desactivar comunidad".',
                    ], 'Mantiene actualizado el catálogo utilizado en la ficha de inscripción de estudiantes.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Comunidades y Sectores',
                    'Catálogo geográfico local para fichas de estudiantes.',
                    'GET /admin/communities · CommunityController',
                    [
                        ['branch' => 1, 'edge' => 'Consulta', 'title' => '1. Buscar y Filtrar Estado', 'short' => 'Todas, Activas o Inactivas.', 'detail' => 'Lista paginada con contador por estado.', 'steps' => ['Escribir en buscador o pulsar filtro de estado.'], 'ref' => 'GET /admin/communities'],
                        ['branch' => 3, 'edge' => 'Gestión', 'title' => '2. Crear / Editar / Desactivar', 'short' => 'Valida nombre único y estado.', 'detail' => 'Permite añadir nuevas comunidades, renombrarlas o desactivarlas.', 'steps' => ['Usar botones "Nueva Comunidad", "Editar nombre" o "Desactivar".'], 'ref' => 'POST/PUT/PATCH /admin/communities'],
                    ]
                ),
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function supportSections(): array
    {
        return [
            'login' => [
                'uiActions' => [
                    $this->action('1. Iniciar sesión en el sistema', 'En la pantalla de acceso (/login).', [
                        'Ingresar Correo Electrónico y Contraseña y pulsar "Ingresar al Sistema".',
                    ], 'Valida credenciales e inicia la sesión redirigiendo al Dashboard (o a configurar clave si es primer ingreso).'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Inicio de Sesión',
                    'Autenticación de usuarios registrados.',
                    'POST /login · LoginController@store',
                    [
                        ['branch' => 1, 'edge' => 'Acceso', 'title' => '1. Ingresar Credenciales', 'short' => 'Correo electrónico y contraseña.', 'detail' => 'Valida campos obligatorios y verifica credenciales en Laravel Auth.', 'steps' => ['Escribir correo y clave y pulsar "Ingresar al Sistema".'], 'ref' => 'POST /login · LoginController@store'],
                    ]
                ),
            ],

            'auth' => [
                'uiActions' => [
                    $this->action('1. Recuperar contraseña y cerrar sesión', 'Desde el enlace de recuperación en Login o el botón Cerrar Sesión.', [
                        'Buscar usuario por cédula/correo, responder la pregunta de seguridad y establecer nueva clave.',
                    ], 'Permite recuperar acceso sin intervención manual de soporte.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Acceso y Recuperación',
                    'Recuperación de contraseña y cierre de sesión.',
                    'PasswordRecoveryController & LoginController@destroy',
                    [
                        ['branch' => 1, 'edge' => 'Buscar', 'title' => '1. Buscar Usuario', 'short' => 'Localiza cuenta para recuperar.', 'detail' => 'Verifica existencia del usuario y carga su pregunta de seguridad.', 'steps' => ['Ingresar identificador en /password/recover.'], 'ref' => 'POST /password/recover/find'],
                        ['branch' => 3, 'edge' => 'Reset', 'title' => '2. Verificar y Restablecer Clave', 'short' => 'Valida respuesta y nueva contraseña.', 'detail' => 'Comprueba respuesta de seguridad y actualiza la clave.', 'steps' => ['Responder pregunta, escribir nueva clave y confirmar.'], 'ref' => 'POST /password/recover/reset'],
                    ]
                ),
            ],

            'password' => [
                'uiActions' => [
                    $this->action('1. Configurar contraseña definitiva inicial', 'Obligatorio tras primer ingreso o restablecimiento temporal.', [
                        'Establecer nueva contraseña, confirmarla y definir pregunta/respuesta de seguridad.',
                    ], 'Habilita el acceso completo al resto del sistema.'),
                ],
                'interactiveGraph' => $this->buildTreeGraph(
                    'Configuración de Contraseña',
                    'Cambio obligatorio de clave temporal.',
                    'GET/POST /password/setup · PasswordSetupController',
                    [
                        ['branch' => 3, 'edge' => 'Seguridad', 'title' => '1. Definir Clave y Pregunta', 'short' => 'Valida 5 reglas de seguridad.', 'detail' => 'Exige nueva contraseña segura y pregunta de recuperación.', 'steps' => ['Completar formulario y guardar para entrar al Dashboard.'], 'ref' => 'POST /password/setup'],
                    ]
                ),
            ],

            'admin-subject-debts' => [
                'uiActions' => [
                    $this->action('1. Registrar y resolver materias pendientes', 'Desde el expediente del estudiante (/admin/students/{id}).', [
                        'Agregar materia pendiente, actualizar nota o estado, o eliminar si fue errónea.',
                    ], 'Mantiene el control de asignaturas pendientes de años anteriores.'),
                ],
                'interactiveGraph' => null,
            ],

            'admin-grade-levels' => [
                'uiActions' => [
                    $this->action('1. Actualizar configuración de niveles académicos', 'Invocado internamente desde la planificación académica.', [
                        'Actualiza parámetros del nivel o año académico.',
                    ], 'Mantiene sincronizados los niveles de 1er a 5to Año.'),
                ],
                'interactiveGraph' => null,
            ],

            'admin-lapses' => [
                'uiActions' => [
                    $this->action('1. Consultar lapsos académicos', 'Servicio JSON interno para selectores.', [
                        'Retorna la lista de lapsos asociados al período.',
                    ], 'Alimenta selectores de notas, reportes y estadísticas.'),
                ],
                'interactiveGraph' => null,
            ],

            'admin-geo' => [
                'uiActions' => [
                    $this->action('1. Consultar estados, municipios y parroquias', 'Servicio JSON en cascada dentro de formularios.', [
                        'Al elegir estado carga municipios; al elegir municipio carga parroquias.',
                    ], 'Evita errores tipográficos en direcciones y lugares de nacimiento.'),
                ],
                'interactiveGraph' => null,
            ],
        ];
    }

    /**
     * @param  array<int, string>  $steps
     * @return array{title: string, when: string, steps: array<int, string>, result: string}
     */
    private function action(string $title, string $when, array $steps, string $result): array
    {
        return [
            'title' => $title,
            'when' => $when,
            'steps' => $steps,
            'result' => $result,
        ];
    }

    /**
     * @param  array<int, string>  $uiSteps
     * @return array<string, mixed>
     */
    private function node(
        string $id,
        ?string $parent,
        int $branch,
        int $x,
        int $y,
        string $edgeText,
        string $title,
        string $shortDesc,
        string $detail,
        array $uiSteps,
        string $technicalRef,
    ): array {
        return [
            'id' => $id,
            'parent' => $parent,
            'branch' => $branch,
            'x' => $x,
            'y' => $y,
            'edgeText' => $edgeText,
            'title' => $title,
            'shortDesc' => $shortDesc,
            'detail' => $detail,
            'uiSteps' => $uiSteps,
            'technicalRef' => $technicalRef,
        ];
    }

    /**
     * Construye automáticamente un grafo radial/árbol bien espaciado para módulos con 1 a 4 flujos principales.
     *
     * @param  array<int, array{branch: int, edge: string, title: string, short: string, detail: string, steps: array<int, string>, ref: string}>  $children
     * @return array{nodes: array<int, array<string, mixed>>}
     */
    private function buildTreeGraph(string $rootTitle, string $rootShort, string $rootRef, array $children): array
    {
        $nodes = [
            $this->node('n0', null, 0, 740, 220, '', $rootTitle, $rootShort, $rootShort, [
                'Ingresar al módulo desde el menú del sistema.',
            ], $rootRef),
        ];

        $count = count($children);
        $spacing = $count <= 2 ? 420 : ($count === 3 ? 340 : 280);
        $startX = 740 - (($count - 1) * $spacing) / 2;

        foreach ($children as $idx => $child) {
            $x = (int) round($startX + $idx * $spacing);
            $y = ($idx % 2 === 0) ? 500 : 560;
            $nodes[] = $this->node(
                'n' . ($idx + 1),
                'n0',
                $child['branch'],
                $x,
                $y,
                $child['edge'],
                $child['title'],
                $child['short'],
                $child['detail'],
                $child['steps'],
                $child['ref'],
            );
        }

        return ['nodes' => $nodes];
    }
}
