<?php

namespace Database\Factories\Payment;

use App\Enums\PaymentStatus;
use App\Models\Payment\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @var class-string<Payment>
     */
    protected $model = Payment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider' => 'paymob',
            'reference' => fake()->unique()->uuid(),
            'provider_reference' => 'pi_test_'.fake()->unique()->bothify('########'),
            'provider_order_id' => (string) fake()->unique()->numberBetween(100000, 999999),
            'provider_transaction_id' => null,
            'amount_cents' => 10000,
            'currency' => 'EGP',
            'status' => PaymentStatus::Pending,
            'paid_at' => null,
        ];
    }

    /**
     * Indicate that the payment has been completed.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaymentStatus::Paid,
            'provider_transaction_id' => (string) fake()->unique()->numberBetween(1000000, 9999999),
            'paid_at' => now(),
        ]);
    }
}
