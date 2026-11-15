<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateConditionRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'condition' => ['required', Rule::in(['good', 'damaged', 'lost'])],
        ];
    }

    public function messages(): array
    {
        return [
            'condition.required' => 'Kondisi buku tidak valid.',
            'condition.in' => 'Kondisi buku tidak valid.',
        ];
    }
}
