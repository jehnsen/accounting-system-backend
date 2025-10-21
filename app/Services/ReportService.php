<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Models\Business;
use App\Repositories\Contracts\ChartOfAccountRepositoryInterface;
use App\Repositories\Contracts\JournalEntryRepositoryInterface;
use Carbon\Carbon;

class ReportService
{
    public function __construct(
        private ChartOfAccountRepositoryInterface $chartOfAccountRepository,
        private JournalEntryRepositoryInterface $journalEntryRepository
    ) {}

    /**
     * Generate Profit & Loss statement.
     */
    public function generateProfitAndLoss(int $businessId, string $startDate, string $endDate): array
    {
        $revenueAccounts = $this->chartOfAccountRepository->getAllForBusiness($businessId, AccountType::Revenue->value);
        $expenseAccounts = $this->chartOfAccountRepository->getAllForBusiness($businessId, AccountType::Expense->value);

        $revenueData = [];
        $totalRevenue = 0;

        foreach ($revenueAccounts as $account) {
            $balance = $this->journalEntryRepository->getBalanceForAccount($account->id, $endDate);
            // Revenue accounts have credit balance, so we negate
            $amount = -$balance;
            $revenueData[] = [
                'account_code' => $account->code,
                'account_name' => $account->name,
                'amount' => $amount,
            ];
            $totalRevenue += $amount;
        }

        $expenseData = [];
        $totalExpenses = 0;

        foreach ($expenseAccounts as $account) {
            $balance = $this->journalEntryRepository->getBalanceForAccount($account->id, $endDate);
            // Expense accounts have debit balance
            $expenseData[] = [
                'account_code' => $account->code,
                'account_name' => $account->name,
                'amount' => $balance,
            ];
            $totalExpenses += $balance;
        }

        $netIncome = $totalRevenue - $totalExpenses;

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'revenue' => [
                'accounts' => $revenueData,
                'total' => $totalRevenue,
            ],
            'expenses' => [
                'accounts' => $expenseData,
                'total' => $totalExpenses,
            ],
            'net_income' => $netIncome,
        ];
    }

    /**
     * Generate Balance Sheet.
     */
    public function generateBalanceSheet(int $businessId, string $asOfDate): array
    {
        $assetAccounts = $this->chartOfAccountRepository->getAllForBusiness($businessId, AccountType::Asset->value);
        $liabilityAccounts = $this->chartOfAccountRepository->getAllForBusiness($businessId, AccountType::Liability->value);
        $equityAccounts = $this->chartOfAccountRepository->getAllForBusiness($businessId, AccountType::Equity->value);

        $assetData = [];
        $totalAssets = 0;

        foreach ($assetAccounts as $account) {
            $balance = $this->journalEntryRepository->getBalanceForAccount($account->id, $asOfDate);
            $assetData[] = [
                'account_code' => $account->code,
                'account_name' => $account->name,
                'amount' => $balance,
            ];
            $totalAssets += $balance;
        }

        $liabilityData = [];
        $totalLiabilities = 0;

        foreach ($liabilityAccounts as $account) {
            $balance = $this->journalEntryRepository->getBalanceForAccount($account->id, $asOfDate);
            // Liability accounts have credit balance, so we negate
            $amount = -$balance;
            $liabilityData[] = [
                'account_code' => $account->code,
                'account_name' => $account->name,
                'amount' => $amount,
            ];
            $totalLiabilities += $amount;
        }

        $equityData = [];
        $totalEquity = 0;

        foreach ($equityAccounts as $account) {
            $balance = $this->journalEntryRepository->getBalanceForAccount($account->id, $asOfDate);
            // Equity accounts have credit balance, so we negate
            $amount = -$balance;
            $equityData[] = [
                'account_code' => $account->code,
                'account_name' => $account->name,
                'amount' => $amount,
            ];
            $totalEquity += $amount;
        }

        return [
            'as_of_date' => $asOfDate,
            'assets' => [
                'accounts' => $assetData,
                'total' => $totalAssets,
            ],
            'liabilities' => [
                'accounts' => $liabilityData,
                'total' => $totalLiabilities,
            ],
            'equity' => [
                'accounts' => $equityData,
                'total' => $totalEquity,
            ],
            'total_liabilities_and_equity' => $totalLiabilities + $totalEquity,
        ];
    }
}
