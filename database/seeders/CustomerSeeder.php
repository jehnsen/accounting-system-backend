<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $businesses = Business::all();

        $customerTemplates = [
            [
                'name' => 'Acme Corporation',
                'email' => 'billing@acmecorp.com',
                'phone' => '+1 (555) 123-4567',
                'address' => '123 Business Park Dr, New York, NY 10001',
            ],
            [
                'name' => 'Global Enterprises Ltd',
                'email' => 'accounts@globalent.com',
                'phone' => '+1 (555) 234-5678',
                'address' => '456 Corporate Blvd, Los Angeles, CA 90001',
            ],
            [
                'name' => 'Summit Technologies',
                'email' => 'finance@summittech.com',
                'phone' => '+1 (555) 345-6789',
                'address' => '789 Innovation Way, San Francisco, CA 94102',
            ],
            [
                'name' => 'Horizon Marketing Group',
                'email' => 'payments@horizonmktg.com',
                'phone' => '+1 (555) 456-7890',
                'address' => '321 Marketing Plaza, Chicago, IL 60601',
            ],
            [
                'name' => 'Apex Solutions Inc',
                'email' => 'ar@apexsolutions.com',
                'phone' => '+1 (555) 567-8901',
                'address' => '654 Solutions Street, Boston, MA 02101',
            ],
            [
                'name' => 'Sterling & Associates',
                'email' => 'billing@sterling-assoc.com',
                'phone' => '+1 (555) 678-9012',
                'address' => '987 Professional Way, Seattle, WA 98101',
            ],
            [
                'name' => 'Quantum Dynamics',
                'email' => 'invoices@quantumdyn.com',
                'phone' => '+1 (555) 789-0123',
                'address' => '147 Research Drive, Austin, TX 78701',
            ],
            [
                'name' => 'Pacific Ventures',
                'email' => 'accounting@pacventures.com',
                'phone' => '+1 (555) 890-1234',
                'address' => '258 Venture Blvd, Portland, OR 97201',
            ],
        ];

        // Create customers for each business
        foreach ($businesses as $business) {
            // Each business gets 3-5 random customers
            $numCustomers = rand(3, 5);
            $selectedCustomers = array_rand($customerTemplates, $numCustomers);

            if (!is_array($selectedCustomers)) {
                $selectedCustomers = [$selectedCustomers];
            }

            foreach ($selectedCustomers as $index) {
                Customer::create([
                    'business_id' => $business->id,
                    ...$customerTemplates[$index],
                ]);
            }
        }

        $this->command->info('Created customers for all businesses');
    }
}
