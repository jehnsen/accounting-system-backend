<?php

namespace App\Repositories\Contracts;

use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface JournalEntryRepositoryInterface
{
    public function getAllForBusiness(int $businessId): Collection;

    public function findById(int $id, int $businessId): ?JournalEntry;

    public function create(int $businessId, array $lines, string $description, ?Model $relatedModel = null, ?string $date = null): JournalEntry;

    public function getEntriesForDateRange(int $businessId, string $startDate, string $endDate): Collection;

    public function getBalanceForAccount(int $accountId, ?string $asOfDate = null): float;
}
