<?php

namespace Modules\Cms\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Cms\Models\CmsContent;
use Modules\Cms\Support\HtmlSanitizer;
use Modules\Core\Models\Language;

class CmsContentController extends Controller
{
    public const TYPES = ['page', 'help_panel', 'faq', 'education_article'];

    public function index(Request $request)
    {
        $items = CmsContent::query()
            ->when($request->filled('search'), fn ($q) => $q->where('module_key', 'like', '%'.$request->query('search').'%'))
            ->when($request->filled('module_key'), fn ($q) => $q->where('module_key', $request->query('module_key')))
            ->orderBy('module_key')
            ->orderBy('type')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $languages = Language::query()->where('is_active', true)->orderByDesc('is_default')->get();

        return view('cms::admin.cms-contents.index', [
            'items' => $items,
            'moduleOptions' => $this->moduleOptions(),
            'selectedModule' => $request->query('module_key'),
            'languages' => $languages,
            'types' => self::TYPES,
        ]);
    }

    /**
     * One option per module key for the filter dropdown, labelled with its title: the help
     * panel's English title when there is one (e.g. "Good to know"), else its first entry's.
     *
     * @return array<string, string> module_key => label
     */
    protected function moduleOptions(): array
    {
        return CmsContent::query()
            ->whereNotNull('module_key')
            ->orderByRaw("type = 'help_panel' DESC")
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['module_key', 'type', 'title'])
            ->groupBy('module_key')
            ->map(fn ($group) => $group->first()->localized('title', 'en') ?: $group->first()->module_key)
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->all();
    }

    protected function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:'.implode(',', self::TYPES)],
            'module_key' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9_\-]+$/i'],
            'title' => ['required', 'array'],
            'title.en' => ['required', 'string', 'max:255'],
            'title.*' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'array'],
            'body.en' => ['required', 'string'],
            'body.*' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Body comes from the rich text editor: clean it to the allowed tags, and turn an
     * empty editor ("<p><br></p>") into null so the required English body is enforced.
     */
    protected function prepareBody(Request $request): void
    {
        if (! is_array($request->input('body'))) {
            return;
        }

        $body = [];
        foreach ($request->input('body') as $locale => $html) {
            $html = is_string($html) ? HtmlSanitizer::clean($html) : $html;
            $body[$locale] = is_string($html) && HtmlSanitizer::isBlank($html) ? null : $html;
        }

        $request->merge(['body' => $body]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->prepareBody($request);
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active', true);

        $item = CmsContent::query()->create($data);

        return response()->json(['res' => true, 'msg' => 'Created successfully.', 'item' => $item]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $item = CmsContent::query()->findOrFail($id);
        $this->prepareBody($request);
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active', $item->is_active);

        $item->update($data);

        return response()->json(['res' => true, 'msg' => 'Updated successfully.', 'item' => $item]);
    }

    public function toggleActive(int $id): JsonResponse
    {
        $item = CmsContent::query()->findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);

        return response()->json(['res' => true, 'msg' => $item->is_active ? 'Activated.' : 'Deactivated.', 'is_active' => $item->is_active]);
    }

    public function destroy(int $id): JsonResponse
    {
        CmsContent::query()->findOrFail($id)->delete();

        return response()->json(['res' => true, 'msg' => 'Deleted successfully.']);
    }
}
