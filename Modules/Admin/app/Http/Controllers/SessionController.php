<?php

namespace Modules\Admin\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

/**
 * Endpoints for the admin layout's session script. The real work (activity
 * tracking, tab-closed logout) happens in AdminSessionTimeout middleware.
 */
class SessionController extends Controller
{
    public function ping(): Response
    {
        return response()->noContent();
    }

    public function closing(): Response
    {
        return response()->noContent();
    }
}
