<?php

namespace Modules\Property\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\ValidationPatterns;
use Illuminate\Validation\Validator;
use Modules\Property\Http\Requests\Concerns\NormalizesOwnership;
use Modules\Property\Http\Requests\Concerns\RequiresPropertyFields;

class StorePropertyRequest extends FormRequest
{
    use NormalizesOwnership;
    use RequiresPropertyFields;

    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkRequiredPropertyFields($validator)];
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'property_type_id' => ['nullable', 'integer', 'exists:property_types,id'],
            'name' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'location' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'asset_registration_number' => ['nullable', 'string', 'max:64', 'regex:'.ValidationPatterns::CODE],
            'ownership' => ['nullable', 'string', 'in:own_by_me,co_owned'],
            'co_owner_name' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::NAME],
            'co_owner_contact' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'deeds_location' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'has_will' => ['nullable', 'boolean'],

            'lender' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::ORG_NAME],
            'loan_number' => ['nullable', 'string', 'max:64', 'regex:'.ValidationPatterns::CODE],
            'loan_outstanding_balance' => ['bail', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'loan_type_id' => ['nullable', 'integer', 'exists:loan_types,id'],
            'insurance_company_id' => ['nullable', 'integer', 'exists:insurance_companies,id'],
            'policy_number' => ['nullable', 'string', 'max:64', 'regex:'.ValidationPatterns::CODE],
            'has_loan_protection' => ['nullable', 'boolean'],

            'notes_text' => ['nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'This field may not contain < or > characters.',
            'location.regex' => 'This field may not contain < or > characters.',
            'asset_registration_number.regex' => 'The registration number may only contain letters, digits, spaces and hyphens.',
            'co_owner_name.regex' => 'The co-owner name may only contain letters, spaces, apostrophes, hyphens and periods.',
            'co_owner_contact.regex' => 'This field may not contain < or > characters.',
            'deeds_location.regex' => 'This field may not contain < or > characters.',
            'lender.regex' => 'The lender may only contain letters, digits, spaces, periods, commas, ampersands, apostrophes and hyphens.',
            'loan_number.regex' => 'The loan number may only contain letters, digits, spaces and hyphens.',
            'policy_number.regex' => 'The policy number may only contain letters, digits, spaces and hyphens.',
            'notes_text.regex' => 'This field may not contain < or > characters.',
            'loan_outstanding_balance.numeric' => 'Please enter a valid amount.',
            'loan_outstanding_balance.decimal' => 'The amount may have at most 2 decimal places.',
            'loan_outstanding_balance.min' => 'The amount must be 0 or more.',
            'loan_outstanding_balance.max' => 'The amount is too large.',
        ];
    }
}
