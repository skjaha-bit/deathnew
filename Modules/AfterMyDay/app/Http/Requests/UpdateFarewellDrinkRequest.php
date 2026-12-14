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
            'preference' => ['required', 'string', 'in:yes_please,no_thank_you,relatives_choose,other_wishes'],
            // Location, guests, catering and arrangement: required only for "Yes, please".
            'location' => $this->conditionalText('required_if:preference,yes_please'),
            'guests' => $this->conditionalText('required_if:preference,yes_please'),
            'catering' => $this->conditionalText('required_if:preference,yes_please'),
            'arrangement' => $this->conditionalText('required_if:preference,yes_please'),
            // Reason/comments: required only for "No, thank you".
            'comments' => $this->conditionalText('required_if:preference,no_thank_you'),
            // Your wishes: required only for "Other wishes". "Relatives choose" requires nothing.
            'other_wishes' => $this->conditionalText('required_if:preference,other_wishes'),
        ];
    }

    public function messages(): array
    {
        return [
            '*.regex' => 'This field may not contain < or > characters.',
            'preference.required' => 'Please choose whether you want a farewell drink.',
            'location.required_if' => 'Please enter a location.',
            'guests.required_if' => 'Please enter the guests.',
            'catering.required_if' => 'Please enter the catering.',
            'arrangement.required_if' => 'Please enter the arrangement.',
            'comments.required_if' => 'Please enter your reason and comments.',
            'other_wishes.required_if' => 'Please enter your wishes.',
        ];
    }
}
