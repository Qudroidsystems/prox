<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = ['customer_id', 'plan', 'license_id', 'coupon_id', 'currency', 'amount', 'discount', 'reference', 'status', 'paid_at', 'gateway'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'gateway' => 'array'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    /** "₦45,000" / "$60" */
    public function price(): string
    {
        return ($this->currency === 'NGN' ? '₦' : '$') . number_format($this->amount / 100, $this->amount % 100 ? 2 : 0);
    }
}
