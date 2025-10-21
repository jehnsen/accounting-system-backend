<?php

namespace App\Repositories\Contracts;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Collection;

interface InvoiceRepositoryInterface
{
    public function getAllForBusiness(int $businessId, ?string $status = null): Collection;

    public function findById(int $id, int $businessId): ?Invoice;

    public function create(array $data, array $lines): Invoice;

    public function update(int $id, array $data, ?array $lines = null): Invoice;

    public function delete(int $id): bool;

    public function updateStatus(int $id, string $status): Invoice;
}
