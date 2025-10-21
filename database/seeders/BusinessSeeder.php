<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\User;
use App\Services\ChartOfAccountSeeder;
use Illuminate\Database\Seeder;

class BusinessSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();

        $businesses = [
            [
                'name' => 'Tech Solutions Inc.',
                'owner_id' => $users[0]->id,
            ],
            [
                'name' => 'Creative Design Studio',
                'owner_id' => $users[1]->id,
            ],
            [
                'name' => 'Global Consulting Group',
                'owner_id' => $users[2]->id,
            ],
            [
                'name' => 'Premium Services LLC',
                'owner_id' => $users[3]->id,
            ],
            [
                'name' => 'Modern Marketing Agency',
                'owner_id' => $users[4]->id,
            ],
        ];

        foreach ($businesses as $businessData) {
            $business = Business::create($businessData);

            // Attach owner as admin
            $business->users()->attach($businessData['owner_id'], ['role' => 'admin']);

            // Seed chart of accounts
            ChartOfAccountSeeder::seedForBusiness($business);

            // Attach additional members to some businesses
            if ($business->id === 1) {
                // Tech Solutions Inc has 2 additional members
                $business->users()->attach($users[1]->id, ['role' => 'member']);
                $business->users()->attach($users[2]->id, ['role' => 'member']);
            } elseif ($business->id === 2) {
                // Creative Design Studio has 1 additional member
                $business->users()->attach($users[0]->id, ['role' => 'member']);
            }
        }

        $this->command->info('Created 5 businesses with default chart of accounts');
    }
}
