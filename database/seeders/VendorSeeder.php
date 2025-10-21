<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

class VendorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $businesses = Business::all();

        $vendorTemplates = [
            [
                'name' => 'Office Supply Co',
                'email' => 'sales@officesupply.com',
                'phone' => '+1 (555) 111-2222',
                'address' => '100 Supply Street, Denver, CO 80201',
            ],
            [
                'name' => 'Tech Equipment Partners',
                'email' => 'orders@techequip.com',
                'phone' => '+1 (555) 222-3333',
                'address' => '200 Technology Ave, San Jose, CA 95101',
            ],
            [
                'name' => 'Cloud Services Inc',
                'email' => 'billing@cloudservices.com',
                'phone' => '+1 (555) 333-4444',
                'address' => '300 Cloud Way, Redmond, WA 98052',
            ],
            [
                'name' => 'Professional Consultants LLC',
                'email' => 'invoicing@proconsult.com',
                'phone' => '+1 (555) 444-5555',
                'address' => '400 Consulting Blvd, Atlanta, GA 30301',
            ],
            [
                'name' => 'Marketing Media Group',
                'email' => 'accounts@marketingmedia.com',
                'phone' => '+1 (555) 555-6666',
                'address' => '500 Media Plaza, Miami, FL 33101',
            ],
            [
                'name' => 'Software Licensing Corp',
                'email' => 'licenses@softwarelicense.com',
                'phone' => '+1 (555) 666-7777',
                'address' => '600 Software Park, Austin, TX 78701',
            ],
            [
                'name' => 'Telecom Solutions',
                'email' => 'billing@telecomsol.com',
                'phone' => '+1 (555) 777-8888',
                'address' => '700 Communications Dr, Dallas, TX 75201',
            ],
            [
                'name' => 'Facilities Management Services',
                'email' => 'invoices@facilitymgmt.com',
                'phone' => '+1 (555) 888-9999',
                'address' => '800 Facility Lane, Phoenix, AZ 85001',
            ],
        ];

        // Create vendors for each business
        foreach ($businesses as $business) {
            // Each business gets 3-5 random vendors
            $numVendors = rand(3, 5);
            $selectedVendors = array_rand($vendorTemplates, $numVendors);

            if (!is_array($selectedVendors)) {
                $selectedVendors = [$selectedVendors];
            }

            foreach ($selectedVendors as $index) {
                Vendor::create([
                    'business_id' => $business->id,
                    ...$vendorTemplates[$index],
                ]);
            }
        }

        $this->command->info('Created vendors for all businesses');
    }
}
