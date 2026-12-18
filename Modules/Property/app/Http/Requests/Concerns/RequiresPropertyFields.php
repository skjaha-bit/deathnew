<?php

namespace Modules\Property\Http\Requests\Concerns;

use Illuminate\Validation\Validator;
use Modules\Property\Models\PropertyType;

/**
 * Every property field is required except notes_text and the optional loan section; the co-owner fields only when the
 * property is co-owned, and property_type_other only when the property type is "Other". Fields missing from the request fall back to the saved values,
 * so a partial update is checked against what is already stored.
 */
trait RequiresPropertyFields
{
    /** Field => message shown when it is empty. */
    private const REQUIRED_FIELDS = [
        'property_type_id' => 'Please select a property type.',
        'name' => 'Please enter a name for the property.',
        'location' => 'Please enter the location.',
        'asset_registration_number' => 'Please enter the asset registration number.',
        'ownership' => 'Please select the ownership.',
        'deeds_location' => 'Please enter where the deeds are kept.',
        'has_will' => 'Please answer whether there is a will.',
    ];

    private const CO_OWNER_FIELDS = [
        'co_owner_name' => 'Please enter the co-owner name.',
        'co_owner_contact' => 'Please enter the co-owner contact.',
    ];

    private const OTHER_TYPE_FIELDS = [
        'property_type_other' => 'Please enter the property type.',
    ];

    /**
     * @param  array<string, mixed>  $saved  values already stored (empty when adding)
     */
    protected function checkRequiredPropertyFields(Validator $validator, array $saved = []): void
    {
        $value = fn (string $key) => $this->has($key) ? $this->input($key) : ($saved[$key] ?? null);
        $filled = fn (mixed $v) => $v !== null && (! is_string($v) || trim($v) !== '');

        $required = self::REQUIRED_FIELDS;

        if ($value('ownership') === 'co_owned') {
            $required += self::CO_OWNER_FIELDS;
        }

        if (! $validator->errors()->has('property_type_id') && PropertyType::isOther($value('property_type_id'))) {
            $required += self::OTHER_TYPE_FIELDS;
        }

        foreach ($required as $key => $message) {
            if (! $validator->errors()->has($key) && ! $filled($value($key))) {
                $validator->errors()->add($key, $message);
            }
        }
    }
}
