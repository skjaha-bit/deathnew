<?php

namespace Modules\Auth\Http\Requests;

/**
 * A beneficiary editing their own account. The kennitala (SSN) is the
 * electronic-ID-verified identity their access is matched on, so it is
 * shown but cannot be changed here.
 */
class BeneficiaryProfileRequest extends UpdateProfileRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['kennitala']);

        return $rules;
    }
}
