<?php

namespace Modules\AfterMyDay\Http\Requests;

use Modules\AfterMyDay\Http\Requests\Concerns\SupportsClear;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\AfterMyDay\Models\DeathNotice;
use Modules\Core\Support\ValidationPatterns;

class UpdateDeathNoticeRequest extends FormRequest
{
    use SupportsClear;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * With "Yes, please" a picture is needed: a new upload, or one already stored
     * (it may have come from the separate photo upload) that is not being removed.
     */
    protected function photoIsRequired(): bool
    {
        if ($this->input('preference') !== 'yes') {
            return false;
        }

        if ($this->boolean('remove_photo')) {
            return true;
        }

        $notice = DeathNotice::query()->where('user_id', $this->user()->id)->first();

        return empty($notice?->photo_path);
    }

    public function rules(): array
    {
        // Required only when "Yes, please" is chosen.
        $requiredIfYes = 'required_if:preference,yes';

        return [
            'preference' => ['required', 'string', 'in:yes,no,relatives_choose'],
            'obituary_media_preference' => [$requiredIfYes, 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'symbol' => [$requiredIfYes, 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::CODE],
            // Same rule as the My Pages profile photo (avatar): jpeg/png/gif/webp, max 4 MB.
            'photo' => [Rule::requiredIf(fn () => $this->photoIsRequired()), 'nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:4096'],
            'remove_photo' => ['sometimes', 'boolean'],
            'full_name' => [$requiredIfYes, 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::NAME],
            'introduction' => ['sometimes', 'nullable', 'string', 'max:160', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'job_title' => [$requiredIfYes, 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'home_address' => [$requiredIfYes, 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'date_of_birth' => [$requiredIfYes, 'nullable', 'date', 'before:today'],
            'body_text' => ['sometimes', 'nullable', 'string', 'max:380', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'alignment' => ['sometimes', 'nullable', 'string', 'in:left,right,center'],
            'layout' => ['sometimes', 'nullable', 'string', 'in:single,two_column'],
            'notice_image' => ['sometimes', 'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:8192'],

            'relatives' => ['sometimes', 'nullable', 'array'],
            'relatives.*.name' => ['required_with:relatives', 'string', 'max:255', 'regex:'.ValidationPatterns::NAME],
            'relatives.*.column_position' => ['nullable', 'integer', 'in:1,2'],
            'relatives.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'preference.required' => 'Please choose whether you want a death notice.',
            'obituary_media_preference.required_if' => 'Please enter where your obituary should appear.',
            'symbol.required_if' => 'Please select a religion symbol.',
            'photo.required' => 'Please upload a picture.',
            'full_name.required_if' => 'Please enter the full name.',
            'job_title.required_if' => 'Please enter the job title.',
            'home_address.required_if' => 'Please enter the home address.',
            'date_of_birth.required_if' => 'Please enter the date of birth.',
            'photo.max' => 'The photo may not be larger than 4 MB.',
            'photo.mimes' => 'The photo must be a jpeg, jpg, png, gif or webp file.',
            'full_name.regex' => 'The name may only contain letters, spaces, apostrophes, hyphens and periods.',
            'relatives.*.name.regex' => 'The name may only contain letters, spaces, apostrophes, hyphens and periods.',
            // Last: Laravel uses the first matching key, so this wildcard must not shadow the ones above.
            '*.regex' => 'This field may not contain < or > characters.',
        ];
    }
}
