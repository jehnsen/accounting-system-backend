<?php

namespace App\Observers;

use App\Enums\AccountType;
use App\Enums\BillStatus;
use App\Models\Bill;
use App\Services\JournalService;
use Illuminate\Support\Facades\Log;

class BillObserver
{
    /**
     * Handle the Bill "updated" event.
     */
    public function updated(Bill $bill): void
    {
        // Check if status changed to Approved
        if ($bill->isDirty('status') && $bill->status === BillStatus::Approved) {
            $this->createBillJournalEntry($bill);
        }

        // Check if status changed to Paid
        if ($bill->isDirty('status') && $bill->status === BillStatus::Paid) {
            $this->createPaymentJournalEntry($bill);
        }
    }

    /**
     * Create journal entry when bill is approved.
     * Debit: Expense Account
     * Credit: Accounts Payable
     */
    protected function createBillJournalEntry(Bill $bill): void
    {
        // For now, use a generic expense account
        // In production, you'd likely have expense categories per bill line
        $expenseAccount = $bill->business->chartOfAccounts()
            ->where('type', AccountType::Expense)
            ->where('name', 'Office Expenses')
            ->first();

        $accountsPayable = $bill->business->chartOfAccounts()
            ->where('type', AccountType::Liability)
            ->where('name', 'Accounts Payable')
            ->first();

        if (!$expenseAccount || !$accountsPayable) {
            Log::warning("Missing system accounts for bill {$bill->id}");
            return;
        }

        // Check if entry already exists
        $existingEntry = $bill->journalEntries()
            ->where('description', 'LIKE', 'Bill approved%')
            ->exists();

        if ($existingEntry) {
            return;
        }

        $lines = [
            [
                'account_id' => $expenseAccount->id,
                'type' => 'debit',
                'amount' => $bill->total,
            ],
            [
                'account_id' => $accountsPayable->id,
                'type' => 'credit',
                'amount' => $bill->total,
            ],
        ];

        JournalService::createEntry(
            $bill->business,
            $lines,
            "Bill approved: {$bill->bill_number}",
            $bill,
            $bill->date
        );
    }

    /**
     * Create journal entry when bill is paid.
     * Debit: Accounts Payable
     * Credit: Cash/Bank
     */
    protected function createPaymentJournalEntry(Bill $bill): void
    {
        $accountsPayable = $bill->business->chartOfAccounts()
            ->where('type', AccountType::Liability)
            ->where('name', 'Accounts Payable')
            ->first();

        $cash = $bill->business->chartOfAccounts()
            ->where('type', AccountType::Asset)
            ->where('name', 'Cash')
            ->first();

        if (!$accountsPayable || !$cash) {
            Log::warning("Missing system accounts for bill payment {$bill->id}");
            return;
        }

        // Check if payment entry already exists
        $existingEntry = $bill->journalEntries()
            ->where('description', 'LIKE', 'Payment made%')
            ->exists();

        if ($existingEntry) {
            return;
        }

        $lines = [
            [
                'account_id' => $accountsPayable->id,
                'type' => 'debit',
                'amount' => $bill->total,
            ],
            [
                'account_id' => $cash->id,
                'type' => 'credit',
                'amount' => $bill->total,
            ],
        ];

        JournalService::createEntry(
            $bill->business,
            $lines,
            "Payment made for bill: {$bill->bill_number}",
            $bill,
            now()
        );
    }
}
