<?php

namespace Modules\AfterMyDay\Http\Requests;

use Modules\AfterMyDay\Http\Requests\Concerns\SupportsClear;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Modules\Core\Support\ValidationPatterns;

/**
 * Update a memory (multipart form-data).
 *
 * Files to add:     new_pictures[] / new_documents[]  (pictures[] / documents[], as on create, also work)
 * Files to remove:  remove_picture_ids[] / remove_document_ids[]
 *                   (also accepted: "3,5", "[3,5]" or a single id)
 *
 * Every file key may be sent with or without [] for a single file.
 */
class UpdateMemoryRequest extends FormRequest
{
    use SupportsClear;

    private const FILE_KEYS = ['new_pictures', 'pictures', 'new_documents', 'documents'];

    private const ID_KEYS = ['remove_picture_ids', 'remove_document_ids'];

    public function authorize(): bool
    {
        return true;
    }

    /** Normalize single files and id strings to arrays before validating. */
    public function validationData(): array
    {
        $data = $this->all();

        foreach (self::FILE_KEYS as $key) {
            if (($data[$key] ?? null) instanceof UploadedFile) {
                $data[$key] = [$data[$key]];
            }
        }

        foreach (self::ID_KEYS as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = self::ids($data[$key]);
            }
        }

        return $data;
    }

    public function rules(): array
    {
        $memoryId = (int) $this->input('id');

        return [
            'id' => ['required', 'integer', 'exists:memories,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'date_of_memory' => ['sometimes', 'required', 'date', 'before_or_equal:today'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],
            'location_notes' => ['sometimes', 'nullable', 'string', 'max:2000', 'regex:'.ValidationPatterns::SAFE_TEXT],

            'new_pictures' => ['sometimes', 'array'],
            // Same rule as the My Pages profile photo (avatar): jpeg/png/gif/webp, max 4 MB.
            'new_pictures.*' => ['image', 'mimes:jpeg,jpg,png,gif,webp', 'max:4096'],
            'pictures' => ['sometimes', 'array'],
            'pictures.*' => ['image', 'mimes:jpeg,jpg,png,gif,webp', 'max:4096'],
            'new_documents' => ['sometimes', 'array'],
            'new_documents.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:8192'],
            'documents' => ['sometimes', 'array'],
            'documents.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:8192'],

            // Must belong to THIS memory, so a wrong id is reported instead of silently skipped.
            'remove_picture_ids' => ['sometimes', 'array'],
            'remove_picture_ids.*' => ['integer', Rule::exists('memory_photos', 'id')->where('memory_id', $memoryId)],
            'remove_document_ids' => ['sometimes', 'array'],
            'remove_document_ids.*' => ['integer', Rule::exists('memory_documents', 'id')->where('memory_id', $memoryId)],
        ];
    }

    public function messages(): array
    {
        return [
            '*.regex' => 'This field may not contain < or > characters.',
            'name.required' => 'Please enter the name of the memory.',
            'date_of_memory.required' => 'Please enter the date of the memory.',
            'new_pictures.*.image' => 'Each picture must be a valid image file.',
            'pictures.*.image' => 'Each picture must be a valid image file.',
            'new_pictures.*.mimes' => 'Each picture must be a jpeg, jpg, png, gif or webp file.',
            'pictures.*.mimes' => 'Each picture must be a jpeg, jpg, png, gif or webp file.',
            'new_pictures.*.max' => 'Each picture may not be larger than 4 MB.',
            'pictures.*.max' => 'Each picture may not be larger than 4 MB.',
            'new_pictures.*.uploaded' => 'A picture failed to upload. It may be larger than 4 MB.',
            'pictures.*.uploaded' => 'A picture failed to upload. It may be larger than 4 MB.',
            'new_documents.*.file' => 'Each document must be a valid file.',
            'documents.*.file' => 'Each document must be a valid file.',
            'new_documents.*.mimes' => 'Each document must be a pdf, doc, docx, jpg, jpeg or png file.',
            'documents.*.mimes' => 'Each document must be a pdf, doc, docx, jpg, jpeg or png file.',
            'new_documents.*.max' => 'Each document may not be larger than 8 MB.',
            'documents.*.max' => 'Each document may not be larger than 8 MB.',
            'new_documents.*.uploaded' => 'A document failed to upload. It may be larger than 8 MB.',
            'documents.*.uploaded' => 'A document failed to upload. It may be larger than 8 MB.',
            'remove_picture_ids.*.exists' => 'Picture :input does not belong to this memory.',
            'remove_document_ids.*.exists' => 'Document :input does not belong to this memory.',
        ];
    }

    /** Readable names for any other message, instead of "pictures.0". */
    public function attributes(): array
    {
        return [
            'new_pictures.*' => 'picture',
            'pictures.*' => 'picture',
            'new_documents.*' => 'document',
            'documents.*' => 'document',
            'remove_picture_ids.*' => 'picture',
            'remove_document_ids.*' => 'document',
        ];
    }

    /** New files from both the update keys and the create keys. */
    public function newPictures(): array
    {
        $data = $this->validated();

        return [...($data['new_pictures'] ?? []), ...($data['pictures'] ?? [])];
    }

    public function newDocuments(): array
    {
        $data = $this->validated();

        return [...($data['new_documents'] ?? []), ...($data['documents'] ?? [])];
    }

    /** Accepts [3, 5], ["3,5"], "3,5", "[3,5]" or 3. */
    private static function ids(mixed $value): mixed
    {
        if (is_int($value)) {
            return [$value];
        }

        if (is_string($value)) {
            $value = trim($value);

            if (str_starts_with($value, '[')) {
                $decoded = json_decode($value, true);

                if (is_array($decoded)) {
                    return self::ids($decoded);
                }
            }

            $value = [$value];
        }

        if (! is_array($value)) {
            return $value;
        }

        return collect($value)
            ->flatMap(fn ($item) => is_string($item) ? explode(',', $item) : [$item])
            ->map(fn ($item) => is_string($item) ? trim($item) : $item)
            ->filter(fn ($item) => $item !== null && $item !== '')
            ->values()
            ->all();
    }
}
