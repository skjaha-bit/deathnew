<?php

namespace Modules\TradeUnion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\Core\Support\ValidationPatterns;
use Modules\TradeUnion\Http\Requests\Concerns\ValidatesPaymentPeriod;

class StoreUserTradeUnionRequest extends FormRequest
{
    use ValidatesPaymentPeriod;

    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkPaymentPeriod($validator)];
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trade_union_id' => ['nullable', 'integer', 'exists:trade_unions,id'],
            'union_name' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::ORG_NAME],
            'from_month' => ['nullable', 'string', 'max:20', $this->monthRule()],
            'from_year' => ['nullable', 'string', 'regex:'.ValidationPatterns::YEAR],
            'to_month' => ['nullable', 'string', 'max:20', $this->monthRule()],
            'to_year' => ['nullable', 'string', 'regex:'.ValidationPatterns::YEAR],
            'still_in_payment' => ['nullable', 'boolean'],
            'department_contact' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::NAME],
            'rights_text' => ['nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'notes_text' => ['nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],
        ];
    }

    public function messages(): array
    {
        return [
            'union_name.regex' => 'The union name may only contain letters, digits, spaces, periods, commas, ampersands, apostrophes, parentheses, slashes and hyphens.',
            'from_year.regex' => 'The year must be a valid 4-digit year.',
            'to_year.regex' => 'The year must be a valid 4-digit year.',
            'department_contact.regex' => 'This field may only contain letters and spaces.',
            'rights_text.regex' => 'This field may not contain < or > characters.',
            'notes_text.regex' => 'This field may not contain < or > characters.',
        ];
    }
}
