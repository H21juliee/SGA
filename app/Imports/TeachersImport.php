<?php

declare(strict_types=1);

namespace App\Imports;

use App\Models\GradeLevel;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Validators\Failure;
use Spatie\Permission\Models\Role;

/**
 * TeachersImport — Importación masiva de docentes desde Excel / CSV.
 *
 * - Campos requeridos: nombres, apellidos, email, cedula.
 * - Campos opcionales: telefono (formato venezolano), anos (ej: "1,2,3" o "Todos").
 * - Cédula obligatoria (V/E 6–9 dígitos o Pasaporte P-): se usa como contraseña inicial.
 * - Se asigna automáticamente el rol 'Docente' y los años académicos si se indican.
 * - must_change_password = true según configuración del sistema.
 */
class TeachersImport implements
    ToCollection,
    WithHeadingRow,
    WithValidation,
    SkipsEmptyRows,
    SkipsOnFailure
{
    use Importable;

    public int $created = 0;
    public int $skipped = 0;

    /** Filas omitidas con detalle del motivo */
    public array $skippedRows = [];

    private array $failures = [];

    /** ID del rol Docente (cargado una sola vez) */
    private ?Role $docenteRole = null;

    public function prepareForValidation(array $data, int $index): array
    {
        if (isset($data['nombres'])) {
            $data['nombres'] = trim((string) $data['nombres']);
        }
        if (isset($data['apellidos'])) {
            $data['apellidos'] = trim((string) $data['apellidos']);
        }
        if (isset($data['email'])) {
            $data['email'] = strtolower(trim((string) $data['email']));
        }
        if (isset($data['cedula'])) {
            $data['cedula'] = $this->normalizeCedula($data['cedula']);
        }
        if (array_key_exists('telefono', $data)) {
            $data['telefono'] = $this->normalizePhone($data['telefono']);
        }
        if (isset($data['anos'])) {
            $data['anos'] = trim((string) $data['anos']);
        }

        return $data;
    }

    public function collection(Collection $rows): void
    {
        $this->docenteRole = Role::findByName('Docente', 'web');
        $securityEnabled   = config('app.security_questions_enabled', false);
        $gradeLevels       = GradeLevel::orderBy('order_num')->get(['id', 'name', 'order_num']);

        $seenEmails  = [];
        $seenCedulas = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $firstName = trim((string) ($row['nombres'] ?? ''));
            $lastName  = trim((string) ($row['apellidos'] ?? ''));
            $fullName  = trim("{$firstName} {$lastName}");
            $email     = strtolower(trim((string) ($row['email'] ?? '')));
            $cedula    = $this->normalizeCedula($row['cedula'] ?? null);
            $phone     = $this->normalizePhone($row['telefono'] ?? null);
            $anosRaw   = trim((string) ($row['anos'] ?? ''));

            if (isset($seenEmails[$email]) || User::where('email', $email)->exists()) {
                $this->skipped++;
                $this->skippedRows[] = [
                    'fila'   => $rowNumber,
                    'valor'  => $fullName ?: $email,
                    'motivo' => "El correo {$email} ya está registrado o repetido en el archivo.",
                ];
                continue;
            }

            if ($cedula && (isset($seenCedulas[$cedula]) || User::where('cedula', $cedula)->exists())) {
                $this->skipped++;
                $this->skippedRows[] = [
                    'fila'   => $rowNumber,
                    'valor'  => $fullName,
                    'motivo' => "La cédula {$cedula} ya está registrada o repetida en el archivo.",
                ];
                continue;
            }

            $gradeLevelIds = $this->resolveGradeLevelIds($anosRaw, $gradeLevels);
            if ($anosRaw !== '' && empty($gradeLevelIds)) {
                $this->skipped++;
                $this->skippedRows[] = [
                    'fila'   => $rowNumber,
                    'valor'  => $fullName,
                    'motivo' => "Los años académicos indicados (\"{$anosRaw}\") no coinciden con ningún nivel válido.",
                ];
                continue;
            }

            $seenEmails[$email]   = true;
            $seenCedulas[$cedula] = true;

            // Contraseña inicial = cédula del docente
            $user = User::create([
                'name'                 => $fullName,
                'first_name'           => $firstName,
                'last_name'            => $lastName,
                'email'                => $email,
                'cedula'               => $cedula,
                'phone'                => $phone,
                'password'             => Hash::make($cedula),
                'is_active'            => true,
                'must_change_password' => $securityEnabled,
            ]);

            if ($this->docenteRole) {
                $user->assignRole($this->docenteRole);
            }

            if (!empty($gradeLevelIds)) {
                $user->teacherGradeLevels()->sync($gradeLevelIds);
            }

            $this->created++;
        }
    }

    public function onFailure(Failure ...$failures): void
    {
        foreach ($failures as $failure) {
            $this->failures[] = $failure;
            $this->skipped++;
            $this->skippedRows[] = [
                'fila'   => $failure->row(),
                'valor'  => implode(', ', (array) $failure->values()),
                'motivo' => implode('. ', $failure->errors()),
            ];
        }
    }

    public function getFailures(): array
    {
        return $this->failures;
    }

    public function rules(): array
    {
        return [
            'nombres'   => ['required', 'string', 'max:120', 'regex:/^[\pL\s\-\']+$/u'],
            'apellidos' => ['required', 'string', 'max:120', 'regex:/^[\pL\s\-\']+$/u'],
            'email'     => ['required', 'string', 'email', 'max:255'],
            'cedula'    => ['required', 'string', 'max:20', 'regex:/^(?:[VE]-\d{6,9}|P-[A-Z0-9]{6,15})$/'],
            'telefono'  => ['nullable', 'string', 'max:20', 'regex:/^(0412|0414|0424|0416|0426|02\d{2})-\d{7}$/'],
            'anos'      => ['nullable', 'string', 'max:255'],
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'nombres.required'   => 'Los nombres son obligatorios.',
            'nombres.regex'      => 'Los nombres solo deben contener letras y espacios.',
            'apellidos.required' => 'Los apellidos son obligatorios.',
            'apellidos.regex'    => 'Los apellidos solo deben contener letras y espacios.',
            'email.required'     => 'El correo electrónico es obligatorio.',
            'email.email'        => 'El correo electrónico no tiene un formato válido.',
            'cedula.required'    => 'La cédula o documento es obligatorio para los docentes.',
            'cedula.regex'       => 'Formato de documento inválido (6 a 9 dígitos para V/E o 6 a 15 caracteres para Pasaporte P-).',
            'telefono.regex'     => 'El teléfono debe tener formato venezolano válido (ej. 0414-1234567).',
        ];
    }

    public function customValidationAttributes(): array
    {
        return [
            'nombres'   => 'Nombres',
            'apellidos' => 'Apellidos',
            'email'     => 'Correo electrónico',
            'cedula'    => 'Cédula',
            'telefono'  => 'Teléfono',
            'anos'      => 'Años académicos',
        ];
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function normalizeCedula(mixed $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }

        return preg_replace('/\s+/', '', strtoupper(trim((string) $raw)));
    }

    private function normalizePhone(mixed $raw): ?string
    {
        $value = trim((string) ($raw ?? ''));
        if ($value === '') {
            return null;
        }

        // Si Excel eliminó el cero inicial o el guion en un número venezolano de 10-11 dígitos
        $digits = preg_replace('/\D+/', '', $value);
        if (strlen($digits) === 10 && preg_match('/^(412|414|424|416|426|2\d{2})\d{7}$/', $digits)) {
            $digits = '0' . $digits;
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return substr($digits, 0, 4) . '-' . substr($digits, 4);
        }

        return $value;
    }

    /**
     * Resuelve una lista de años ("1,2,3", "1er Año, 2do Año", "Todos") a IDs de GradeLevel.
     *
     * @return int[]
     */
    private function resolveGradeLevelIds(string $raw, Collection $gradeLevels): array
    {
        if ($raw === '') {
            return [];
        }

        $normalizedRaw = Str::ascii(mb_strtolower($raw));
        if (in_array($normalizedRaw, ['todos', 'todo', 'all'], true)) {
            return $gradeLevels->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $tokens = preg_split('/[,;|]+/', $raw) ?: [];
        $ids    = [];

        foreach ($tokens as $token) {
            $clean = Str::ascii(mb_strtolower(trim($token)));
            if ($clean === '') {
                continue;
            }

            if (preg_match('/^(\d+)/', $clean, $m)) {
                $orderNum = (int) $m[1];
                $match    = $gradeLevels->firstWhere('order_num', $orderNum);
                if ($match) {
                    $ids[] = (int) $match->id;
                    continue;
                }
            }

            $match = $gradeLevels->first(function (GradeLevel $lvl) use ($clean) {
                $lvlName = Str::ascii(mb_strtolower($lvl->name));
                return $lvlName === $clean || str_contains($lvlName, $clean);
            });

            if ($match) {
                $ids[] = (int) $match->id;
            }
        }

        return array_values(array_unique($ids));
    }
}
