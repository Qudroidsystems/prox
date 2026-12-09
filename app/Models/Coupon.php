<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A discount code for the checkout ("EASTER25": 25% off). */
class Coupon extends Model
{
    protected $fillable = ['code', 'percent_off', 'plans', 'max_uses', 'used', 'expires_on', 'active', 'note'];

    protected function casts(): array
    {
        return ['plans' => 'array', 'expires_on' => 'date', 'active' => 'boolean'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public static function normalise(?string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $code));
    }

    /** The code if it can be used for this plan today, else null. */
    public static function usable(?string $code, string $plan): ?self
    {
        $c = static::where('code', self::normalise($code))->first();
        return $c && $c->worksFor($plan) ? $c : null;
    }

    public function worksFor(string $plan): bool
    {
        return $this->active
            && (! $this->expires_on || $this->expires_on->endOfDay()->isFuture())
            && ($this->max_uses === null || $this->used < $this->max_uses)
            && (empty($this->plans) || in_array($plan, $this->plans, true));
    }

    /** The price after the discount, in whole naira or dollars. */
    public function apply(int $price): int
    {
        return (int) max(0, round($price * (100 - $this->percent_off) / 100));
    }
}
