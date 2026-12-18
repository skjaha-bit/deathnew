<?php

namespace Modules\UserSubscriptions\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Modules\Core\Http\Controllers\Admin\Concerns\ManagesSimpleLookup;
use Modules\UserSubscriptions\Models\SubscriptionType;

class SubscriptionTypeController extends Controller
{
    use ManagesSimpleLookup;

    protected string $model = SubscriptionType::class;

    protected string $viewPrefix = 'usersubscriptions::admin.subscription-types.index';

    protected string $routeName = 'admin.subscription-types';

    protected array $extraFields = [
        'name_is' => ['nullable', 'string', 'max:255'],
    ];

    protected array $extraColumns = [
        'name_is' => 'Name (Icelandic)',
    ];
}
