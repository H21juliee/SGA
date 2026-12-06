<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('cedula')) {
            $rawCedula = strtoupper(trim((string) $this->input('cedula')));
            if (preg_match('/^([VEP])(\d+|[A-Z0-9]+)$/', $rawCedula, $m)) {
                $rawCedula = "{$m[1]}-{$m[2]}";
            } elseif (preg_match('/^\d{6,10}$/', $rawCedula)) {
                $rawCedula = "V-{$rawCedula}";
            }
            $merge['cedula'] = $rawCedula;
        }

        if ($this->has('first_name')) {
            $merge['first_name'] = mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) $this->input('first_name'))), 'UTF-8');
        }
        if ($this->has('last_name')) {
            $merge['last_name'] = mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) $this->input('last_name'))), 'UTF-8');
        }
        if (!empty($merge['first_name']) && !empty($merge['last_name'])) {
            $merge['name'] = "{$merge['first_name']} {$merge['last_name']}";
        }
        if ($this->has('nationality')) {
            $merge['nationality'] = strtoupper(trim((string) $this->input('nationality')));
        }
        if ($this->has('birth_place')) {
            $rawBp = trim((string) $this->input('birth_place'));
            $merge['birth_place'] = $rawBp === '' ? null : mb_strtoupper($rawBp, 'UTF-8');
        }
        if (($this->input('nationality') ?? 'V') === 'E') {
            $merge['birth_parish_id'] = null;
        }
        if ($this->has('education_level')) {
            $merge['education_level'] = mb_strtoupper(trim((string) $this->input('education_level')), 'UTF-8');
        }
        if ($this->has('education_status')) {
            $rawEduStatus = trim((string) $this->input('education_status'));
            $merge['education_status'] = $rawEduStatus === '' ? null : mb_strtoupper($rawEduStatus, 'UTF-8');
        }
        if ($this->has('health_condition_detail')) {
            $rawHealthDetail = trim((string) $this->input('health_condition_detail'));
            $merge['health_condition_detail'] = $rawHealthDetail === '' ? null : mb_strtoupper($rawHealthDetail, 'UTF-8');
        }
        if ($this->has('address')) {
            $merge['address'] = mb_strtoupper(trim((string) $this->input('address')), 'UTF-8');
        }
        if ($this->has('work_sector')) {
            $merge['work_sector'] = mb_strtoupper(trim((string) $this->input('work_sector')), 'UTF-8');
        }
        if ($this->has('work_type')) {
            $merge['work_type'] = mb_strtoupper(trim((string) $this->input('work_type')), 'UTF-8');
        }
        if ($this->has('occupation')) {
            $merge['occupation'] = mb_strtoupper(trim((string) $this->input('occupation')), 'UTF-8');
        }
        if ($this->has('relationship')) {
            $merge['relationship'] = mb_strtoupper(trim((string) $this->input('relationship')), 'UTF-8');
        }

        if ($this->has('phone')) {
            $rawPhone = trim((string) $this->input('phone'));
            if (preg_match('/^(0[24]\d{2})(\d{7})$/', $rawPhone, $pm)) {
                $rawPhone = "{$pm[1]}-{$pm[2]}";
            }
            $merge['phone'] = $rawPhone === '' ? null : $rawPhone;
        }
        if ($this->has('phone_home')) {
            $rawHome = trim((string) $this->input('phone_home'));
            if (preg_match('/^(0[24]\d{2})(\d{7})$/', $rawHome, $pm)) {
                $rawHome = "{$pm[1]}-{$pm[2]}";
            }
            $merge['phone_home'] = $rawHome === '' ? null : $rawHome;
        }
        if ($this->has('email')) {
            $rawEmail = trim((string) $this->input('email'));
            $merge['email'] = $rawEmail === '' ? null : mb_strtolower($rawEmail, 'UTF-8');
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        $minDate = now()->subYears(90)->format('Y-m-d');
        $maxDate = now()->subYears(18)->format('Y-m-d');
        $guardian = $this->route('guardian');

        $uniqueCedula = Rule::unique('guardians', 'cedula');
        if ($guardian) {
            $uniqueCedula->ignore($guardian->id);
        }

        return [
            'cedula' => [
                'required',
                'string',
                'max:20',
                'regex:/^(V-\d{6,9}|E-\d{6,9}|P-[A-Z0-9]{6,15})$/',
                $uniqueCedula,
            ],
            'first_name'              => ['required', 'string', 'max:120'],
            'last_name'               => ['required', 'string', 'max:120'],
            'nationality'             => ['required', 'string', 'in:V,E'],
            'birth_place'             => ['nullable', 'string', 'max:255', 'required_if:nationality,E'],
            'birth_parish_id'         => ['nullable', 'integer', 'exists:parishes,id', 'required_if:nationality,V'],
            'birth_date'              => ['required', 'date', "after_or_equal:{$minDate}", "before_or_equal:{$maxDate}"],
            'education_level'         => ['required', 'string', 'max:100'],
            'education_status'        => ['nullable', 'string', 'in:COMPLETA,INCOMPLETA'],
            'address'                 => ['required', 'string', 'max:500'],
            'address_parish_id'       => ['nullable', 'integer', 'exists:parishes,id'],
            'is_working'              => ['required', 'boolean'],
            'work_sector'             => ['nullable', 'string', 'max:50', 'required_if:is_working,true,1'],
            'work_type'               => ['nullable', 'string', 'max:50', 'required_if:is_working,true,1'],
            'occupation'              => ['nullable', 'string', 'max:150'],
            'has_health_condition'    => ['nullable', 'boolean'],
            'health_condition_detail' => ['nullable', 'string', 'max:255', 'required_if:has_health_condition,true,1'],
            'phone'                   => ['nullable', 'string', 'regex:/^(0412|0414|0424|0416|0426|02\d{2})-\d{7}$/'],
            'phone_home'              => ['nullable', 'string', 'regex:/^(02\d{2}-\d{7}|0[24]\d{2}-\d{7})$/'],
            'email'                   => ['nullable', 'email:rfc', 'max:255'],
            'relationship'            => ['required', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'cedula.required'            => 'La cédula o documento del representante es obligatorio.',
            'cedula.regex'               => 'Formato de documento inválido. Use V- (ej: V-12345678), E- (ej: E-84550210) o Pasaporte P- (ej: P-ABC123456).',
            'cedula.unique'              => 'Este número de cédula o documento ya está registrado para otro representante.',
            'first_name.required'        => 'El nombre del representante es obligatorio.',
            'last_name.required'         => 'El apellido del representante es obligatorio.',
            'nationality.required'       => 'Debe seleccionar la nacionalidad del representante.',
            'birth_place.required'       => 'El lugar de nacimiento del representante es obligatorio.',
            'birth_place.required_if'    => 'El lugar de nacimiento del representante es obligatorio.',
            'birth_parish_id.required_if' => 'Debe seleccionar Estado, Municipio y Parroquia de nacimiento.',
            'birth_date.required'        => 'La fecha de nacimiento del representante es obligatoria.',
            'birth_date.before_or_equal' => 'El representante debe tener al menos 18 años de edad.',
            'birth_date.after_or_equal'  => 'El representante no puede tener más de 90 años de edad.',
            'education_level.required'   => 'Debe seleccionar el nivel de instrucción del representante.',
            'address.required'           => 'La dirección de habitación del representante es obligatoria.',
            'is_working.required'        => 'Debe indicar si el representante trabaja.',
            'work_sector.required_if'    => 'Indique si trabaja en el sector público o privado.',
            'work_type.required_if'      => 'Indique el tipo de trabajo del representante.',
            'phone.regex'                => 'El teléfono móvil debe tener un formato válido en Venezuela (ej: 0414-1234567).',
            'phone_home.regex'           => 'El teléfono fijo debe tener un formato válido en Venezuela (ej: 0212-1234567).',
            'email.email'                => 'El correo electrónico no tiene un formato válido.',
            'relationship.required'      => 'Debe seleccionar el parentesco del representante con el estudiante.',
        ];
    }
}
