<?php

namespace App\Repositories;

use App\Models\Vendor;
use App\Repositories\Contracts\VendorRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class VendorRepository implements VendorRepositoryInterface
{
    public function getAllForBusiness(int $businessId): Collection
    {
        return Vendor::where('business_id', $businessId)->get();
    }

    public function findById(int $id, int $businessId): ?Vendor
    {
        return Vendor::where('id', $id)
            ->where('business_id', $businessId)
            ->first();
    }

    public function create(array $data): Vendor
    {
        return Vendor::create($data);
    }

    public function update(int $id, array $data): Vendor
    {
        $vendor = Vendor::findOrFail($id);
        $vendor->update($data);

        return $vendor->fresh();
    }

    public function delete(int $id): bool
    {
        $vendor = Vendor::findOrFail($id);
        return $vendor->delete();
    }
}
