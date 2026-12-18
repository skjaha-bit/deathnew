<?php

namespace Modules\Property\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Modules\Core\Http\Controllers\Admin\Concerns\ManagesSimpleLookup;
use Modules\Property\Models\PropertyType;

class PropertyTypeController extends Controller
{
    use ManagesSimpleLookup;

    protected string $model = PropertyType::class;

    protected string $viewPrefix = 'property::admin.property-types.index';

    protected string $routeName = 'admin.property-types';

    protected array $extraFields = [
        'name_is' => ['nullable', 'string', 'max:255'],
        'sort_order' => ['nullable', 'integer', 'min:0'],
    ];

    protected array $extraColumns = [
        'name_is' => 'Name (Icelandic)',
        'sort_order' => 'Sort Order',
    ];

    protected bool $sortable = true;
}
