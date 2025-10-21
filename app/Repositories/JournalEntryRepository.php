<?php

namespace App\Repositories;

use App\Enums\EntryType;
use App\Models\JournalEntry;
use App\Repositories\Contracts\JournalEntryRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class JournalEntryRepository implements JournalEntryRepositoryInterface
{
    public function getAllForBusiness(int $businessId): Collection
    {
        return JournalEntry::where('business_id', $businessId)
            ->with(['lines.account'])
            ->orderBy('date', 'desc')
            ->get();
    }

    public function findById(int $id, int $businessId): ?JournalEntry
    {
        return JournalEntry::where('id', $id)
            ->where('business_id', $businessId)
            ->with(['lines.account', 'relatedModel'])
            ->first();
    }

    public function create(int $businessId, array $lines, string $description, ?Model $relatedModel = null, ?string $date = null): JournalEntry
    {
        return DB::transaction(function () use ($businessId, $lines, $description, $relatedModel, $date) {
            // Validate debits equal credits
            $totalDebits = 0;
            $totalCredits = 0;

            foreach ($lines as $line) {
                $amount = (float) $line['amount'];
                if ($line['type'] === EntryType::Debit->value || $line['type'] === EntryType::Debit) {
                    $totalDebits += $amount;
                } elseif ($line['type'] === EntryType::Credit->value || $line['type'] === EntryType::Credit) {
                    $totalCredits += $amount;
                }
            }

            if (abs($totalDebits - $totalCredits) > 0.01) {
                throw new \Exception(
                    "Debits ({$totalDebits}) must equal Credits ({$totalCredits}). " .
                    "Journal entry violates double-entry bookkeeping."
                );
            }

            // Create journal entry
            $entry = JournalEntry::create([
                'business_id' => $businessId,
                'date' => $date ?? Carbon::now()->format('Y-m-d'),
                'description' => $description,
                'related_model_type' => $relatedModel ? get_class($relatedModel) : null,
                'related_model_id' => $relatedModel?->id,
            ]);

            // Create lines
            foreach ($lines as $line) {
                $entry->lines()->create([
                    'account_id' => $line['account_id'],
                    'type' => $line['type'],
                    'amount' => $line['amount'],
                    'description' => $line['description'] ?? $description,
                ]);
            }

            return $entry->fresh(['lines.account']);
        });
    }

    public function getEntriesForDateRange(int $businessId, string $startDate, string $endDate): Collection
    {
        return JournalEntry::where('business_id', $businessId)
            ->whereBetween('date', [$startDate, $endDate])
            ->with(['lines.account'])
            ->orderBy('date')
            ->get();
    }

    public function getBalanceForAccount(int $accountId, ?string $asOfDate = null): float
    {
        $query = DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entry_lines.account_id', $accountId);

        if ($asOfDate) {
            $query->where('journal_entries.date', '<=', $asOfDate);
        }

        $debits = (clone $query)->where('journal_entry_lines.type', EntryType::Debit->value)->sum('journal_entry_lines.amount');
        $credits = (clone $query)->where('journal_entry_lines.type', EntryType::Credit->value)->sum('journal_entry_lines.amount');

        return $debits - $credits;
    }
}
