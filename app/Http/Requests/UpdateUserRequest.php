<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $orgId = $this->user()->organization_id;
        $targetUser = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($targetUser?->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(array_map(fn ($r) => $r->value, UserRole::internalRoles()))],
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where('organization_id', $orgId),
                Rule::requiredIf(fn () => in_array($this->input('role'), [
                    UserRole::EMPLOYEE->value,
                    UserRole::DEPARTMENT_APPROVER->value,
                ], true)),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
