<?php

namespace AmjadIqbal\CommissionPlans\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayoutLine extends Model
{
    protected $table = 'cp_payout_lines';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['detail' => 'array'];

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class, 'distributor_id');
    }
}
