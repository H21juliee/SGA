<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EnrollmentStatus;
use App\Http\Requests\SaveGuardianRequest;
use App\Models\Guardian;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Traits\LogsActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuardianController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    use LogsActivity;

    public static function middleware(): array
    {
        return [
            new \Illuminate\Routing\Controllers\Middleware('permission:students.view|students.create|students.edit', only: ['index', 'show', 'search']),
            new \Illuminate\Routing\Controllers\Middleware('permission:students.create|students.edit', only: ['store', 'update']),
        ];
    }

    /**
     * Listado paginado de padres y representantes legales.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $role = (string) $request->input('role', 'all');
        $sort = (string) $request->input('sort', 'last_name');
        $direction = strtolower((string) $request->input('direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        $allowedSorts = ['last_name', 'cedula', 'students_count', 'created_at'];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'last_name';
        }

        $user = $request->user();
        $isCoordinator = $user && $user->isYearCoordinatorOnly();
        $activeYear = $isCoordinator ? SchoolYear::active()->first() : null;
        $coordinatedLevelIds = ($isCoordinator && $activeYear)
            ? $user->coordinatedGradeLevelIds($activeYear->id)
            : [];

        $applyCoordinatorScope = function ($q) use ($isCoordinator, $activeYear, $coordinatedLevelIds): void {
            if (!$isCoordinator) {
                return;
            }
            if (!$activeYear || empty($coordinatedLevelIds)) {
                $q->whereRaw('1 = 0');
                return;
            }

            $enrollmentScope = function ($eq) use ($activeYear, $coordinatedLevelIds): void {
                $eq->where('school_year_id', $activeYear->id)
                    ->where('status', '!=', EnrollmentStatus::WITHDRAWN->value)
                    ->whereHas('section', function ($sq) use ($coordinatedLevelIds): void {
                        $sq->whereIn('grade_level_id', $coordinatedLevelIds);
                    });
            };

            $q->where(function ($sub) use ($enrollmentScope): void {
                $sub->whereHas('students', fn ($st) => $st->whereHas('enrollments', $enrollmentScope))
                    ->orWhereHas('motherStudents', fn ($st) => $st->whereHas('enrollments', $enrollmentScope))
                    ->orWhereHas('fatherStudents', fn ($st) => $st->whereHas('enrollments', $enrollmentScope));
            });
        };

        $query = Guardian::query()
            ->select('guardians.*')
            ->selectSub(
                Student::selectRaw('COUNT(*)')
                    ->where(function ($q) {
                        $q->whereColumn('students.guardian_id', 'guardians.id')
                          ->orWhereColumn('students.mother_id', 'guardians.id')
                          ->orWhereColumn('students.father_id', 'guardians.id');
                    })
                    ->when($isCoordinator, function ($q) use ($activeYear, $coordinatedLevelIds): void {
                        if (!$activeYear || empty($coordinatedLevelIds)) {
                            $q->whereRaw('1 = 0');
                            return;
                        }
                        $q->whereHas('enrollments', function ($eq) use ($activeYear, $coordinatedLevelIds): void {
                            $eq->where('school_year_id', $activeYear->id)
                                ->where('status', '!=', EnrollmentStatus::WITHDRAWN->value)
                                ->whereHas('section', fn ($sq) => $sq->whereIn('grade_level_id', $coordinatedLevelIds));
                        });
                    }),
                'linked_students_count'
            )
            ->with(['addressParish.municipality.state', 'birthParish.municipality.state'])
            ->withCount(['students', 'motherStudents', 'fatherStudents']);

        $applyCoordinatorScope($query);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('cedula', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role === 'guardian') {
            $query->has('students');
        } elseif ($role === 'mother') {
            $query->has('motherStudents');
        } elseif ($role === 'father') {
            $query->has('fatherStudents');
        } else {
            $role = 'all';
        }

        $query->orderBy($sort, $direction);
        if ($sort !== 'last_name') {
            $query->orderBy('last_name', 'asc')->orderBy('first_name', 'asc');
        }

        $guardians = $query->paginate(15)->withQueryString();
        $guardians->getCollection()->each(function (Guardian $g): void {
            $g->append(['full_birth_place', 'full_address']);
        });

        return Inertia::render('Admin/Guardians/Index', [
            'guardians' => $guardians,
            'filters'   => [
                'search'    => $search,
                'role'      => $role,
                'sort'      => $sort,
                'direction' => $direction,
            ],
            'stats'     => [
                'total'     => Guardian::query()->tap($applyCoordinatorScope)->count(),
                'guardians' => Guardian::has('students')->tap($applyCoordinatorScope)->count(),
                'mothers'   => Guardian::has('motherStudents')->tap($applyCoordinatorScope)->count(),
                'fathers'   => Guardian::has('fatherStudents')->tap($applyCoordinatorScope)->count(),
            ],
        ]);
    }

    /**
     * Perfil detallado del padre/representante y todos los estudiantes asociados.
     */
    public function show(Request $request, Guardian $guardian): Response
    {
        $user = $request->user();
        $isCoordinator = $user && $user->isYearCoordinatorOnly();
        $activeYear = $isCoordinator ? SchoolYear::active()->first() : null;
        $coordinatedLevelIds = ($isCoordinator && $activeYear)
            ? $user->coordinatedGradeLevelIds($activeYear->id)
            : [];

        $guardian->load([
            'birthParish.municipality.state',
            'addressParish.municipality.state',
        ])->loadCount(['students', 'motherStudents', 'fatherStudents']);

        $guardian->append(['full_birth_place', 'full_address']);
        $guardian->setAttribute('linked_students_count', $guardian->linkedStudentsCount());

        $linkedStudentsQuery = Student::query()
            ->where(function ($q) use ($guardian) {
                $q->where('guardian_id', $guardian->id)
                  ->orWhere('mother_id', $guardian->id)
                  ->orWhere('father_id', $guardian->id);
            });

        if ($isCoordinator) {
            if (!$activeYear || empty($coordinatedLevelIds)) {
                abort(403, 'No tiene años asignados para consultar este representante.');
            }
            $linkedStudentsQuery->whereHas('enrollments', function ($eq) use ($activeYear, $coordinatedLevelIds): void {
                $eq->where('school_year_id', $activeYear->id)
                    ->where('status', '!=', EnrollmentStatus::WITHDRAWN->value)
                    ->whereHas('section', fn ($sq) => $sq->whereIn('grade_level_id', $coordinatedLevelIds));
            });
        }

        $linkedStudents = $linkedStudentsQuery
            ->with(['targetGradeLevel', 'enrollments.section.gradeLevel', 'enrollments.schoolYear'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        if ($isCoordinator && $linkedStudents->isEmpty()) {
            abort(403, 'Este representante no tiene estudiantes asociados en su(s) año(s) asignado(s).');
        }

        $linkedStudents = $linkedStudents
            ->map(function (Student $s) use ($guardian) {
                $roles = [];
                if ((int) $s->guardian_id === (int) $guardian->id) {
                    $roles[] = 'Representante Legal';
                }
                if ((int) $s->mother_id === (int) $guardian->id) {
                    $roles[] = 'Madre';
                }
                if ((int) $s->father_id === (int) $guardian->id) {
                    $roles[] = 'Padre';
                }

                return [
                    'id'           => $s->id,
                    'full_name'    => $s->full_name,
                    'cedula'       => $s->cedula,
                    'status'       => $s->status?->value ?? (string) $s->status,
                    'roles'        => $roles,
                    'relationship' => $guardian->relationship,
                ];
            });

        return Inertia::render('Admin/Guardians/Show', [
            'guardian'       => $guardian,
            'linkedStudents' => $linkedStudents,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'cedula' => 'required|string',
        ], [
            'cedula.required' => 'Debe ingresar una cédula o documento para realizar la búsqueda.',
        ]);

        $rawCedula = strtoupper(trim((string) $request->input('cedula')));

        // Tolera búsqueda con o sin prefijo (ej: V-12345678, 12345678, v-12345678)
        $guardian = Guardian::query()
            ->with(['birthParish.municipality.state', 'addressParish.municipality.state'])
            ->withCount(['students', 'motherStudents', 'fatherStudents'])
            ->where('cedula', $rawCedula)
            ->when(preg_match('/^\d{6,10}$/', $rawCedula), function ($query) use ($rawCedula) {
                $query->orWhere('cedula', "V-{$rawCedula}")
                      ->orWhere('cedula', "E-{$rawCedula}");
            })
            ->first();

        $guardian?->append(['full_birth_place', 'full_address']);
        if ($guardian) {
            $guardian->setAttribute('linked_students_count', $guardian->linkedStudentsCount());
        }

        return response()->json([
            'guardian' => $guardian,
        ]);
    }

    public function store(SaveGuardianRequest $request): JsonResponse
    {
        $guardian = Guardian::create($this->extractGuardianAttributes($request->validated()));

        $guardian->load(['birthParish.municipality.state', 'addressParish.municipality.state'])
            ->loadCount(['students', 'motherStudents', 'fatherStudents'])
            ->append(['full_birth_place', 'full_address']);

        $this->auditLog('representantes', 'created', "Creó al representante {$guardian->name} ({$guardian->cedula})", $guardian);

        return response()->json([
            'message'  => 'Representante creado exitosamente',
            'guardian' => $guardian,
        ]);
    }

    public function update(SaveGuardianRequest $request, Guardian $guardian): JsonResponse|RedirectResponse
    {
        $guardian->update($this->extractGuardianAttributes($request->validated()));

        $guardian->refresh()
            ->load(['birthParish.municipality.state', 'addressParish.municipality.state'])
            ->loadCount(['students', 'motherStudents', 'fatherStudents'])
            ->append(['full_birth_place', 'full_address']);
        $guardian->setAttribute('linked_students_count', $guardian->linkedStudentsCount());

        $this->auditLog('representantes', 'updated', "Actualizó los datos de {$guardian->name} ({$guardian->cedula})", $guardian);

        if ($request->expectsJson()) {
            return response()->json([
                'message'  => 'Datos actualizados correctamente',
                'guardian' => $guardian,
            ]);
        }

        return back()->with('success', "Datos de {$guardian->name} actualizados correctamente.");
    }

    /**
     * Mapea los atributos validados para creación y actualización de Guardian.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function extractGuardianAttributes(array $validated): array
    {
        $isWorking = (bool) $validated['is_working'];
        $hasHealth = (bool) ($validated['has_health_condition'] ?? false);

        return [
            'cedula'                  => $validated['cedula'],
            'first_name'              => $validated['first_name'],
            'last_name'               => $validated['last_name'],
            'nationality'             => $validated['nationality'],
            'birth_place'             => $validated['birth_place'] ?? null,
            'birth_parish_id'         => $validated['birth_parish_id'] ?? null,
            'birth_date'              => $validated['birth_date'],
            'education_level'         => $validated['education_level'],
            'education_status'        => $validated['education_status'] ?? null,
            'address'                 => $validated['address'],
            'address_parish_id'       => $validated['address_parish_id'] ?? null,
            'is_working'              => $isWorking,
            'work_sector'             => $isWorking ? ($validated['work_sector'] ?? null) : null,
            'work_type'               => $isWorking ? ($validated['work_type'] ?? null) : null,
            'occupation'              => $validated['occupation'] ?? null,
            'has_health_condition'    => $hasHealth,
            'health_condition_detail' => $hasHealth ? ($validated['health_condition_detail'] ?? null) : null,
            'phone'                   => $validated['phone'] ?? null,
            'phone_home'              => $validated['phone_home'] ?? null,
            'email'                   => $validated['email'] ?? null,
            'relationship'            => $validated['relationship'],
        ];
    }
}
