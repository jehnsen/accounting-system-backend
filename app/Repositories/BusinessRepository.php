<?php

namespace App\Repositories;

use App\Models\Business;
use App\Repositories\Contracts\BusinessRepositoryInterface;
use App\Services\ChartOfAccountSeeder;
use Illuminate\Database\Eloquent\Collection;

class BusinessRepository implements BusinessRepositoryInterface
{
    public function getAllForUser(int $userId): Collection
    {
        return Business::whereHas('users', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->orWhere('owner_id', $userId)->get();
    }

    public function findById(int $id): ?Business
    {
        return Business::find($id);
    }

    public function create(array $data): Business
    {
        $business = Business::create($data);

        // Seed default chart of accounts
        ChartOfAccountSeeder::seedForBusiness($business);

        return $business->fresh();
    }

    public function update(int $id, array $data): Business
    {
        $business = Business::findOrFail($id);
        $business->update($data);

        return $business->fresh();
    }

    public function delete(int $id): bool
    {
        $business = Business::findOrFail($id);
        return $business->delete();
    }

    public function attachUser(int $businessId, int $userId, string $role): void
    {
        $business = Business::findOrFail($businessId);
        $business->users()->attach($userId, ['role' => $role]);
    }

    public function isUserMember(int $businessId, int $userId): bool
    {
        return Business::where('id', $businessId)
            ->where(function ($query) use ($userId) {
                $query->where('owner_id', $userId)
                    ->orWhereHas('users', function ($q) use ($userId) {
                        $q->where('user_id', $userId);
                    });
            })->exists();
    }
}
