<?php

namespace Modules\Overview\Http\Services;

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
     * A single "profile completion" dashboard: which sections the user has
     * started, and an overall percentage across the app's modules.
     */
    public function getDashboard(int $userId): array
    {
        $modules = [
            'relatives' => Relative::query()->where('user_id', $userId)->exists(),
            'trade_union' => UserTradeUnion::query()->where('user_id', $userId)->exists(),
            'commercial_bank' => UserCommercialBank::query()->where('user_id', $userId)->exists(),
            'pension' => PensionEntry::query()->where('user_id', $userId)->exists(),
            'insurance' => InsurancePolicy::query()->where('user_id', $userId)->exists(),
            'funeral' => Funeral::query()->where('user_id', $userId)->exists(),
            'death_notice' => DeathNotice::query()->where('user_id', $userId)->exists(),
        ];

        $completedCount = count(array_filter($modules));
        $totalCount = count($modules);

        $subscription = Subscription::query()->where('user_id', $userId)->first();

        return [
            'modules' => $modules,
            'completion_percent' => $totalCount > 0 ? (int) round(($completedCount / $totalCount) * 100) : 0,
            'completed_count' => $completedCount,
            'total_count' => $totalCount,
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
                'Inheritance Matters' => $has(InheritanceMatter::class),
                'Subscriptions' => $has(UserSubscription::class),
            ]],
            ['label' => 'Pension', 'icon' => 'bi-person-vcard', 'sections' => [
                'Obligatory Savings' => $hasPension('obligatory'),
                'Private Savings' => $hasPension('private'),
            ]],
            ['label' => 'After My Day', 'icon' => 'bi-heart', 'sections' => [
                'Memories' => $has(Memory::class),
                'Death Notice' => $has(DeathNotice::class),
                'Funeral' => $has(Funeral::class),
                'Farewell Drink' => $has(FarewellDrink::class),
                'Lifetime Achievement' => $has(LifetimeAchievement::class),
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
}
