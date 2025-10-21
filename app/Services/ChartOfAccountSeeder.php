<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Models\Business;
use App\Models\ChartOfAccount;

class ChartOfAccountSeeder
{
    /**
     * Seed default chart of accounts for a new business.
     */
    public static function seedForBusiness(Business $business): void
    {
        $defaultAccounts = [
            // Assets
            ['code' => '1000', 'name' => 'Cash', 'type' => AccountType::Asset],
            ['code' => '1010', 'name' => 'Bank Account', 'type' => AccountType::Asset],
            ['code' => '1200', 'name' => 'Accounts Receivable', 'type' => AccountType::Asset],
            ['code' => '1500', 'name' => 'Inventory', 'type' => AccountType::Asset],
            ['code' => '1700', 'name' => 'Equipment', 'type' => AccountType::Asset],

            // Liabilities
            ['code' => '2000', 'name' => 'Accounts Payable', 'type' => AccountType::Liability],
            ['code' => '2100', 'name' => 'Credit Card', 'type' => AccountType::Liability],
            ['code' => '2500', 'name' => 'Loans Payable', 'type' => AccountType::Liability],

            // Equity
            ['code' => '3000', 'name' => 'Owner\'s Equity', 'type' => AccountType::Equity],
            ['code' => '3200', 'name' => 'Retained Earnings', 'type' => AccountType::Equity],

            // Revenue
            ['code' => '4000', 'name' => 'Sales Revenue', 'type' => AccountType::Revenue],
            ['code' => '4100', 'name' => 'Service Revenue', 'type' => AccountType::Revenue],
            ['code' => '4900', 'name' => 'Other Income', 'type' => AccountType::Revenue],

            // Expenses
            ['code' => '5000', 'name' => 'Cost of Goods Sold', 'type' => AccountType::Expense],
            ['code' => '6000', 'name' => 'Salaries and Wages', 'type' => AccountType::Expense],
            ['code' => '6010', 'name' => 'Office Expenses', 'type' => AccountType::Expense],
            ['code' => '6020', 'name' => 'Rent Expense', 'type' => AccountType::Expense],
            ['code' => '6030', 'name' => 'Utilities Expense', 'type' => AccountType::Expense],
            ['code' => '6040', 'name' => 'Insurance Expense', 'type' => AccountType::Expense],
            ['code' => '6050', 'name' => 'Marketing and Advertising', 'type' => AccountType::Expense],
            ['code' => '6060', 'name' => 'Travel Expense', 'type' => AccountType::Expense],
            ['code' => '6070', 'name' => 'Depreciation Expense', 'type' => AccountType::Expense],
            ['code' => '6900', 'name' => 'Miscellaneous Expense', 'type' => AccountType::Expense],
        ];

        foreach ($defaultAccounts as $account) {
            ChartOfAccount::create([
                'business_id' => $business->id,
                'code' => $account['code'],
                'name' => $account['name'],
                'type' => $account['type'],
                'is_system_account' => true,
            ]);
        }
    }
}
