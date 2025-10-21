<?php

namespace App\Services;

use App\Models\Business;
use App\Models\JournalEntry;
use App\Repositories\Contracts\JournalEntryRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class JournalService
{
    public function __construct(
        private JournalEntryRepositoryInterface $journalEntryRepository
    ) {}

    /**
     * Create a journal entry with lines.
     */
    public function createEntry(
        Business $business,
        array $lines,
        string $description,
        ?Model $relatedModel = null,
        ?Carbon $date = null
    ): JournalEntry {
        $dateString = $date ? $date->format('Y-m-d') : null;

        return $this->journalEntryRepository->create(
            $business->id,
            $lines,
            $description,
            $relatedModel,
            $dateString
        );
    }

    /**
     * Get all journal entries for a business.
     */
    public function getAllEntries(int $businessId): Collection
    {
        return $this->journalEntryRepository->getAllForBusiness($businessId);
    }

    /**
     * Get a specific journal entry.
     */
    public function getEntryById(int $id, int $businessId): ?JournalEntry
    {
        return $this->journalEntryRepository->findById($id, $businessId);
    }

    /**
     * Get entries for a date range.
     */
    public function getEntriesForDateRange(int $businessId, string $startDate, string $endDate): Collection
    {
        return $this->journalEntryRepository->getEntriesForDateRange($businessId, $startDate, $endDate);
    }

    /**
     * Get the balance of a specific account.
     */
    public function getAccountBalance(int $accountId, ?Carbon $asOfDate = null): float
    {
        $dateString = $asOfDate?->format('Y-m-d');
        return $this->journalEntryRepository->getBalanceForAccount($accountId, $dateString);
    }
}
