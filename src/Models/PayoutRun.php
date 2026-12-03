<?php

namespace AmjadIqbal\CommissionPlans\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayoutRun extends Model
{
    protected $table = 'cp_payout_runs';

    protected $guarded = [];

    protected $casts = ['config_snapshot' => 'array', 'finalized_at' => 'datetime'];

    public function lines(): HasMany
    {
        return $this->hasMany(PayoutLine::class, 'payout_run_id');
    }
}
