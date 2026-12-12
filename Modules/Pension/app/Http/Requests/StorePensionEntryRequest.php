<?php

namespace Modules\Pension\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\ValidationPatterns;

class StorePensionEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pension_fund_id' => ['nullable', 'required_without:custom_fund_name', 'integer', 'exists:pension_funds,id'],
            'custom_fund_name' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::NAME],
            'category' => ['required', 'string', 'in:private,obligatory'],
            'from_year' => ['required', 'string', 'regex:'.ValidationPatterns::YEAR],
            'to_year' => ['nullable', 'required_unless:still_in_payment,true,1', 'string', 'regex:'.ValidationPatterns::YEAR, function (string $attribute, mixed $value, \Closure $fail) {
                $from = $this->input('from_year');

                if (! $this->boolean('still_in_payment') && is_numeric($from) && is_numeric($value) && (int) $value < (int) $from) {
                    $fail('The "To" year cannot be earlier than the "From" year.');
                }
            }],
            'still_in_payment' => ['nullable', 'boolean'],
            'estimated_credit' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'currency' => ['required', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'special_rights_text' => ['nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],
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
            'pension_fund_id.required_without' => 'Please select a pension fund.',
            'from_year.required' => 'Please enter the "From" year.',
            'to_year.required_unless' => 'Please enter the "To" year.',
            'estimated_credit.required' => 'Please enter the estimated credit.',
            'currency.required' => 'Please select a currency.',
            'special_rights_text.regex' => 'This field may not contain < or > characters.',
        ];
    }
}
