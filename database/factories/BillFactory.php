<?php

namespace Database\Factories;

use App\Enums\BillStatus;
use App\Models\Business;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Bill>
 */
class BillFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 50, 3000);
        $tax = round($subtotal * 0.08, 2);

        return [
            'business_id' => Business::factory(),
            'vendor_id' => Vendor::factory(),
            'date' => fake()->dateTimeBetween('-60 days', 'now'),
            'due_date' => fake()->dateTimeBetween('now', '+30 days'),
            'status' => fake()->randomElement(BillStatus::cases()),
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $subtotal + $tax,
        ];
    }

    /**
     * Indicate that the bill is paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BillStatus::Paid,
        ]);
    }

    /**
     * Indicate that the bill is approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BillStatus::Approved,
        ]);
    }

    /**
     * Indicate that the bill is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BillStatus::Draft,
        ]);
    }
}
