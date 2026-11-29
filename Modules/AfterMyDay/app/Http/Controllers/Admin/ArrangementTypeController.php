<?php

namespace Modules\AfterMyDay\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Modules\AfterMyDay\Models\ArrangementType;
use Modules\Core\Http\Controllers\Admin\Concerns\ManagesSimpleLookup;

class ArrangementTypeController extends Controller
{
    use ManagesSimpleLookup;

    protected string $model = ArrangementType::class;

    protected string $viewPrefix = 'aftermyday::admin.arrangement-types.index';

    protected array $extraFields = [
        'name_is' => ['nullable', 'string', 'max:255'],
    ];

    protected array $extraColumns = [
        'name_is' => 'Name (Icelandic)',
    ];

    protected string $routeName = 'admin.arrangement-types';
}
