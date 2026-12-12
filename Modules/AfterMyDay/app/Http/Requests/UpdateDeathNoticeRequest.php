<?php

namespace Modules\AfterMyDay\Http\Requests;

use Modules\AfterMyDay\Http\Requests\Concerns\SupportsClear;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\ValidationPatterns;

class UpdateDeathNoticeRequest extends FormRequest
{
    use SupportsClear;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'preference' => ['sometimes', 'nullable', 'string', 'in:yes,no,relatives_choose'],
            'obituary_media_preference' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'symbol' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::CODE],
            // Same rule as the My Pages profile photo (avatar): jpeg/png/gif/webp, max 4 MB.
            'photo' => ['sometimes', 'nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:4096'],
            'remove_photo' => ['sometimes', 'boolean'],
            'full_name' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::NAME],
            'introduction' => ['sometimes', 'nullable', 'string', 'max:160', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'job_title' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'home_address' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'date_of_birth' => ['sometimes', 'nullable', 'date', 'before:today'],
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
            '*.regex' => 'This field may not contain < or > characters.',
            'photo.max' => 'The photo may not be larger than 4 MB.',
            'photo.mimes' => 'The photo must be a jpeg, jpg, png, gif or webp file.',
            'full_name.regex' => 'The name may only contain letters, spaces, apostrophes, hyphens and periods.',
            'relatives.*.name.regex' => 'The name may only contain letters, spaces, apostrophes, hyphens and periods.',
        ];
    }
}
