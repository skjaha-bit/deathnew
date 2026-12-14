<?php

namespace Modules\Cms\Http\Services;

use Illuminate\Support\Collection;
use Modules\Cms\Models\Banner;
use Modules\Cms\Models\CmsContent;

class CmsService
{
    /**
     * Active banners currently within their display window, ordered for display.
     */
    public function activeForDisplay(): Collection
    {
        return Banner::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->orderBy('sort_order')
            ->get();
    }

    /** Locales returned by listForModule(). */
    public const LOCALES = ['en', 'is'];

    /**
     * Active CMS contents of one module, optionally of one type, ordered by type then
     * sort order, with title and body in every locale (null where missing).
     */
    public function listForModule(string $moduleKey, ?string $type = null): array
    {
        $translations = fn (?array $values) => collect(self::LOCALES)
            ->mapWithKeys(fn ($locale) => [$locale => $values[$locale] ?? null])
            ->all();

        return CmsContent::query()
            ->where('module_key', $moduleKey)
            ->where('is_active', true)
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderBy('type')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (CmsContent $c) => [
                'id' => $c->id,
                'type' => $c->type,
                'module_key' => $c->module_key,
                'title' => $translations($c->title),
                'body' => $translations($c->body),
                'sort_order' => $c->sort_order,
                'updated_at' => $c->updated_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * List active CMS contents of a given type, optionally scoped to a
     * module, translated into the requested locale.
     */
    public function list(string $type, ?string $moduleKey, string $locale): array
    {
        $contents = CmsContent::where('type', $type)
            ->where('is_active', true)
            ->when($moduleKey, fn ($q) => $q->where('module_key', $moduleKey))
            ->orderBy('sort_order')
            ->get();

        return $contents->map(fn (CmsContent $c) => [
            'id' => $c->id,
            'module_key' => $c->module_key,
            'title' => $c->localized('title', $locale),
            'body' => $c->localized('body', $locale),
        ])->all();
    }
}
