<?php

namespace App\Services;

use App\Models\Customer;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class CustomerService
{
    public function __construct(
        private CustomerRepositoryInterface $customerRepository
    ) {}

    public function getAllCustomers(int $businessId): Collection
    {
        return $this->customerRepository->getAllForBusiness($businessId);
    }

    public function getCustomerById(int $id, int $businessId): ?Customer
    {
        return $this->customerRepository->findById($id, $businessId);
    }

    public function createCustomer(array $data, int $businessId): Customer
    {
        $data['business_id'] = $businessId;
        return $this->customerRepository->create($data);
    }

    public function updateCustomer(int $id, array $data, int $businessId): Customer
    {
        $customer = $this->customerRepository->findById($id, $businessId);

        if (!$customer) {
            throw new \Exception('Customer not found');
        }

        return $this->customerRepository->update($id, $data);
    }

    public function deleteCustomer(int $id, int $businessId): bool
    {
        $customer = $this->customerRepository->findById($id, $businessId);

        if (!$customer) {
            throw new \Exception('Customer not found');
        }

        return $this->customerRepository->delete($id);
    }
}
