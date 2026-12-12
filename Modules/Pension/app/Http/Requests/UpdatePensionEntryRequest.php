<?php

namespace Modules\Pension\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\Core\Support\ValidationPatterns;
use Modules\Pension\Models\PensionEntry;

class UpdatePensionEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:pension_entries,id'],
            'pension_fund_id' => ['sometimes', 'nullable', 'integer', 'exists:pension_funds,id'],
            'custom_fund_name' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::NAME],
            'from_year' => ['sometimes', 'nullable', 'string', 'regex:'.ValidationPatterns::YEAR],
            'to_year' => ['sometimes', 'nullable', 'string', 'regex:'.ValidationPatterns::YEAR],
            'still_in_payment' => ['sometimes', 'nullable', 'boolean'],
            'estimated_credit' => ['sometimes', 'bail', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'currency' => ['sometimes', 'nullable', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'special_rights_text' => ['sometimes', 'nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],
        ];
    }

    /**
     * "To" year may not be earlier than "From" year. A year missing from the request falls back
     * to the saved entry, so sending only one of them is still checked.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['id', 'from_year', 'to_year'])) {
                    return;
                }

                $entry = PensionEntry::query()->find($this->input('id'));

                $from = $this->has('from_year') ? $this->input('from_year') : $entry?->from_year;
                $to = $this->has('to_year') ? $this->input('to_year') : $entry?->to_year;
                $stillInPayment = $this->has('still_in_payment') ? $this->boolean('still_in_payment') : (bool) $entry?->still_in_payment;

                if (! $stillInPayment && is_numeric($from) && is_numeric($to) && (int) $to < (int) $from) {
                    $validator->errors()->add('to_year', 'The "To" year cannot be earlier than the "From" year.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'from_year.regex' => 'The year must be a valid 4-digit year.',
            'to_year.regex' => 'The year must be a valid 4-digit year.',
            'custom_fund_name.regex' => 'The fund name may only contain letters, spaces, apostrophes, hyphens and periods.',
            'estimated_credit.numeric' => 'Please enter a valid amount.',
            'estimated_credit.decimal' => 'The amount may have at most 2 decimal places.',
            'estimated_credit.min' => 'The amount must be 0 or more.',
            'estimated_credit.max' => 'The amount is too large.',
            'currency.regex' => 'The currency must be a 3-letter code, e.g. ISK.',
            'special_rights_text.regex' => 'This field may not contain < or > characters.',
        ];
    }
}
