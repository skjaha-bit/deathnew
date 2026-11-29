<?php

namespace Modules\Pension\Http\Services;

use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Modules\Pension\Models\PensionEntry;
use Modules\Pension\Models\PensionFund;
use Modules\Pension\Models\PensionFundInquiry;

class PensionService
{
    public function listForUser(int $userId, ?string $category = null)
    {
        $query = PensionEntry::query()->with('pensionFund')->where('user_id', $userId)->latest();

        if ($category) {
            $query->where('category', $category);
        }

        return $query->get();
    }

    public function create(int $userId, array $data): PensionEntry
    {
        $data['currency'] = strtoupper($data['currency'] ?? 'ISK');

        return PensionEntry::query()->create([
            ...$data,
            'user_id' => $userId,
        ]);
    }

    public function update(PensionEntry $pensionEntry, array $data): PensionEntry
    {
        if (array_key_exists('currency', $data)) {
            $data['currency'] = strtoupper($data['currency'] ?? 'ISK');
        }

        $pensionEntry->update($data);

        return $pensionEntry->fresh();
    }

    public function delete(PensionEntry $pensionEntry): bool
    {
        return (bool) $pensionEntry->delete();
    }

    /**
     * Active pension funds available for selection. The same list is used for
     * both private and obligatory pension entries.
     */
    public function activeFunds()
    {
        return PensionFund::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * Send (log) inquiries to the given pension funds asking whether the user
     * has a registered balance. Stand-in for real email delivery. The subject
     * and message the user edited are stored encrypted on each inquiry.
     */
    public function sendInquiries(int $userId, array $pensionFundIds, string $category, ?string $subject = null, ?string $message = null)
    {
        $inquiries = collect();

        foreach ($pensionFundIds as $fundId) {
            $fund = PensionFund::query()->find($fundId);

            $inquiry = PensionFundInquiry::updateOrCreate(
                [
                    'user_id' => $userId,
                    'pension_fund_id' => $fundId,
                    'category' => $category,
                ],
                [
                    'subject' => $subject,
                    'message' => $message,
                    'status' => 'sent',
                    'sent_at' => Date::now(),
                ]
            );

            Log::channel('api')->info('Pension fund inquiry dispatched', [
                'user_id' => $userId,
                'pension_fund_id' => $fundId,
                'pension_fund_name' => $fund?->name,
                'category' => $category,
                'message' => sprintf(
                    'Inquiry to %s: Does your fund have a registered %s pension balance for this user? Please confirm.',
                    $fund?->name ?? 'Unknown fund',
                    $category
                ),
            ]);

            $inquiries->push($inquiry);
        }

        return $inquiries;
    }

    public function inquiriesForUser(int $userId, ?string $category = null)
    {
        return PensionFundInquiry::query()
            ->with('pensionFund')
            ->where('user_id', $userId)
            ->when($category, fn ($q) => $q->where('category', $category))
            ->latest()
            ->get();
    }
}
