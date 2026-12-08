<?php

namespace Modules\AfterMyDay\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadDeathNoticePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Same rule as the My Pages profile photo (avatar): jpeg/png/gif/webp, max 4 MB.
            'photo' => ['required', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.max' => 'The photo may not be larger than 4 MB.',
            'photo.mimes' => 'The photo must be a jpeg, jpg, png, gif or webp file.',
        ];
    }
}
