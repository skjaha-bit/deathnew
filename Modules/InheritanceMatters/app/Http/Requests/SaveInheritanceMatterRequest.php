<?php

namespace Modules\InheritanceMatters\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\ValidationPatterns;

class SaveInheritanceMatterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** clear=1 (or true): wipe the whole page; the other fields are ignored. */
    public function isClear(): bool
    {
        return $this->boolean('clear');
    }

    /**
     * Agent rows left completely blank are dropped, so the page can be saved empty.
     * An agent with any field filled in must have all of them.
     */
    protected function prepareForValidation(): void
    {
        if ($this->isClear()) {
            return;
        }

        // The page saves the whole form; when every agent is blank it leaves `agents` out
        // entirely, which must clear the saved agents rather than keep them.
        if (! $this->has('agents')) {
            $this->merge(['agents' => []]);
        }

        // Multipart clients may send agents as a JSON string.
        if (is_string($this->input('agents'))) {
            $decoded = json_decode($this->input('agents'), true);

            if (is_array($decoded)) {
                $this->merge(['agents' => $decoded]);
            }
        }

        if (! is_array($this->input('agents'))) {
            return;
        }

        $fields = ['name', 'phone', 'email', 'social_security_number', 'address'];

        $agents = array_values(array_filter($this->input('agents'), function ($agent) use ($fields) {
            if (! is_array($agent)) {
                return true;
            }

            foreach ($fields as $field) {
                if (filled($agent[$field] ?? null)) {
                    return true;
                }
            }

            return false;
        }));

        $this->merge(['agents' => $agents]);
    }

    public function rules(): array
    {
        if ($this->isClear()) {
            return ['clear' => ['boolean']];
        }

        return [
            'will_exists' => ['sometimes', 'nullable', 'boolean'],
            'will_location' => ['sometimes', 'nullable', 'string', 'max:500', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'will_file' => ['sometimes', 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],

            'agents' => ['sometimes', 'nullable', 'array'],
            'agents.*.name' => ['required', 'string', 'max:255', 'regex:'.ValidationPatterns::NAME],
            'agents.*.phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]{4,20}$/'],
            'agents.*.email' => ['required', 'string', 'email:rfc,filter', 'max:255'],
            'agents.*.social_security_number' => ['required', 'string', 'regex:'.ValidationPatterns::KENNITALA],
            'agents.*.address' => ['required', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
        ];
    }

    public function messages(): array
    {
        return [
            '*.regex' => 'This field may not contain < or > characters.',
            'agents.*.name.regex' => 'The name may only contain letters, spaces, apostrophes, hyphens and periods.',
            'agents.*.phone.regex' => 'The phone number format is invalid.',
            'agents.*.social_security_number.regex' => 'The social security number must be a valid kennitala.',
            'agents.*.name.required' => 'Please enter the executor\'s name.',
            'agents.*.phone.required' => 'Please enter the agent\'s phone number.',
            'agents.*.email.required' => 'Please enter the agent\'s email address.',
            'agents.*.social_security_number.required' => 'Please enter the social security number.',
            'agents.*.address.required' => 'Please enter the agent\'s address.',
        ];
    }
}
