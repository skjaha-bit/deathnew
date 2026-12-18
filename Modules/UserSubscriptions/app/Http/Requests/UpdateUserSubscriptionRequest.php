<?php

namespace Modules\UserSubscriptions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\ValidationPatterns;

class UpdateUserSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:user_subscriptions,id'],
            'subscription_type_id' => ['sometimes', 'required', 'integer', 'exists:subscription_types,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255', 'regex:'.ValidationPatterns::ORG_NAME],
            'associated_email' => ['sometimes', 'required', 'string', 'email:rfc,filter', 'max:255'],
            'billing_cycle' => ['sometimes', 'nullable', 'string', 'in:monthly,annual'],
            'amount' => ['bail', 'sometimes', 'required', 'numeric', 'integer', 'min:0', 'max:9999999999999'],
            'power_of_attorney_termination' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'The subscription name may only contain letters, digits, spaces, periods, commas, ampersands, apostrophes, parentheses, slashes and hyphens.',
            'subscription_type_id.required' => 'Please select the type of subscription.',
            'associated_email.required' => 'Please enter the associated email.',
            'amount.required' => 'Please enter a valid amount.',
            'amount.numeric' => 'The amount must be a valid price (numbers only).',
            'amount.integer' => 'Please enter a whole number without decimals.',
        ];
    }
}
