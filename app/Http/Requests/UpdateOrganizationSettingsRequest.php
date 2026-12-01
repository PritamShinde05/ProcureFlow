<?php

namespace App\Http\Requests;

use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrganizationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'timezone' => ['required', Rule::in(DateTimeZone::listIdentifiers())],
            'fiscal_quarter_start_month' => ['required', 'integer', 'between:1,12'],
            'matching_tolerance' => ['required', 'numeric', 'min:0', 'max:25'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }
}
