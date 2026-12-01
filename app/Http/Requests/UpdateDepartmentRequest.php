<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $orgId = $this->user()->organization_id;
        $department = $this->route('department');

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('departments', 'name')
                    ->where('organization_id', $orgId)
                    ->ignore($department?->id),
            ],
            'code' => ['nullable', 'string', 'max:32'],
            'quarterly_budget' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'approval_threshold' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
        ];
    }
}
