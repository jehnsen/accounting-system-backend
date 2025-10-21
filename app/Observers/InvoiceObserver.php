<?php

namespace App\Observers;

use App\Enums\AccountType;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Services\JournalService;
use Illuminate\Support\Facades\Log;

class InvoiceObserver
{
    /**
     * Handle the Invoice "updated" event.
     */
    public function updated(Invoice $invoice): void
    {
        // Check if status changed to Sent (invoice approved/created)
        if ($invoice->isDirty('status') && $invoice->status === InvoiceStatus::Sent) {
            $this->createInvoiceJournalEntry($invoice);
        }

        // Check if status changed to Paid
        if ($invoice->isDirty('status') && $invoice->status === InvoiceStatus::Paid) {
            $this->createPaymentJournalEntry($invoice);
        }
    }

    /**
     * Create journal entry when invoice is sent (approved).
     * Debit: Accounts Receivable
     * Credit: Sales Revenue
     */
    protected function createInvoiceJournalEntry(Invoice $invoice): void
    {
        // Find the system accounts
        $accountsReceivable = $invoice->business->chartOfAccounts()
            ->where('type', AccountType::Asset)
            ->where('name', 'Accounts Receivable')
            ->first();

        $salesRevenue = $invoice->business->chartOfAccounts()
            ->where('type', AccountType::Revenue)
            ->where('name', 'Sales Revenue')
            ->first();

        if (!$accountsReceivable || !$salesRevenue) {
            Log::warning("Missing system accounts for invoice {$invoice->id}");
            return;
        }

        // Check if entry already exists
        $existingEntry = $invoice->journalEntries()
            ->where('description', 'LIKE', 'Invoice created%')
            ->exists();

        if ($existingEntry) {
            return;
        }

        $lines = [
            [
                'account_id' => $accountsReceivable->id,
                'type' => 'debit',
                'amount' => $invoice->total,
            ],
            [
                'account_id' => $salesRevenue->id,
                'type' => 'credit',
                'amount' => $invoice->total,
            ],
        ];

        JournalService::createEntry(
            $invoice->business,
            $lines,
            "Invoice created: {$invoice->invoice_number}",
            $invoice,
            $invoice->date
        );
    }

    /**
     * Create journal entry when invoice is paid.
     * Debit: Cash/Bank
     * Credit: Accounts Receivable
     */
    protected function createPaymentJournalEntry(Invoice $invoice): void
    {
        $cash = $invoice->business->chartOfAccounts()
            ->where('type', AccountType::Asset)
            ->where('name', 'Cash')
            ->first();

        $accountsReceivable = $invoice->business->chartOfAccounts()
            ->where('type', AccountType::Asset)
            ->where('name', 'Accounts Receivable')
            ->first();

        if (!$cash || !$accountsReceivable) {
            \Log::warning("Missing system accounts for invoice payment {$invoice->id}");
            return;
        }

        // Check if payment entry already exists
        $existingEntry = $invoice->journalEntries()
            ->where('description', 'LIKE', 'Payment received%')
            ->exists();

        if ($existingEntry) {
            return;
        }

        $lines = [
            [
                'account_id' => $cash->id,
                'type' => 'debit',
                'amount' => $invoice->total,
            ],
            [
                'account_id' => $accountsReceivable->id,
                'type' => 'credit',
                'amount' => $invoice->total,
            ],
        ];

        JournalService::createEntry(
            $invoice->business,
            $lines,
            "Payment received for invoice: {$invoice->invoice_number}",
            $invoice,
            now()
        );
    }
}
