<?php

namespace App\Http\Controllers\Api;

use App\Enums\AccountType;
use App\Enums\EntryType;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\ChartOfAccount;
use App\Models\JournalEntryLine;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * Generate Profit & Loss statement.
     * Total Revenue - Total Expenses for a period.
     */
    public function profitAndLoss(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $businessId = $request->current_business_id;
        $business = Business::findOrFail($businessId);
        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);

        // Get all revenue accounts
        $revenueAccounts = ChartOfAccount::where('business_id', $businessId)
            ->where('type', AccountType::Revenue)
            ->get();

        // Get all expense accounts
        $expenseAccounts = ChartOfAccount::where('business_id', $businessId)
            ->where('type', AccountType::Expense)
            ->get();

        // Calculate revenue (credits increase revenue)
        $revenueDetails = [];
        $totalRevenue = 0;

        foreach ($revenueAccounts as $account) {
            $credits = $this->getAccountTotal($account->id, $startDate, $endDate, EntryType::Credit);
            $debits = $this->getAccountTotal($account->id, $startDate, $endDate, EntryType::Debit);
            $balance = $credits - $debits;

            if ($balance != 0) {
                $revenueDetails[] = [
                    'account_id' => $account->id,
                    'account_code' => $account->code,
                    'account_name' => $account->name,
                    'amount' => $balance,
                ];
                $totalRevenue += $balance;
            }
        }

        // Calculate expenses (debits increase expenses)
        $expenseDetails = [];
        $totalExpenses = 0;

        foreach ($expenseAccounts as $account) {
            $debits = $this->getAccountTotal($account->id, $startDate, $endDate, EntryType::Debit);
            $credits = $this->getAccountTotal($account->id, $startDate, $endDate, EntryType::Credit);
            $balance = $debits - $credits;

            if ($balance != 0) {
                $expenseDetails[] = [
                    'account_id' => $account->id,
                    'account_code' => $account->code,
                    'account_name' => $account->name,
                    'amount' => $balance,
                ];
                $totalExpenses += $balance;
            }
        }

        $netIncome = $totalRevenue - $totalExpenses;

        return response()->json([
            'report' => 'Profit & Loss Statement',
            'business' => $business->name,
            'period' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'revenue' => [
                'accounts' => $revenueDetails,
                'total' => number_format($totalRevenue, 2),
            ],
            'expenses' => [
                'accounts' => $expenseDetails,
                'total' => number_format($totalExpenses, 2),
            ],
            'net_income' => number_format($netIncome, 2),
        ]);
    }

    /**
     * Generate Balance Sheet.
     * Assets = Liabilities + Equity
     */
    public function balanceSheet(Request $request): JsonResponse
    {
        $request->validate([
            'as_of_date' => ['required', 'date'],
        ]);

        $businessId = $request->current_business_id;
        $business = Business::findOrFail($businessId);
        $asOfDate = Carbon::parse($request->as_of_date);

        // Get account balances
        $assetAccounts = ChartOfAccount::where('business_id', $businessId)
            ->where('type', AccountType::Asset)
            ->get();

        $liabilityAccounts = ChartOfAccount::where('business_id', $businessId)
            ->where('type', AccountType::Liability)
            ->get();

        $equityAccounts = ChartOfAccount::where('business_id', $businessId)
            ->where('type', AccountType::Equity)
            ->get();

        // Calculate Assets (Debit balance accounts)
        $assetDetails = [];
        $totalAssets = 0;

        foreach ($assetAccounts as $account) {
            $balance = $this->getAccountBalance($account->id, $asOfDate);

            if ($balance != 0) {
                $assetDetails[] = [
                    'account_id' => $account->id,
                    'account_code' => $account->code,
                    'account_name' => $account->name,
                    'amount' => $balance,
                ];
                $totalAssets += $balance;
            }
        }

        // Calculate Liabilities (Credit balance accounts)
        $liabilityDetails = [];
        $totalLiabilities = 0;

        foreach ($liabilityAccounts as $account) {
            $balance = $this->getAccountBalance($account->id, $asOfDate);
            $balance = -$balance; // Liabilities are credit balances

            if ($balance != 0) {
                $liabilityDetails[] = [
                    'account_id' => $account->id,
                    'account_code' => $account->code,
                    'account_name' => $account->name,
                    'amount' => $balance,
                ];
                $totalLiabilities += $balance;
            }
        }

        // Calculate Equity (Credit balance accounts)
        $equityDetails = [];
        $totalEquity = 0;

        foreach ($equityAccounts as $account) {
            $balance = $this->getAccountBalance($account->id, $asOfDate);
            $balance = -$balance; // Equity are credit balances

            if ($balance != 0) {
                $equityDetails[] = [
                    'account_id' => $account->id,
                    'account_code' => $account->code,
                    'account_name' => $account->name,
                    'amount' => $balance,
                ];
                $totalEquity += $balance;
            }
        }

        $totalLiabilitiesAndEquity = $totalLiabilities + $totalEquity;

        return response()->json([
            'report' => 'Balance Sheet',
            'business' => $business->name,
            'as_of_date' => $asOfDate->format('Y-m-d'),
            'assets' => [
                'accounts' => $assetDetails,
                'total' => number_format($totalAssets, 2),
            ],
            'liabilities' => [
                'accounts' => $liabilityDetails,
                'total' => number_format($totalLiabilities, 2),
            ],
            'equity' => [
                'accounts' => $equityDetails,
                'total' => number_format($totalEquity, 2),
            ],
            'total_liabilities_and_equity' => number_format($totalLiabilitiesAndEquity, 2),
            'balanced' => abs($totalAssets - $totalLiabilitiesAndEquity) < 0.01,
        ]);
    }

    /**
     * Helper: Get account total for a date range and entry type.
     */
    private function getAccountTotal(int $accountId, Carbon $startDate, Carbon $endDate, EntryType $entryType): float
    {
        return JournalEntryLine::where('chart_of_account_id', $accountId)
            ->where('type', $entryType)
            ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate]);
            })
            ->sum('amount');
    }

    /**
     * Helper: Get account balance as of a date.
     */
    private function getAccountBalance(int $accountId, Carbon $asOfDate): float
    {
        $debits = JournalEntryLine::where('chart_of_account_id', $accountId)
            ->where('type', EntryType::Debit)
            ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                $q->where('date', '<=', $asOfDate);
            })
            ->sum('amount');

        $credits = JournalEntryLine::where('chart_of_account_id', $accountId)
            ->where('type', EntryType::Credit)
            ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                $q->where('date', '<=', $asOfDate);
            })
            ->sum('amount');

        return $debits - $credits;
    }
}
