<?php

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $businesses = Business::with('customers')->get();

        $serviceTemplates = [
            ['description' => 'Web Development Services', 'unit_price' => 150.00],
            ['description' => 'Consulting Hours', 'unit_price' => 200.00],
            ['description' => 'Design Services', 'unit_price' => 125.00],
            ['description' => 'Project Management', 'unit_price' => 180.00],
            ['description' => 'Technical Support', 'unit_price' => 95.00],
            ['description' => 'Marketing Strategy', 'unit_price' => 175.00],
            ['description' => 'Content Creation', 'unit_price' => 100.00],
            ['description' => 'SEO Optimization', 'unit_price' => 135.00],
            ['description' => 'Social Media Management', 'unit_price' => 90.00],
            ['description' => 'Brand Development', 'unit_price' => 250.00],
        ];

        foreach ($businesses as $business) {
            if ($business->customers->isEmpty()) {
                continue;
            }

            // Create 5-8 invoices per business
            $numInvoices = rand(5, 8);

            for ($i = 0; $i < $numInvoices; $i++) {
                $customer = $business->customers->random();
                $date = Carbon::now()->subDays(rand(1, 90));
                $dueDate = $date->copy()->addDays(30);

                // Random status weighted towards paid
                $statusRand = rand(1, 100);
                if ($statusRand <= 60) {
                    $status = InvoiceStatus::Paid;
                } elseif ($statusRand <= 80) {
                    $status = InvoiceStatus::Sent;
                } elseif ($statusRand <= 95) {
                    $status = InvoiceStatus::Draft;
                } else {
                    $status = InvoiceStatus::Void;
                }

                $invoice = Invoice::create([
                    'business_id' => $business->id,
                    'customer_id' => $customer->id,
                    'date' => $date,
                    'due_date' => $dueDate,
                    'status' => $status,
                    'tax' => 0, // Will be calculated
                ]);

                // Add 1-4 line items
                $numLines = rand(1, 4);
                $subtotal = 0;

                for ($j = 0; $j < $numLines; $j++) {
                    $service = $serviceTemplates[array_rand($serviceTemplates)];
                    $quantity = rand(1, 40); // Hours or units

                    $line = InvoiceLine::create([
                        'invoice_id' => $invoice->id,
                        'description' => $service['description'],
                        'quantity' => $quantity,
                        'unit_price' => $service['unit_price'],
                    ]);

                    $subtotal += $line->amount;
                }

                // Calculate tax (8%)
                $tax = round($subtotal * 0.08, 2);

                $invoice->update([
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'total' => $subtotal + $tax,
                ]);
            }
        }

        $this->command->info('Created invoices with line items for all businesses');
    }
}
