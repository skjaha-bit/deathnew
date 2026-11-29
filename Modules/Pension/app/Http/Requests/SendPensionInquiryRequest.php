<?php

namespace Modules\Pension\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\ValidationPatterns;

class SendPensionInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pension_fund_ids' => ['required', 'array', 'min:1'],
            'pension_fund_ids.*' => ['integer', 'distinct', 'exists:pension_funds,id'],
            'category' => ['required', 'string', 'in:private,obligatory'],
            'subject' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'message' => ['nullable', 'string', 'max:5000', 'regex:'.ValidationPatterns::SAFE_TEXT],
        ];
    }

    public function messages(): array
    {
        return [
            'subject.regex' => 'The subject may not contain < or > characters.',
            'message.regex' => 'The message may not contain < or > characters.',
        ];
    }
}
