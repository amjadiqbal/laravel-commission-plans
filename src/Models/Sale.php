<?php

namespace AmjadIqbal\CommissionPlans\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/**
 * A retail sale to an end customer, attributed to the distributor who made it.
 * This is the ONLY thing commissions are calculated from.
 */
class Sale extends Model
{
    protected $table = 'cp_sales';

    protected $fillable = ['distributor_id', 'reference', 'volume_cents', 'sold_at', 'refunded_at'];

    protected $casts = ['sold_at' => 'datetime', 'refunded_at' => 'datetime', 'volume_cents' => 'integer'];

    protected static function booted(): void
    {
        static::saving(function (Sale $s) {
            // GUARD-003: every commissionable amount traces to a real, positive, referenced sale.
            if (trim((string) $s->reference) === '') {
                throw new InvalidArgumentException('A sale needs an order reference.');
            }
            if ((int) $s->volume_cents <= 0) {
                throw new InvalidArgumentException('Sale volume must be positive.');
            }
        });
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class, 'distributor_id');
    }
}
