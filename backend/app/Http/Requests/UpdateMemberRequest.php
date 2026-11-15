<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateMemberRequest extends StoreMemberRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        unset($rules['password']);
        $rules['email'] = [
            'required', 'email', 'max:150',
            Rule::unique('users', 'email')->ignore($this->route('member')->user_id),
        ];

        return $rules;
    }
}
