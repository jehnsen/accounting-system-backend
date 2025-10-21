<?php

namespace App\Services;

use App\Models\Business;
use App\Repositories\Contracts\BusinessRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class BusinessService
{
    public function __construct(
        private BusinessRepositoryInterface $businessRepository
    ) {}

    public function getAllBusinessesForUser(int $userId): Collection
    {
        return $this->businessRepository->getAllForUser($userId);
    }

    public function getBusinessById(int $id): ?Business
    {
        return $this->businessRepository->findById($id);
    }

    public function createBusiness(array $data, int $ownerId): Business
    {
        $data['owner_id'] = $ownerId;
        $business = $this->businessRepository->create($data);

        // Attach owner as admin member
        $this->businessRepository->attachUser($business->id, $ownerId, 'admin');

        return $business;
    }

    public function updateBusiness(int $id, array $data): Business
    {
        return $this->businessRepository->update($id, $data);
    }

    public function deleteBusiness(int $id, int $userId): bool
    {
        $business = $this->businessRepository->findById($id);

        if (!$business) {
            throw new \Exception('Business not found');
        }

        if ($business->owner_id !== $userId) {
            throw new \Exception('Only the business owner can delete the business');
        }

        return $this->businessRepository->delete($id);
    }

    public function selectBusiness(int $businessId, int $userId): bool
    {
        if (!$this->businessRepository->isUserMember($businessId, $userId)) {
            throw new \Exception('You are not a member of this business');
        }

        session(['active_business_id' => $businessId]);

        return true;
    }

    public function verifyUserAccess(int $businessId, int $userId): bool
    {
        return $this->businessRepository->isUserMember($businessId, $userId);
    }
}
