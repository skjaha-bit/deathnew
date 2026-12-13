<?php

namespace Modules\Relatives\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\Kennitala;
use Modules\Core\Support\ValidationPatterns;
use Modules\Relatives\Models\Relative;

class LookupRelativeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * When editing a member, the form holds the masked XXXXXX-1234 from the list. Swap in the
     * stored kennitala of that member (only the user's own) so the lookup can still run.
     */
    protected function prepareForValidation(): void
    {
        if (! Kennitala::isMasked($this->kennitala) || ! $this->filled('relative_id')) {
            return;
        }

        $stored = Relative::query()
            ->where('user_id', $this->user()->id)
            ->whereKey((int) $this->input('relative_id'))
            ->value('kennitala');

        if ($stored && Kennitala::mask($stored) === Kennitala::mask($this->kennitala)) {
            $this->merge(['kennitala' => $stored]);
        }
    }

    public function rules(): array
    {
        return [
            'kennitala' => ['required', 'string', 'regex:'.ValidationPatterns::KENNITALA],
            // When editing a member, pass its id so its own kennitala is not reported as a duplicate.
            'relative_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'kennitala.regex' => 'The ID number must be a valid kennitala, e.g. 010190-1234.',
        ];
    }
}
