<?php

namespace Modules\InheritanceMatters\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\Kennitala;
use Modules\Core\Support\ValidationPatterns;
use Modules\InheritanceMatters\Models\InheritanceMatterAgent;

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

        $this->merge(['agents' => $this->restoreMaskedSocialSecurityNumbers($agents)]);
    }

    /**
     * The page shows agents' SSNs as XXXXXX-1234 and sends them back that way. Agents are
     * re-created on every save, so put back the saved SSN: the same agent id first, otherwise
     * a saved agent with the same masked value. A masked value that matches nothing is left
     * as is and fails validation, asking the user to type the full number.
     */
    private function restoreMaskedSocialSecurityNumbers(array $agents): array
    {
        $saved = InheritanceMatterAgent::query()
            ->whereHas('inheritanceMatter', fn ($q) => $q->where('user_id', $this->user()->id))
            ->get(['id', 'social_security_number']);

        $unused = $saved->keyBy('id');

        foreach ($agents as $index => $agent) {
            if (! is_array($agent) || ! Kennitala::isMasked($agent['social_security_number'] ?? null)) {
                continue;
            }

            $masked = Kennitala::mask($agent['social_security_number']);
            $match = $unused->get((int) ($agent['id'] ?? 0));

            if (! $match || Kennitala::mask($match->social_security_number) !== $masked) {
                $match = $unused->first(fn ($a) => Kennitala::mask($a->social_security_number) === $masked);
            }

            if ($match) {
                $agents[$index]['social_security_number'] = $match->social_security_number;
                $unused->forget($match->id);
            }
        }

        return $agents;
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
