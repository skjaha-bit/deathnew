<?php

namespace Modules\Overview\Http\Services;

use Illuminate\Support\Str;
use Modules\AfterMyDay\Models\DeathNotice;
use Modules\AfterMyDay\Models\FarewellDrink;
use Modules\AfterMyDay\Models\Funeral;
use Modules\AfterMyDay\Models\LifetimeAchievement;
use Modules\AfterMyDay\Models\Memory;
use Modules\CommercialBank\Models\UserCommercialBank;
use Modules\InheritanceMatters\Models\InheritanceMatter;
use Modules\Insurance\Models\InsurancePolicy;
use Modules\Pension\Models\PensionEntry;
use Modules\Property\Models\Property;
use Modules\Relatives\Models\Pet;
use Modules\Relatives\Models\Relative;
use Modules\Relatives\Models\Workplace;
use Modules\Subscription\Models\Subscription;
use Modules\TradeUnion\Models\UserTradeUnion;
use Modules\UserSubscriptions\Models\UserSubscription;

class OverviewService
{
    /**
     * The app's Overview dashboard. The percentage counts all 16 sections of the
     * navigation (the same numbers the admin sees), not just a few modules.
     *
     * `modules` keeps its original keys for older clients; `groups` has the full breakdown.
     */
    public function getDashboard(int $userId): array
    {
        $completion = $this->getSectionCompletion($userId);

        $section = [];
        foreach ($completion['groups'] as $group) {
            $section += $group['sections'];
        }

        $modules = [
            'relatives' => $section['My People'],
            'trade_union' => $section['Union'],
            'commercial_bank' => $section['Commercial Bank'],
            'pension' => $section['Obligatory Savings'] || $section['Private Savings'],
            'insurance' => $section['Insurance'],
            'funeral' => $section['Funeral'],
            'death_notice' => $section['Death Notice'],
        ];

        $groups = array_map(fn (array $group) => [
            'key' => Str::slug($group['label'], '_'),
            'label' => $group['label'],
            'completed_count' => $group['completed'],
            'total_count' => $group['total'],
            'sections' => array_map(
                fn (string $label, bool $completed) => ['key' => Str::slug($label, '_'), 'label' => $label, 'completed' => $completed],
                array_keys($group['sections']),
                $group['sections'],
            ),
        ], $completion['groups']);

        $subscription = Subscription::query()->where('user_id', $userId)->first();

        return [
            'modules' => $modules,
            'groups' => $groups,
            'completion_percent' => $completion['completion_percent'],
            'completed_count' => $completion['completed_count'],
            'total_count' => $completion['total_count'],
            'subscription' => $subscription ? [
                'subscription_plan_id' => $subscription->subscription_plan_id,
                'status' => $subscription->status,
            ] : null,
        ];
    }

    /**
     * Profile completion grouped the same way as the app's navigation:
     * each parent (Relatives, Finance, Pension, After My Day) with its
     * sub-sections, and whether the user has added anything to each.
     */
    public function getSectionCompletion(int $userId): array
    {
        $has = fn (string $model) => $model::query()->where('user_id', $userId)->exists();
        $filled = fn (string $section) => $this->singlePageFilled($section, $userId);
        $hasPension = fn (string $category) => PensionEntry::query()
            ->where('user_id', $userId)->where('category', $category)->exists();

        $groups = [
            ['label' => 'Relatives', 'icon' => 'bi-people', 'sections' => [
                'My People' => $has(Relative::class),
                'The Workplace' => $has(Workplace::class),
                'My Pets' => $has(Pet::class),
            ]],
            ['label' => 'Finance', 'icon' => 'bi-briefcase', 'sections' => [
                'Commercial Bank' => $has(UserCommercialBank::class),
                'Properties' => $has(Property::class),
                'Insurance' => $has(InsurancePolicy::class),
                'Union' => $has(UserTradeUnion::class),
                'Inheritance Matters' => $filled('inheritance_matters'),
                'Subscriptions' => $has(UserSubscription::class),
            ]],
            ['label' => 'Pension', 'icon' => 'bi-person-vcard', 'sections' => [
                'Obligatory Savings' => $hasPension('obligatory'),
                'Private Savings' => $hasPension('private'),
            ]],
            ['label' => 'After My Day', 'icon' => 'bi-heart', 'sections' => [
                'Memories' => $has(Memory::class),
                'Death Notice' => $filled('death_notice'),
                'Funeral' => $filled('funeral'),
                'Farewell Drink' => $filled('farewell_drink'),
                'Lifetime Achievement' => $filled('lifetime_achievement'),
            ]],
        ];

        $total = 0;
        $completed = 0;
        foreach ($groups as &$group) {
            $group['total'] = count($group['sections']);
            $group['completed'] = count(array_filter($group['sections']));
            $total += $group['total'];
            $completed += $group['completed'];
        }
        unset($group);

        return [
            'groups' => $groups,
            'completion_percent' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
            'completed_count' => $completed,
            'total_count' => $total,
        ];
    }

    /**
     * These pages keep one row per user, created as soon as the page is opened and kept
     * (blanked) by "Clear all fields". So the row existing means nothing: the section only
     * counts when a field the user fills in has a value, or a child row (agent, music...) exists.
     * Columns with database defaults (alignment, layout) are left out on purpose.
     */
    private function singlePageFilled(string $section, int $userId): bool
    {
        [$model, $columns, $flags, $relations] = match ($section) {
            'inheritance_matters' => [InheritanceMatter::class,
                ['will_location', 'will_file_path', 'notes'],
                ['will_exists'],
                ['agents']],
            'death_notice' => [DeathNotice::class,
                ['preference', 'obituary_media_preference', 'symbol', 'photo_path', 'full_name', 'introduction',
                    'job_title', 'home_address', 'date_of_birth', 'body_text', 'notice_image_path'],
                [],
                ['relatives']],
            'funeral' => [Funeral::class,
                ['ceremony_type_id', 'arrangement_type_id', 'other_ceremony_options', 'funeral_service_type_id',
                    'other_thing', 'location', 'laying_place', 'clothing_request', 'event_manager', 'guests',
                    'pallbearer_request', 'coffin_design', 'coffin_decorations_detail', 'charity_case',
                    'another_thing', 'notes'],
                ['coffin_decorations'],
                ['music']],
            'farewell_drink' => [FarewellDrink::class,
                ['preference', 'location', 'guests', 'catering', 'arrangement', 'comments', 'other_wishes'],
                [],
                []],
            'lifetime_achievement' => [LifetimeAchievement::class,
                ['full_name', 'date_of_birth', 'place_of_birth', 'resume_path', 'personal_information', 'another_thing'],
                [],
                ['educations', 'spouses', 'children', 'grandchildren']],
        };

        return $model::query()
            ->where('user_id', $userId)
            ->where(function ($query) use ($columns, $flags, $relations) {
                foreach ($columns as $column) {
                    $query->orWhere(fn ($q) => $q->whereNotNull($column)->where($column, '!=', ''));
                }
                foreach ($flags as $flag) {
                    $query->orWhere($flag, true);
                }
                foreach ($relations as $relation) {
                    $query->orWhereHas($relation);
                }
            })
            ->exists();
    }
}
