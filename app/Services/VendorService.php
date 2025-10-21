<?php

namespace App\Services;

use App\Models\Vendor;
use App\Repositories\Contracts\VendorRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class VendorService
{
    public function __construct(
        private VendorRepositoryInterface $vendorRepository
    ) {}

    public function getAllVendors(int $businessId): Collection
    {
        return $this->vendorRepository->getAllForBusiness($businessId);
    }

    public function getVendorById(int $id, int $businessId): ?Vendor
    {
        return $this->vendorRepository->findById($id, $businessId);
    }

    public function createVendor(array $data, int $businessId): Vendor
    {
        $data['business_id'] = $businessId;
        return $this->vendorRepository->create($data);
    }

    public function updateVendor(int $id, array $data, int $businessId): Vendor
    {
        $vendor = $this->vendorRepository->findById($id, $businessId);

        if (!$vendor) {
            throw new \Exception('Vendor not found');
        }

        return $this->vendorRepository->update($id, $data);
    }

    public function deleteVendor(int $id, int $businessId): bool
    {
        $vendor = $this->vendorRepository->findById($id, $businessId);

        if (!$vendor) {
            throw new \Exception('Vendor not found');
        }

        return $this->vendorRepository->delete($id);
    }
}
