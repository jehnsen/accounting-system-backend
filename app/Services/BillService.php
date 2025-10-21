<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Repositories\Contracts\BillRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class BillService
{
    public function __construct(
        private BillRepositoryInterface $billRepository
    ) {}

    public function getAllBills(int $businessId, ?string $status = null): Collection
    {
        return $this->billRepository->getAllForBusiness($businessId, $status);
    }

    public function getBillById(int $id, int $businessId): ?Bill
    {
        return $this->billRepository->findById($id, $businessId);
    }

    public function createBill(array $data, array $lines, int $businessId): Bill
    {
        $data['business_id'] = $businessId;
        $data['status'] = $data['status'] ?? BillStatus::Draft->value;

        return $this->billRepository->create($data, $lines);
    }

    public function updateBill(int $id, array $data, ?array $lines, int $businessId): Bill
    {
        $bill = $this->billRepository->findById($id, $businessId);

        if (!$bill) {
            throw new \Exception('Bill not found');
        }

        return $this->billRepository->update($id, $data, $lines);
    }

    public function deleteBill(int $id, int $businessId): bool
    {
        $bill = $this->billRepository->findById($id, $businessId);

        if (!$bill) {
            throw new \Exception('Bill not found');
        }

        return $this->billRepository->delete($id);
    }

    public function updateBillStatus(int $id, string $status, int $businessId): Bill
    {
        $bill = $this->billRepository->findById($id, $businessId);

        if (!$bill) {
            throw new \Exception('Bill not found');
        }

        return $this->billRepository->updateStatus($id, $status);
    }
}
