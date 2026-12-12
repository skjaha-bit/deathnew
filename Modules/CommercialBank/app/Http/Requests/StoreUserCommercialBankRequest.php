<?php

namespace Modules\CommercialBank\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Modules\CommercialBank\Models\Bank;
use Modules\Core\Support\ValidationPatterns;

class StoreUserCommercialBankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** The app may send swift as a number; store it as text, trimmed. */
    protected function prepareForValidation(): void
    {
        if (is_int($this->swift) || is_string($this->swift)) {
            $this->merge(['swift' => trim((string) $this->swift)]);
        }
    }

    public function rules(): array
    {
        return [
            'bank_id' => ['required', 'exists:banks,id'],
            'swift' => ['nullable', 'required_if:bank_id,'.Bank::SWIFT_REQUIRED_ID, 'string', 'max:34', 'regex:/^[A-Za-z0-9]+$/'],
            'loan_type_id' => ['nullable', 'exists:loan_types,id'],
            'bank_vault' => ['nullable', 'boolean'],
            'notes_text' => ['nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],

            'accounts' => ['required', 'array', 'min:1'],
            'accounts.*.account_type_id' => ['required', 'exists:account_types,id'],
            'accounts.*.account_number' => ['required', 'string', 'max:64', 'regex:'.ValidationPatterns::CODE],
            'accounts.*.swift_iban' => ['nullable', 'string', 'max:34', 'regex:/^[A-Za-z0-9]{5,34}$/'],
            'accounts.*.is_joint' => ['nullable', 'boolean'],
            'accounts.*.joint_holder_name' => ['nullable', 'required_if_accepted:accounts.*.is_joint', 'string', 'max:255', 'regex:'.ValidationPatterns::NAME],

            'bonds' => ['nullable', 'array'],
            'bonds.*.bond_type_id' => ['nullable', 'exists:bond_types,id'],

            'funds' => ['nullable', 'array'],
            'funds.*.fund_type_id' => ['nullable', 'exists:fund_types,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'bank_id.required' => 'Please select your bank.',
            'accounts.required' => 'Please add at least one account.',
            'accounts.min' => 'Please add at least one account.',
            'accounts.*.account_type_id.required' => 'Please select the account type.',
            'accounts.*.account_number.required' => 'Please enter the account number.',
            'swift.required_if' => 'Enter the SWIFT code for this bank.',
            'swift.regex' => 'SWIFT code may only contain letters and digits.',
            'accounts.*.swift_iban.regex' => 'SWIFT/IBAN must be 5-34 letters or digits, no spaces or symbols.',
            'accounts.*.joint_holder_name.required_if_accepted' => 'Enter the joint account holder’s name.',
            'accounts.*.joint_holder_name.regex' => 'The joint account holder’s name may only contain letters, spaces, dots, apostrophes and hyphens.',
            'notes_text.regex' => 'This field may not contain < or > characters.',
        ];
    }

    /** Always answer with JSON, never a redirect, whatever Accept header the client sends. */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => $validator->errors()->first(),
            'errors' => $validator->errors(),
        ], 422));
    }
}
