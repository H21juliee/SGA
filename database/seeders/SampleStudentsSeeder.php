<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Students\SaveStudentAction;
use App\Models\Community;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Parish;
use App\Models\Student;
use Illuminate\Database\Seeder;

class SampleStudentsSeeder extends Seeder
{
    public function run(): void
    {
        $lagunillasId = $this->findMeridaParish('Sucre', 'Lagunillas');
        $sanJuanId = $this->findMeridaParish('Sucre', 'San Juan');
        $ejidoMatrizId = $this->findMeridaParish('Campo Elías', 'Matriz') ?? $lagunillasId;
        $meridaMillaId = $this->findMeridaParish('Libertador', 'Milla') ?? $lagunillasId;

        $gradeLevels = GradeLevel::orderBy('order_num')->get()->keyBy('order_num');
        $grade1 = $gradeLevels->get(1)?->id ?? GradeLevel::orderBy('order_num')->value('id');
        $grade2 = $gradeLevels->get(2)?->id ?? $grade1;
        $grade3 = $gradeLevels->get(3)?->id ?? $grade1;
        $grade4 = $gradeLevels->get(4)?->id ?? $grade1;

        $community = function (string $name, ?int $parishId) {
            return Community::where('name', $name)
                ->when($parishId, fn ($q) => $q->where('parish_id', $parishId))
                ->value('id')
                ?? Community::where('is_active', true)->value('id');
        };

        // =====================================================================
        // 1. PADRES Y REPRESENTANTES (idempotentes por cédula)
        // =====================================================================
        $madre1 = $this->upsertGuardian([
            'cedula'          => 'V-16450112',
            'first_name'      => 'CARMEN ELENA',
            'last_name'       => 'MENDOZA RIVAS',
            'nationality'     => 'V',
            'birth_parish_id' => $lagunillasId,
            'birth_date'      => '1984-05-14',
            'education_level' => 'UNIVERSITARIO',
            'education_status' => 'COMPLETA',
            'address_parish_id' => $lagunillasId,
            'address'         => 'PUEBLO VIEJO, CALLE SUCRE, CASA N° 18',
            'is_working'      => true,
            'work_sector'     => 'PUBLICO',
            'work_type'       => 'EMPLEADO FIJO',
            'occupation'      => 'DOCENTE DE PRIMARIA',
            'phone'           => '0414-7421105',
            'phone_home'      => '0274-9961204',
            'email'           => 'carmen.mendoza@example.com',
            'relationship'    => 'MADRE',
        ]);

        $padre1 = $this->upsertGuardian([
            'cedula'          => 'V-15890321',
            'first_name'      => 'JOSÉ GREGORIO',
            'last_name'       => 'QUINTERO LOBO',
            'nationality'     => 'V',
            'birth_parish_id' => $lagunillasId,
            'birth_date'      => '1982-11-03',
            'education_level' => 'TECNICO MEDIO',
            'education_status' => 'COMPLETA',
            'address_parish_id' => $lagunillasId,
            'address'         => 'PUEBLO VIEJO, CALLE SUCRE, CASA N° 18',
            'is_working'      => true,
            'work_sector'     => 'PRIVADO',
            'work_type'       => 'INDEPENDIENTE / CUENTA PROPIA',
            'occupation'      => 'ELECTRICISTA',
            'phone'           => '0416-6748820',
            'relationship'    => 'PADRE',
        ]);

        $madre2 = $this->upsertGuardian([
            'cedula'          => 'V-18234560',
            'first_name'      => 'YULEXI CAROLINA',
            'last_name'       => 'SULBARÁN DÍAZ',
            'nationality'     => 'V',
            'birth_parish_id' => $ejidoMatrizId,
            'birth_date'      => '1988-02-19',
            'education_level' => 'BACHILLER',
            'education_status' => 'COMPLETA',
            'address_parish_id' => $lagunillasId,
            'address'         => 'AGUA DE URAO, VEREDA 3, CASA N° 07',
            'is_working'      => false,
            'occupation'      => 'AMA DE CASA',
            'phone'           => '0424-7123344',
            'relationship'    => 'MADRE',
        ]);

        $padre2 = $this->upsertGuardian([
            'cedula'          => 'V-17901234',
            'first_name'      => 'LUIS ALBERTO',
            'last_name'       => 'TORRES MOLINA',
            'nationality'     => 'V',
            'birth_parish_id' => $lagunillasId,
            'birth_date'      => '1986-08-22',
            'education_level' => 'T.S.U.',
            'education_status' => 'COMPLETA',
            'address_parish_id' => $lagunillasId,
            'address'         => 'AGUA DE URAO, VEREDA 3, CASA N° 07',
            'is_working'      => true,
            'work_sector'     => 'PRIVADO',
            'work_type'       => 'EMPLEADO FIJO',
            'occupation'      => 'TÉCNICO EN REFRIGERACIÓN',
            'phone'           => '0414-7550912',
            'email'           => 'luis.torres@example.com',
            'relationship'    => 'PADRE',
        ]);

        $madre3 = $this->upsertGuardian([
            'cedula'          => 'V-19345110',
            'first_name'      => 'MARÍA FERNANDA',
            'last_name'       => 'PEÑA CARRERO',
            'nationality'     => 'V',
            'birth_parish_id' => $meridaMillaId,
            'birth_date'      => '1990-07-09',
            'education_level' => 'SECUNDARIA',
            'education_status' => 'INCOMPLETA',
            'address_parish_id' => $lagunillasId,
            'address'         => 'LA ALAMEDA, SECTOR LA PLAZA, CASA N° 11',
            'is_working'      => true,
            'work_sector'     => 'PRIVADO',
            'work_type'       => 'EVENTUAL / INFORMAL',
            'occupation'      => 'COMERCIANTE',
            'phone'           => '0412-6551190',
            'relationship'    => 'MADRE',
        ]);

        $abuela3 = $this->upsertGuardian([
            'cedula'          => 'V-10234890',
            'first_name'      => 'ROSA INÉS',
            'last_name'       => 'CARRERO DE PEÑA',
            'nationality'     => 'V',
            'birth_parish_id' => $lagunillasId,
            'birth_date'      => '1965-03-30',
            'education_level' => 'PRIMARIA',
            'education_status' => 'COMPLETA',
            'address_parish_id' => $lagunillasId,
            'address'         => 'LA ALAMEDA, SECTOR LA PLAZA, CASA N° 11',
            'is_working'      => false,
            'has_health_condition'    => true,
            'health_condition_detail' => 'HIPERTENSIÓN ARTERIAL CONTROLADA',
            'phone'           => '0416-7789012',
            'phone_home'      => '0274-9963345',
            'relationship'    => 'ABUELO(A)',
        ]);

        $madre4 = $this->upsertGuardian([
            'cedula'          => 'E-84550219',
            'first_name'      => 'SANDRA MILENA',
            'last_name'       => 'GÓMEZ ORTIZ',
            'nationality'     => 'E',
            'birth_place'     => 'CÚCUTA, NORTE DE SANTANDER, COLOMBIA',
            'birth_date'      => '1987-09-12',
            'education_level' => 'UNIVERSITARIO',
            'education_status' => 'COMPLETA',
            'address_parish_id' => $lagunillasId,
            'address'         => 'CONJUNTO RESIDENCIAL URAO, TORRE B, APTO 3-2',
            'is_working'      => true,
            'work_sector'     => 'PRIVADO',
            'work_type'       => 'CONTRATADO',
            'occupation'      => 'CONTADORA PÚBLICA',
            'phone'           => '0424-7894512',
            'email'           => 'sandra.gomez@example.com',
            'relationship'    => 'MADRE',
        ]);

        $madre5 = $this->upsertGuardian([
            'cedula'          => 'V-20456781',
            'first_name'      => 'DAYANA LISBETH',
            'last_name'       => 'VERGARA PÉREZ',
            'nationality'     => 'V',
            'birth_parish_id' => $lagunillasId,
            'birth_date'      => '1991-12-04',
            'education_level' => 'BACHILLER',
            'education_status' => 'COMPLETA',
            'address_parish_id' => $lagunillasId,
            'address'         => 'SAN BENITO, CALLE PRINCIPAL, CASA N° 42',
            'is_working'      => true,
            'work_sector'     => 'PRIVADO',
            'work_type'       => 'INDEPENDIENTE / CUENTA PROPIA',
            'occupation'      => 'COSTURERA',
            'phone'           => '0414-7012299',
            'relationship'    => 'MADRE',
        ]);

        $padre6 = $this->upsertGuardian([
            'cedula'          => 'V-14987654',
            'first_name'      => 'ALIRIO ANTONIO',
            'last_name'       => 'RONDÓN CHACÓN',
            'nationality'     => 'V',
            'birth_parish_id' => $sanJuanId,
            'birth_date'      => '1980-06-17',
            'education_level' => 'SECUNDARIA',
            'education_status' => 'COMPLETA',
            'address_parish_id' => $sanJuanId,
            'address'         => 'LOS LLANITOS, SECTOR EL TANQUE, CASA N° 05',
            'is_working'      => true,
            'work_sector'     => 'PRIVADO',
            'work_type'       => 'INDEPENDIENTE / CUENTA PROPIA',
            'occupation'      => 'AGRICULTOR',
            'phone'           => '0416-8741122',
            'relationship'    => 'PADRE',
        ]);

        $madre7 = $this->upsertGuardian([
            'cedula'          => 'V-18654321',
            'first_name'      => 'YENNIFER PAOLA',
            'last_name'       => 'PAREDES ZAMBRANO',
            'nationality'     => 'V',
            'birth_parish_id' => $lagunillasId,
            'birth_date'      => '1989-04-28',
            'education_level' => 'BACHILLER',
            'education_status' => 'COMPLETA',
            'address_parish_id' => $lagunillasId,
            'address'         => 'LA HOYADA, CALLE LAS FLORES, CASA N° 09',
            'is_working'      => true,
            'work_sector'     => 'PUBLICO',
            'work_type'       => 'OBRERO',
            'occupation'      => 'ASISTENTE ADMINISTRATIVO',
            'phone'           => '0412-7654321',
            'relationship'    => 'MADRE',
        ]);

        // =====================================================================
        // 2. 8 CASOS DE ESTUDIANTES CON FICHA COMPLETA
        // =====================================================================
        $action = app(SaveStudentAction::class);

        $cases = [
            // Caso 1: Nuevo ingreso 1er Año — Pueblo Viejo (Lagunillas) — Madre Rep. Legal
            [
                'first_name'            => 'SANTIAGO ANDRÉS',
                'last_name'             => 'QUINTERO MENDOZA',
                'cedula'                => 'V-32450112',
                'nationality'           => 'V',
                'birth_date'            => '2014-03-18',
                'birth_parish_id'       => $lagunillasId,
                'gender'                => 'M',
                'address_parish_id'     => $lagunillasId,
                'address'               => 'PUEBLO VIEJO, CALLE SUCRE, CASA N° 18',
                'community_id'          => $community('Pueblo Viejo', $lagunillasId),
                'phone_mobile'          => '0414-7421105',
                'email'                 => 'santiago.quintero@example.com',
                'guardian_id'           => $madre1->id,
                'mother_id'             => $madre1->id,
                'father_id'             => $padre1->id,
                'entry_type'            => 'new',
                'target_grade_level_id' => $grade1,
                'profile'               => [
                    'lives_with'                     => ['Madre', 'Padre'],
                    'family_group_count'             => 4,
                    'economic_contributors_count'    => 2,
                    'religion'                       => 'Católica',
                    'extracurricular_activities'     => true,
                    'extracurricular_activities_detail' => 'BÉISBOL MENOR',
                    'interest_groups'                => ['Deportes'],
                    'has_canaima'                    => true,
                    'uses_canteen'                   => true,
                    'has_relatives_in_school'        => true,
                    'relatives_in_school_detail'     => 'HERMANA EN 3ER AÑO',
                    'homework_support_person'        => 'MADRE',
                    'blood_type'                     => 'O+',
                    'height'                         => 152,
                    'weight'                         => 44,
                    'doctor_visit_frequency'         => 'Anual',
                    'housing_type'                   => 'Casa',
                    'housing_tenure'                 => 'Propia',
                    'housing_condition'              => 'Buena',
                    'has_water'                      => true,
                    'has_electricity'                => true,
                    'has_internet'                   => true,
                    'belongs_to_communal_council'    => true,
                    'communal_council_member_name'   => 'ANA MERCEDES RIVAS',
                    'communal_council_phone'         => '0416-7712300',
                    'functioning_services'           => ['Electricidad', 'Aguas blancas', 'Aseo urbano', 'Transporte público'],
                    'services_quality'               => 'Bueno',
                    'community_institutions'         => ['Plazas', 'Canchas deportivas'],
                    'social_missions'                => ['Barrio Adentro'],
                    'community_cultural_activities'  => 'PARADURAS DEL NIÑO Y FIESTAS PATRONALES',
                    'school_problems'                => ['Iluminación en pasillos'],
                    'observations'                   => 'ESTUDIANTE PUNTUAL Y CON BUEN RENDIMIENTO.',
                    'documents_consignment'          => ['Partida de Nacimiento', 'Copia C.I. Estudiante', 'Copia C.I. Representante', 'Fotos Carnet'],
                ],
            ],

            // Caso 2: Nuevo ingreso 1er Año — Agua de Urao (Lagunillas) — Padre Rep. Legal
            [
                'first_name'            => 'VALERIA SOFÍA',
                'last_name'             => 'TORRES SULBARÁN',
                'cedula'                => 'V-32890451',
                'nationality'           => 'V',
                'birth_date'            => '2014-07-25',
                'birth_parish_id'       => $ejidoMatrizId,
                'gender'                => 'F',
                'address_parish_id'     => $lagunillasId,
                'address'               => 'AGUA DE URAO, VEREDA 3, CASA N° 07',
                'community_id'          => $community('Agua de Urao', $lagunillasId),
                'phone_mobile'          => '0414-7550912',
                'guardian_id'           => $padre2->id,
                'mother_id'             => $madre2->id,
                'father_id'             => $padre2->id,
                'entry_type'            => 'new',
                'target_grade_level_id' => $grade1,
                'profile'               => [
                    'lives_with'                     => ['Madre', 'Padre'],
                    'family_group_count'             => 5,
                    'economic_contributors_count'    => 1,
                    'religion'                       => 'Evangélica',
                    'has_allergies'                  => true,
                    'allergies_detail'               => 'ALERGIA AL POLVO Y CAMBIOS DE CLIMA',
                    'has_medical_certificate'        => true,
                    'blood_type'                     => 'A+',
                    'height'                         => 148,
                    'weight'                         => 41,
                    'doctor_visit_frequency'         => 'Semestral',
                    'housing_type'                   => 'Casa',
                    'housing_tenure'                 => 'Alquilada',
                    'housing_condition'              => 'Buena',
                    'has_water'                      => true,
                    'has_electricity'                => true,
                    'has_internet'                   => false,
                    'belongs_to_communal_council'    => false,
                    'functioning_services'           => ['Electricidad', 'Aguas blancas', 'Gas comunal'],
                    'services_quality'               => 'Regular',
                    'community_institutions'         => ['Parques', 'Organizaciones religiosas'],
                    'observations'                   => 'PRESENTAR INFORME ALÉRGICO EN EDUCACIÓN FÍSICA.',
                    'documents_consignment'          => ['Partida de Nacimiento', 'Copia C.I. Representante', 'Certificado Médico'],
                ],
            ],

            // Caso 3: Traslado 2do Año — La Alameda (Lagunillas) — Abuela como Rep. Legal externa
            [
                'first_name'            => 'DANIELA ALEJANDRA',
                'last_name'             => 'PEÑA CARRERO',
                'cedula'                => 'V-31789201',
                'nationality'           => 'V',
                'birth_date'            => '2013-01-10',
                'birth_parish_id'       => $meridaMillaId,
                'gender'                => 'F',
                'address_parish_id'     => $lagunillasId,
                'address'               => 'LA ALAMEDA, SECTOR LA PLAZA, CASA N° 11',
                'community_id'          => $community('La Alameda', $lagunillasId),
                'phone_home'            => '0274-9963345',
                'guardian_id'           => $abuela3->id,
                'mother_id'             => $madre3->id,
                'entry_type'            => 'transfer',
                'target_grade_level_id' => $grade2,
                'origin_school'         => 'U.E. ANTONIO NICOLÁS RANGEL',
                'profile'               => [
                    'representative_reason'          => 'LA MADRE LABORA EN HORARIO COMPLETO FUERA DEL MUNICIPIO.',
                    'has_signed_authorization'       => true,
                    'lives_with'                     => ['Madre', 'Otros'],
                    'family_group_count'             => 3,
                    'economic_contributors_count'    => 1,
                    'religion'                       => 'Católica',
                    'homework_support_person'        => 'ABUELA MATERNA',
                    'blood_type'                     => 'B+',
                    'height'                         => 156,
                    'weight'                         => 49,
                    'housing_type'                   => 'Casa',
                    'housing_tenure'                 => 'Propia',
                    'housing_condition'              => 'Excelente',
                    'has_water'                      => true,
                    'has_electricity'                => true,
                    'has_internet'                   => true,
                    'belongs_to_communal_council'    => true,
                    'communal_council_member_name'   => 'PEDRO LUIS DÁVILA',
                    'communal_council_phone'         => '0414-7120088',
                    'functioning_services'           => ['Electricidad', 'Aguas blancas', 'Cloacas', 'Aseo urbano'],
                    'services_quality'               => 'Bueno',
                    'community_institutions'         => ['Plazas', 'Centros / Módulos de salud'],
                    'documents_consignment'          => ['Partida de Nacimiento', 'Copia C.I. Estudiante', 'Boleta de Promoción', 'Constancia de Retiro'],
                ],
            ],

            // Caso 4: Traslado 3er Año — Pueblo Viejo — Hermana de Caso 1 (comparte Madre y Padre!)
            [
                'first_name'            => 'CAMILA VICTORIA',
                'last_name'             => 'QUINTERO MENDOZA',
                'cedula'                => 'V-30912345',
                'nationality'           => 'V',
                'birth_date'            => '2011-09-05',
                'birth_parish_id'       => $lagunillasId,
                'gender'                => 'F',
                'address_parish_id'     => $lagunillasId,
                'address'               => 'PUEBLO VIEJO, CALLE SUCRE, CASA N° 18',
                'community_id'          => $community('Pueblo Viejo', $lagunillasId),
                'phone_mobile'          => '0414-7421105',
                'guardian_id'           => $madre1->id,
                'mother_id'             => $madre1->id,
                'father_id'             => $padre1->id,
                'entry_type'            => 'transfer',
                'target_grade_level_id' => $grade3,
                'origin_school'         => 'LICEO BOLIVARIANO LAGUNILLAS',
                'profile'               => [
                    'lives_with'                     => ['Madre', 'Padre'],
                    'family_group_count'             => 4,
                    'economic_contributors_count'    => 2,
                    'religion'                       => 'Católica',
                    'extracurricular_activities'     => true,
                    'extracurricular_activities_detail' => 'DANZA FOLKLÓRICA',
                    'extracurricular_has_certificate' => true,
                    'interest_groups'                => ['Cultura / Danza'],
                    'has_canaima'                    => true,
                    'uses_canteen'                   => true,
                    'has_relatives_in_school'        => true,
                    'relatives_in_school_detail'     => 'HERMANO EN 1ER AÑO',
                    'blood_type'                     => 'O+',
                    'height'                         => 161,
                    'weight'                         => 52,
                    'housing_type'                   => 'Casa',
                    'housing_tenure'                 => 'Propia',
                    'housing_condition'              => 'Buena',
                    'has_water'                      => true,
                    'has_electricity'                => true,
                    'has_internet'                   => true,
                    'belongs_to_communal_council'    => true,
                    'communal_council_member_name'   => 'ANA MERCEDES RIVAS',
                    'communal_council_phone'         => '0416-7712300',
                    'functioning_services'           => ['Electricidad', 'Aguas blancas', 'Aseo urbano', 'Transporte público'],
                    'services_quality'               => 'Bueno',
                    'observations'                   => 'HERMANA DE SANTIAGO QUINTERO (1ER AÑO).',
                    'documents_consignment'          => ['Partida de Nacimiento', 'Copia C.I. Estudiante', 'Notas Certificadas'],
                ],
            ],

            // Caso 5: Estudiante Extranjero — Conjunto Residencial Urao (Lagunillas)
            [
                'first_name'            => 'MATEO NICOLÁS',
                'last_name'             => 'GÓMEZ ORTIZ',
                'cedula'                => 'E-85123987',
                'nationality'           => 'E',
                'birth_date'            => '2013-11-19',
                'birth_place'           => 'CÚCUTA, NORTE DE SANTANDER, COLOMBIA',
                'gender'                => 'M',
                'address_parish_id'     => $lagunillasId,
                'address'               => 'CONJUNTO RESIDENCIAL URAO, TORRE B, APTO 3-2',
                'community_id'          => $community('Conjunto Residencial Urao', $lagunillasId),
                'phone_mobile'          => '0424-7894512',
                'email'                 => 'mateo.gomez@example.com',
                'guardian_id'           => $madre4->id,
                'mother_id'             => $madre4->id,
                'entry_type'            => 'new',
                'target_grade_level_id' => $grade1,
                'profile'               => [
                    'lives_with'                     => ['Madre'],
                    'family_group_count'             => 2,
                    'economic_contributors_count'    => 1,
                    'religion'                       => 'Católica',
                    'homework_support_person'        => 'MADRE',
                    'blood_type'                     => 'A-',
                    'height'                         => 154,
                    'weight'                         => 46,
                    'housing_type'                   => 'Apartamento',
                    'housing_tenure'                 => 'Alquilada',
                    'housing_condition'              => 'Excelente',
                    'has_water'                      => true,
                    'has_electricity'                => true,
                    'has_internet'                   => true,
                    'belongs_to_communal_council'    => false,
                    'functioning_services'           => ['Electricidad', 'Aguas blancas', 'Cloacas', 'Aseo urbano'],
                    'services_quality'               => 'Excelente',
                    'community_institutions'         => ['Parques', 'Biblioteca'],
                    'documents_consignment'          => ['Partida de Nacimiento Apostillada', 'Pasaporte / Documento E', 'Copia C.I. Representante'],
                ],
            ],

            // Caso 6: Nuevo ingreso 1er Año con atención psicopedagógica — San Benito (Lagunillas)
            [
                'first_name'            => 'SEBASTIÁN DAVID',
                'last_name'             => 'VERGARA PÉREZ',
                'cedula'                => 'V-32987114',
                'nationality'           => 'V',
                'birth_date'            => '2014-05-02',
                'birth_parish_id'       => $lagunillasId,
                'gender'                => 'M',
                'address_parish_id'     => $lagunillasId,
                'address'               => 'SAN BENITO, CALLE PRINCIPAL, CASA N° 42',
                'community_id'          => $community('San Benito', $lagunillasId),
                'phone_mobile'          => '0414-7012299',
                'guardian_id'           => $madre5->id,
                'mother_id'             => $madre5->id,
                'entry_type'            => 'new',
                'target_grade_level_id' => $grade1,
                'profile'               => [
                    'lives_with'                     => ['Madre'],
                    'family_group_count'             => 3,
                    'economic_contributors_count'    => 1,
                    'from_integrated_classroom'      => true,
                    'integrated_classroom_reason'    => 'APOYO EN LECTOESCRITURA DURANTE PRIMARIA',
                    'attends_psychopedagogy'         => true,
                    'has_specialist_report'          => true,
                    'learning_difficulties'          => ['Lectura / Escritura'],
                    'learning_difficulties_detail'   => 'REQUIERE SEGUIMIENTO EN COMPRENSIÓN LECTORA',
                    'blood_type'                     => 'O+',
                    'height'                         => 147,
                    'weight'                         => 40,
                    'housing_type'                   => 'Casa',
                    'housing_tenure'                 => 'Prestada / Cedida',
                    'housing_condition'              => 'Regular',
                    'has_water'                      => true,
                    'has_electricity'                => true,
                    'has_internet'                   => false,
                    'belongs_to_communal_council'    => true,
                    'functioning_services'           => ['Electricidad', 'Aguas blancas', 'Gas comunal'],
                    'services_quality'               => 'Regular',
                    'social_missions'                => ['Amor Mayor', 'Mercal'],
                    'observations'                   => 'CONSIGNÓ INFORME PSICOPEDAGÓGICO AL DÍA.',
                    'documents_consignment'          => ['Partida de Nacimiento', 'Copia C.I. Estudiante', 'Informe Psicopedagógico'],
                ],
            ],

            // Caso 7: Traslado 4to Año — Los Llanitos (Parroquia San Juan, Municipio Sucre)
            [
                'first_name'            => 'ANDREA GABRIELA',
                'last_name'             => 'RONDÓN CHACÓN',
                'cedula'                => 'V-29998123',
                'nationality'           => 'V',
                'birth_date'            => '2010-02-14',
                'birth_parish_id'       => $sanJuanId,
                'gender'                => 'F',
                'address_parish_id'     => $sanJuanId,
                'address'               => 'LOS LLANITOS, SECTOR EL TANQUE, CASA N° 05',
                'community_id'          => $community('Los Llanitos', $sanJuanId),
                'phone_mobile'          => '0416-8741122',
                'guardian_id'           => $padre6->id,
                'father_id'             => $padre6->id,
                'entry_type'            => 'transfer',
                'target_grade_level_id' => $grade4,
                'origin_school'         => 'U.E. SAN JUAN DE LAGUNILLAS',
                'profile'               => [
                    'lives_with'                     => ['Padre'],
                    'family_group_count'             => 3,
                    'economic_contributors_count'    => 1,
                    'religion'                       => 'Católica',
                    'uses_canteen'                   => true,
                    'blood_type'                     => 'O-',
                    'height'                         => 164,
                    'weight'                         => 56,
                    'housing_type'                   => 'Casa',
                    'housing_tenure'                 => 'Propia',
                    'housing_condition'              => 'Buena',
                    'has_water'                      => true,
                    'has_electricity'                => true,
                    'has_internet'                   => false,
                    'belongs_to_communal_council'    => true,
                    'communal_council_member_name'   => 'RAMÓN ALBERTO CHACÓN',
                    'communal_council_phone'         => '0426-7711223',
                    'functioning_services'           => ['Electricidad', 'Transporte público', 'Gas comunal'],
                    'services_quality'               => 'Regular',
                    'community_institutions'         => ['Canchas deportivas', 'Centros / Módulos de salud'],
                    'school_problems'                => ['Transporte escolar'],
                    'documents_consignment'          => ['Partida de Nacimiento', 'Copia C.I. Estudiante', 'Notas Certificadas'],
                ],
            ],

            // Caso 8: Nuevo ingreso 1er Año — La Hoyada (Lagunillas) — Comunidad indígena
            [
                'first_name'            => 'KATHERINE VALENTINA',
                'last_name'             => 'PAREDES ZAMBRANO',
                'cedula'                => 'V-32654900',
                'nationality'           => 'V',
                'birth_date'            => '2014-08-11',
                'birth_parish_id'       => $lagunillasId,
                'gender'                => 'F',
                'address_parish_id'     => $lagunillasId,
                'address'               => 'LA HOYADA, CALLE LAS FLORES, CASA N° 09',
                'community_id'          => $community('La Hoyada', $lagunillasId),
                'phone_mobile'          => '0412-7654321',
                'guardian_id'           => $madre7->id,
                'mother_id'             => $madre7->id,
                'entry_type'            => 'new',
                'target_grade_level_id' => $grade1,
                'profile'               => [
                    'lives_with'                     => ['Madre'],
                    'family_group_count'             => 4,
                    'economic_contributors_count'    => 1,
                    'indigenous_community'           => 'QUUINANOQUE / GUASÁBARA',
                    'has_indigenous_id'              => true,
                    'uses_canteen'                   => true,
                    'has_canaima'                    => true,
                    'blood_type'                     => 'B+',
                    'height'                         => 149,
                    'weight'                         => 43,
                    'housing_type'                   => 'Casa',
                    'housing_tenure'                 => 'Propia pagándola',
                    'housing_condition'              => 'Buena',
                    'has_water'                      => true,
                    'has_electricity'                => true,
                    'has_internet'                   => true,
                    'belongs_to_communal_council'    => true,
                    'communal_council_member_name'   => 'GLADYS ZAMBRANO',
                    'communal_council_phone'         => '0414-7890011',
                    'functioning_services'           => ['Electricidad', 'Aguas blancas', 'Aseo urbano', 'Telefonía'],
                    'services_quality'               => 'Bueno',
                    'community_institutions'         => ['Plazas', 'Canchas deportivas', 'Organizaciones religiosas'],
                    'social_missions'                => ['Vivienda Venezuela', 'Barrio Adentro'],
                    'community_cultural_activities'  => 'DANZAS TRADICIONALES Y FERIAS AGRÍCOLAS',
                    'documents_consignment'          => ['Partida de Nacimiento', 'Copia C.I. Estudiante', 'Copia C.I. Representante'],
                ],
            ],
        ];

        foreach ($cases as $data) {
            $existing = Student::where('cedula', $data['cedula'])->first();
            $action->execute($data, $existing);
        }
    }

    private function findMeridaParish(string $municipalityName, string $parishName): ?int
    {
        return Parish::where('name', $parishName)
            ->whereHas('municipality', fn ($q) => $q
                ->where('name', $municipalityName)
                ->whereHas('state', fn ($s) => $s->where('name', 'Mérida'))
            )
            ->value('id');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upsertGuardian(array $attributes): Guardian
    {
        return Guardian::updateOrCreate(
            ['cedula' => $attributes['cedula']],
            $attributes
        );
    }
}
