<?php

namespace Modules\Property\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\ValidationPatterns;
use Illuminate\Validation\Validator;
use Modules\Property\Http\Requests\Concerns\NormalizesLoanFields;
use Modules\Property\Http\Requests\Concerns\NormalizesOwnership;
use Modules\Property\Http\Requests\Concerns\RequiresPropertyFields;

class StorePropertyRequest extends FormRequest
{
    use NormalizesLoanFields;
    use NormalizesOwnership {
        prepareForValidation as normalizeOwnership;
    }
    use RequiresPropertyFields;

    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkRequiredPropertyFields($validator)];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeOwnership();
        $this->normalizeLoanFields();
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'property_type_id' => ['nullable', 'integer', 'exists:property_types,id'],
            'property_type_other' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'name' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'location' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'asset_registration_number' => ['nullable', 'string', 'max:64', 'regex:'.ValidationPatterns::CODE],
            'ownership' => ['nullable', 'string', 'in:own_by_me,co_owned'],
            'co_owner_name' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::NAME],
            'co_owner_contact' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'deeds_location' => ['nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'has_will' => ['nullable', 'boolean'],

            // Loan section is optional: no format rules, only what the database needs.
            'lender' => ['nullable', 'string', 'max:255'],
            'loan_number' => ['nullable', 'string', 'max:255'],
            'loan_outstanding_balance' => ['bail', 'nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'loan_type_id' => ['nullable', 'integer', 'exists:loan_types,id'],
            'insurance_company_id' => ['nullable', 'integer', 'exists:insurance_companies,id'],
            'policy_number' => ['nullable', 'string', 'max:255'],
            'has_loan_protection' => ['nullable', 'boolean'],

            'notes_text' => ['nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],
        ];
    }

    public function messages(): array
    {
        return [
            'property_type_other.regex' => 'This field may not contain < or > characters.',
            'name.regex' => 'This field may not contain < or > characters.',
            'location.regex' => 'This field may not contain < or > characters.',
            'asset_registration_number.regex' => 'The registration number may only contain letters, digits, spaces and hyphens.',
            'co_owner_name.regex' => 'The co-owner name may only contain letters, spaces, apostrophes, hyphens and periods.',
            'co_owner_contact.regex' => 'This field may not contain < or > characters.',
            'deeds_location.regex' => 'This field may not contain < or > characters.',
            'notes_text.regex' => 'This field may not contain < or > characters.',
            'loan_outstanding_balance.numeric' => 'Please enter a valid amount.',
            'loan_outstanding_balance.min' => 'The amount must be 0 or more.',
            'loan_outstanding_balance.max' => 'The amount is too large.',
        ];
    }
}
