<?php

namespace Modules\Auth\Http\Requests;

/**
 * Same fields and electronic-ID token as customer registration; the
 * beneficiary "check and confirm your information" screen has no terms
 * checkbox, so terms_accepted is optional here.
 */
class BeneficiaryRegisterRequest extends RegisterRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['terms_accepted'] = ['sometimes', 'accepted'];

        return $rules;
    }
}
