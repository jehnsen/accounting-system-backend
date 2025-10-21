<?php

namespace App\Repositories\Contracts;

use App\Models\ChartOfAccount;
use Illuminate\Database\Eloquent\Collection;

interface ChartOfAccountRepositoryInterface
{
    public function getAllForBusiness(int $businessId, ?string $type = null): Collection;

    public function findById(int $id, int $businessId): ?ChartOfAccount;

    public function findByCode(string $code, int $businessId): ?ChartOfAccount;

    public function create(array $data): ChartOfAccount;

    public function update(int $id, array $data): ChartOfAccount;

    public function delete(int $id): bool;

    public function seedDefaultAccounts(int $businessId): void;
}
