<?php

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SelectParentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'selection_token' => ['required', 'string'],
            'parent_user_id' => ['required', 'integer'],
        ];
    }
}
