<?php

namespace AmjadIqbal\CommissionPlans\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class Distributor extends Model
{
    protected $table = 'cp_distributors';

    protected $fillable = ['name', 'email', 'sponsor_id', 'binary_parent_id', 'binary_leg', 'joined_at'];

    protected $casts = ['joined_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(function (Distributor $d) {
            // GEN-001: the sponsor tree must stay a tree.
            if ($d->sponsor_id !== null && ($d->isDirty('sponsor_id') || ! $d->exists)) {
                if ($d->exists && (int) $d->sponsor_id === (int) $d->id) {
                    throw new InvalidArgumentException('A distributor cannot sponsor themselves.');
                }
                $seen = 0;
                $cursor = (int) $d->sponsor_id;
                while ($cursor !== 0) {
                    if ($d->exists && $cursor === (int) $d->id) {
                        throw new InvalidArgumentException('Sponsor cycle detected.');
                    }
                    if (++$seen > 100000) {
                        throw new InvalidArgumentException('Sponsor chain too deep.');
                    }
                    $cursor = (int) static::query()->whereKey($cursor)->value('sponsor_id');
                }
            }

            // GEN-003: binary placement needs both parent and leg, with a valid leg value.
            if (($d->binary_parent_id === null) !== ($d->binary_leg === null)) {
                throw new InvalidArgumentException('binary_parent_id and binary_leg must be set together.');
            }
            if ($d->binary_leg !== null && ! in_array($d->binary_leg, ['left', 'right'], true)) {
                throw new InvalidArgumentException('binary_leg must be "left" or "right".');
            }
        });
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sponsor_id');
    }

    public function enrolled(): HasMany
    {
        return $this->hasMany(self::class, 'sponsor_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'distributor_id');
    }
}
