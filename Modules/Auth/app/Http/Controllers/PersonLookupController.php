<?php

namespace Modules\Auth\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\Auth\Exceptions\NationalRegistryUnavailableException;
use Modules\Auth\Http\Requests\PersonLookupRequest;
use Modules\Auth\Http\Services\PersonLookupService;
use Modules\Core\Support\Kennitala;
use Modules\Core\Traits\ApiResponse;

class PersonLookupController extends Controller
{
    use ApiResponse;

    public function __construct(protected PersonLookupService $lookup) {}

    /** Everything Taktikal knows about a kennitala in one response, deceased or not. */
    public function show(PersonLookupRequest $request)
    {
        try {
            $result = $this->lookup->lookup($request->validated('kennitala'));
        } catch (NationalRegistryUnavailableException $e) {
            return $this->error($e->getMessage(), 503);
        }

        if (! $result['valid']) {
            return $this->error('Kennitala (SSN) is not valid.', 422);
        }

        $person = $result['person'];
        // The partner is a third party, so their kennitala is masked.
        $person['partner_kennitala'] = Kennitala::mask($person['partner_kennitala'] ?? null);

        return $this->success($person);
    }
}
