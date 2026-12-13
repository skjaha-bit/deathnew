<?php

namespace Modules\AfterMyDay\Http\Requests;

use Modules\AfterMyDay\Http\Requests\Concerns\SupportsClear;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\ValidationPatterns;

class UpdateFarewellDrinkRequest extends FormRequest
{
    use SupportsClear;

    public function authorize(): bool
    {
        return true;
    }

    protected function safeText(int $max = 2000): array
    {
        return ['sometimes', 'nullable', 'string', "max:{$max}", 'regex:'.ValidationPatterns::SAFE_TEXT];
    }

    /**
     * Text that is required only under a condition (e.g. 'required_if:preference,yes_please').
     */
    protected function conditionalText(string $requiredRule, int $max = 2000): array
    {
        return [$requiredRule, 'nullable', 'string', "max:{$max}", 'regex:'.ValidationPatterns::SAFE_TEXT];
    }

    public function rules(): array
    {
        return [
            'preference' => ['sometimes', 'nullable', 'string', 'in:yes_please,no_thank_you,relatives_choose,other_wishes'],
            // Location and guests: required whenever a preference is chosen.
            'location' => $this->conditionalText('required_with:preference'),
            'guests' => $this->conditionalText('required_with:preference'),
            // Catering and arrangement: required only for "Yes, please".
            'catering' => $this->conditionalText('required_if:preference,yes_please'),
            'arrangement' => $this->conditionalText('required_if:preference,yes_please'),
            'comments' => $this->safeText(),
            'other_wishes' => $this->safeText(),
        ];
    }

    public function messages(): array
    {
        return [
            '*.regex' => 'This field may not contain < or > characters.',
            'location.required' => 'Please enter a location.',
            'guests.required' => 'Please enter the guests.',
            'catering.required' => 'Please enter the catering.',
            'arrangement.required' => 'Please enter the arrangement.',
        ];
    }
}
