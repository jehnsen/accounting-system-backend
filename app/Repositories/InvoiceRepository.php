<?php

namespace App\Repositories;

use App\Models\Invoice;
use App\Repositories\Contracts\InvoiceRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class InvoiceRepository implements InvoiceRepositoryInterface
{
    public function getAllForBusiness(int $businessId, ?string $status = null): Collection
    {
        $query = Invoice::where('business_id', $businessId)
            ->with(['customer', 'lines']);

        if ($status) {
            $query->where('status', $status);
        }

        return $query->get();
    }

    public function findById(int $id, int $businessId): ?Invoice
    {
        return Invoice::where('id', $id)
            ->where('business_id', $businessId)
            ->with(['customer', 'lines', 'journalEntries'])
            ->first();
    }

    public function create(array $data, array $lines): Invoice
    {
        return DB::transaction(function () use ($data, $lines) {
            $invoice = Invoice::create($data);

            foreach ($lines as $line) {
                $invoice->lines()->create($line);
            }

            // Recalculate totals
            $invoice->calculateTotals();

            return $invoice->fresh(['customer', 'lines']);
        });
    }

    public function update(int $id, array $data, ?array $lines = null): Invoice
    {
        return DB::transaction(function () use ($id, $data, $lines) {
            $invoice = Invoice::findOrFail($id);
            $invoice->update($data);

            if ($lines !== null) {
                // Delete existing lines and create new ones
                $invoice->lines()->delete();

                foreach ($lines as $line) {
                    $invoice->lines()->create($line);
                }

                // Recalculate totals
                $invoice->calculateTotals();
            }

            return $invoice->fresh(['customer', 'lines']);
        });
    }

    public function delete(int $id): bool
    {
        $invoice = Invoice::findOrFail($id);
        return $invoice->delete();
    }

    public function updateStatus(int $id, string $status): Invoice
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->update(['status' => $status]);

        return $invoice->fresh(['customer', 'lines']);
    }
}
