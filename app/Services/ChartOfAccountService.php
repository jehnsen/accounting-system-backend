<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Repositories\Contracts\ChartOfAccountRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class ChartOfAccountService
{
    public function __construct(
        private ChartOfAccountRepositoryInterface $chartOfAccountRepository
    ) {}

    public function getAllAccounts(int $businessId, ?string $type = null): Collection
    {
        return $this->chartOfAccountRepository->getAllForBusiness($businessId, $type);
    }

    public function getAccountById(int $id, int $businessId): ?ChartOfAccount
    {
        return $this->chartOfAccountRepository->findById($id, $businessId);
    }

    public function getAccountByCode(string $code, int $businessId): ?ChartOfAccount
    {
        return $this->chartOfAccountRepository->findByCode($code, $businessId);
    }

    public function createAccount(array $data, int $businessId): ChartOfAccount
    {
        $data['business_id'] = $businessId;

        // Check if code already exists
        $existing = $this->chartOfAccountRepository->findByCode($data['code'], $businessId);
        if ($existing) {
            throw new \Exception('An account with this code already exists');
        }

        return $this->chartOfAccountRepository->create($data);
    }

    public function updateAccount(int $id, array $data, int $businessId): ChartOfAccount
    {
        $account = $this->chartOfAccountRepository->findById($id, $businessId);

        if (!$account) {
            throw new \Exception('Account not found');
        }

        if ($account->is_system_account) {
            // Only allow updating name and description for system accounts
            $data = array_intersect_key($data, array_flip(['name', 'description']));
        }

        return $this->chartOfAccountRepository->update($id, $data);
    }

    public function deleteAccount(int $id, int $businessId): bool
    {
        $account = $this->chartOfAccountRepository->findById($id, $businessId);

        if (!$account) {
            throw new \Exception('Account not found');
        }

        return $this->chartOfAccountRepository->delete($id);
    }
}
