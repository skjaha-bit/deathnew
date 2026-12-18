<?php

namespace Modules\TradeUnion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\Core\Support\ValidationPatterns;
use Modules\TradeUnion\Http\Requests\Concerns\ValidatesPaymentPeriod;
use Modules\TradeUnion\Models\UserTradeUnion;

class UpdateUserTradeUnionRequest extends FormRequest
{
    use ValidatesPaymentPeriod;

    /**
     * Fields left out of the request are checked against the saved entry.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('id')) {
                return;
            }

            $saved = UserTradeUnion::query()->find($this->input('id'))
                ?->only(['trade_union_id', 'union_name', 'from_month', 'from_year', 'to_month', 'to_year', 'still_in_payment']) ?? [];

            $this->checkPaymentPeriod($validator, $saved);
        }];
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:user_trade_unions,id'],
            'trade_union_id' => ['sometimes', 'nullable', 'integer', 'exists:trade_unions,id'],
            'union_name' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::ORG_NAME],
            'from_month' => ['sometimes', 'nullable', 'string', 'max:20', $this->monthRule()],
            'from_year' => ['sometimes', 'nullable', 'string', 'regex:'.ValidationPatterns::YEAR],
            'to_month' => ['sometimes', 'nullable', 'string', 'max:20', $this->monthRule()],
            'to_year' => ['sometimes', 'nullable', 'string', 'regex:'.ValidationPatterns::YEAR],
            'still_in_payment' => ['sometimes', 'nullable', 'boolean'],
            'department_contact' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::NAME],
            'rights_text' => ['sometimes', 'nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'notes_text' => ['sometimes', 'nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],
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
