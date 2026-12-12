<?php

namespace Modules\AfterMyDay\Http\Requests;

use Modules\AfterMyDay\Http\Requests\Concerns\SupportsClear;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\ValidationPatterns;

class StoreMemoryRequest extends FormRequest
{
    use SupportsClear;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'date_of_memory' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'location_notes' => ['nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],

            'pictures' => ['sometimes', 'array'],
            // Same rule as the My Pages profile photo (avatar): jpeg/png/gif/webp, max 4 MB.
            'pictures.*' => ['image', 'mimes:jpeg,jpg,png,gif,webp', 'max:4096'],
            'documents' => ['sometimes', 'array'],
            'documents.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:8192'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.regex' => 'This field may not contain < or > characters.',
            'name.required' => 'Please enter the name of the memory.',
            'date_of_memory.required' => 'Please enter the date of the memory.',
            'pictures.*.image' => 'Each picture must be a valid image file.',
            'pictures.*.mimes' => 'Each picture must be a jpeg, jpg, png, gif or webp file.',
            'pictures.*.max' => 'Each picture may not be larger than 4 MB.',
            'pictures.*.uploaded' => 'A picture failed to upload. It may be larger than 4 MB.',
            'documents.*.file' => 'Each document must be a valid file.',
            'documents.*.mimes' => 'Each document must be a pdf, doc, docx, jpg, jpeg or png file.',
            'documents.*.max' => 'Each document may not be larger than 8 MB.',
            'documents.*.uploaded' => 'A document failed to upload. It may be larger than 8 MB.',
        ];
    }

    /** Readable names for any other message, instead of "pictures.0". */
    public function attributes(): array
    {
        return [
            'pictures.*' => 'picture',
            'documents.*' => 'document',
        ];
    }
}
