<?php

namespace App\Repositories;

use App\Models\Bill;
use App\Repositories\Contracts\BillRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class BillRepository implements BillRepositoryInterface
{
    public function getAllForBusiness(int $businessId, ?string $status = null): Collection
    {
        $query = Bill::where('business_id', $businessId)
            ->with(['vendor', 'lines']);

        if ($status) {
            $query->where('status', $status);
        }

        return $query->get();
    }

    public function findById(int $id, int $businessId): ?Bill
    {
        return Bill::where('id', $id)
            ->where('business_id', $businessId)
            ->with(['vendor', 'lines', 'journalEntries'])
            ->first();
    }

    public function create(array $data, array $lines): Bill
    {
        return DB::transaction(function () use ($data, $lines) {
            $bill = Bill::create($data);

            foreach ($lines as $line) {
                $bill->lines()->create($line);
            }

            // Recalculate totals
            $bill->calculateTotals();

            return $bill->fresh(['vendor', 'lines']);
        });
    }

    public function update(int $id, array $data, ?array $lines = null): Bill
    {
        return DB::transaction(function () use ($id, $data, $lines) {
            $bill = Bill::findOrFail($id);
            $bill->update($data);

            if ($lines !== null) {
                // Delete existing lines and create new ones
                $bill->lines()->delete();

                foreach ($lines as $line) {
                    $bill->lines()->create($line);
                }

                // Recalculate totals
                $bill->calculateTotals();
            }

            return $bill->fresh(['vendor', 'lines']);
        });
    }

    public function delete(int $id): bool
    {
        $bill = Bill::findOrFail($id);
        return $bill->delete();
    }

    public function updateStatus(int $id, string $status): Bill
    {
        $bill = Bill::findOrFail($id);
        $bill->update(['status' => $status]);

        return $bill->fresh(['vendor', 'lines']);
    }
}
