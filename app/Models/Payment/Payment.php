<?php

namespace App\Models\Payment;

use App\Enums\PaymentStatus;
use Database\Factories\Payment\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $provider
 * @property string $reference
 * @property string $provider_reference
 * @property string $provider_order_id
 * @property string|null $provider_transaction_id
 * @property int $amount_cents
 * @property string $currency
 * @property PaymentStatus $status
 * @property Carbon|null $paid_at
 */
#[Fillable([
    'provider',
    'reference',
    'provider_reference',
    'provider_order_id',
    'provider_transaction_id',
    'amount_cents',
    'currency',
    'status',
    'paid_at',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
        ];
    }
}
