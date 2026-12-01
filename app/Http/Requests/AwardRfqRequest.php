<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AwardRfqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rfq_quote_id' => ['required', 'integer', 'exists:rfq_quotes,id'],
            'award_justification' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
