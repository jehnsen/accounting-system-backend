<?php

namespace App\Repositories\Contracts;

use App\Models\Bill;
use Illuminate\Database\Eloquent\Collection;

interface BillRepositoryInterface
{
    public function getAllForBusiness(int $businessId, ?string $status = null): Collection;

    public function findById(int $id, int $businessId): ?Bill;

    public function create(array $data, array $lines): Bill;

    public function update(int $id, array $data, ?array $lines = null): Bill;

    public function delete(int $id): bool;

    public function updateStatus(int $id, string $status): Bill;
}
