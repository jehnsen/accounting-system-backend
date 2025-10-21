<?php

namespace App\Repositories;

use App\Models\ChartOfAccount;
use App\Repositories\Contracts\ChartOfAccountRepositoryInterface;
use App\Services\ChartOfAccountSeeder;
use Illuminate\Database\Eloquent\Collection;

class ChartOfAccountRepository implements ChartOfAccountRepositoryInterface
{
    public function getAllForBusiness(int $businessId, ?string $type = null): Collection
    {
        $query = ChartOfAccount::where('business_id', $businessId);

        if ($type) {
            $query->where('type', $type);
        }

        return $query->orderBy('code')->get();
    }

    public function findById(int $id, int $businessId): ?ChartOfAccount
    {
        return ChartOfAccount::where('id', $id)
            ->where('business_id', $businessId)
            ->first();
    }

    public function findByCode(string $code, int $businessId): ?ChartOfAccount
    {
        return ChartOfAccount::where('code', $code)
            ->where('business_id', $businessId)
            ->first();
    }

    public function create(array $data): ChartOfAccount
    {
        return ChartOfAccount::create($data);
    }

    public function update(int $id, array $data): ChartOfAccount
    {
        $account = ChartOfAccount::findOrFail($id);
        $account->update($data);

        return $account->fresh();
    }

    public function delete(int $id): bool
    {
        $account = ChartOfAccount::findOrFail($id);

        if ($account->is_system_account) {
            throw new \Exception('Cannot delete system accounts');
        }

        return $account->delete();
    }

    public function seedDefaultAccounts(int $businessId): void
    {
        $business = \App\Models\Business::findOrFail($businessId);
        ChartOfAccountSeeder::seedForBusiness($business);
    }
}
