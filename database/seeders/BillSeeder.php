<?php

namespace Database\Seeders;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\BillLine;
use App\Models\Business;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class BillSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $businesses = Business::with('vendors')->get();

        $expenseTemplates = [
            ['description' => 'Office Supplies', 'unit_price' => 45.99],
            ['description' => 'Cloud Hosting Services', 'unit_price' => 299.00],
            ['description' => 'Software License', 'unit_price' => 499.00],
            ['description' => 'Professional Services', 'unit_price' => 850.00],
            ['description' => 'Marketing Services', 'unit_price' => 1200.00],
            ['description' => 'Office Equipment', 'unit_price' => 350.00],
            ['description' => 'Telecommunications', 'unit_price' => 125.00],
            ['description' => 'Facility Maintenance', 'unit_price' => 275.00],
            ['description' => 'IT Support', 'unit_price' => 450.00],
            ['description' => 'Advertising Campaign', 'unit_price' => 2500.00],
        ];

        foreach ($businesses as $business) {
            if ($business->vendors->isEmpty()) {
                continue;
            }

            // Create 4-7 bills per business
            $numBills = rand(4, 7);

            for ($i = 0; $i < $numBills; $i++) {
                $vendor = $business->vendors->random();
                $date = Carbon::now()->subDays(rand(1, 60));
                $dueDate = $date->copy()->addDays(30);

                // Random status weighted towards paid
                $statusRand = rand(1, 100);
                if ($statusRand <= 50) {
                    $status = BillStatus::Paid;
                } elseif ($statusRand <= 75) {
                    $status = BillStatus::Approved;
                } elseif ($statusRand <= 90) {
                    $status = BillStatus::AwaitingApproval;
                } else {
                    $status = BillStatus::Draft;
                }

                $bill = Bill::create([
                    'business_id' => $business->id,
                    'vendor_id' => $vendor->id,
                    'date' => $date,
                    'due_date' => $dueDate,
                    'status' => $status,
                    'tax' => 0, // Will be calculated
                ]);

                // Add 1-3 line items
                $numLines = rand(1, 3);
                $subtotal = 0;

                for ($j = 0; $j < $numLines; $j++) {
                    $expense = $expenseTemplates[array_rand($expenseTemplates)];
                    $quantity = rand(1, 5); // Quantity

                    $line = BillLine::create([
                        'bill_id' => $bill->id,
                        'description' => $expense['description'],
                        'quantity' => $quantity,
                        'unit_price' => $expense['unit_price'],
                    ]);

                    $subtotal += $line->amount;
                }

                // Calculate tax (8%)
                $tax = round($subtotal * 0.08, 2);

                $bill->update([
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'total' => $subtotal + $tax,
                ]);
            }
        }

        $this->command->info('Created bills with line items for all businesses');
    }
}
