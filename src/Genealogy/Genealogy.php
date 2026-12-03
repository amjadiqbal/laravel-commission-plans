<?php

namespace AmjadIqbal\CommissionPlans\Genealogy;

use AmjadIqbal\CommissionPlans\Models\Distributor;

/** In-memory snapshot of the sponsor tree and the binary tree. */
final class Genealogy
{
    /**
     * @param  array<int,?int>  $sponsor  id => sponsor id
     * @param  array<int,?int>  $binaryParent  id => binary parent id
     * @param  array<int,?string>  $binaryLeg  id => 'left'|'right'
     */
    public function __construct(
        private array $sponsor = [],
        private array $binaryParent = [],
        private array $binaryLeg = [],
    ) {}

    public static function load(): self
    {
        $s = $p = $l = [];
        Distributor::query()->orderBy('id')->get(['id', 'sponsor_id', 'binary_parent_id', 'binary_leg'])->each(
            function ($d) use (&$s, &$p, &$l) {
                $s[$d->id] = $d->sponsor_id === null ? null : (int) $d->sponsor_id;
                $p[$d->id] = $d->binary_parent_id === null ? null : (int) $d->binary_parent_id;
                $l[$d->id] = $d->binary_leg;
            }
        );

        return new self($s, $p, $l);
    }

    /** @return int[] distributor ids */
    public function ids(): array
    {
        return array_keys($this->sponsor);
    }

    /** Sponsor ancestors, nearest first: [level 1 sponsor, level 2, ...]. */
    public function sponsorChain(int $id, ?int $maxLevels = null): array
    {
        $chain = [];
        $cursor = $this->sponsor[$id] ?? null;
        while ($cursor !== null && ($maxLevels === null || count($chain) < $maxLevels)) {
            $chain[] = $cursor;
            $cursor = $this->sponsor[$cursor] ?? null;
        }

        return $chain;
    }

    /**
     * Binary ancestors of $id as [ancestorId, leg of the ancestor that $id sits under].
     *
     * @return array<int, array{0:int,1:string}>
     */
    public function binaryAncestors(int $id): array
    {
        $out = [];
        $child = $id;
        $parent = $this->binaryParent[$child] ?? null;
        while ($parent !== null) {
            $out[] = [$parent, (string) $this->binaryLeg[$child]];
            $child = $parent;
            $parent = $this->binaryParent[$child] ?? null;
        }

        return $out;
    }

    /** Downline of a sponsor as nested levels: level => ids (breadth first). */
    public function downlineLevels(int $id, int $maxLevels = 5): array
    {
        $children = [];
        foreach ($this->sponsor as $child => $sp) {
            if ($sp !== null) {
                $children[$sp][] = $child;
            }
        }
        $levels = [];
        $frontier = [$id];
        for ($lvl = 1; $lvl <= $maxLevels; $lvl++) {
            $next = [];
            foreach ($frontier as $n) {
                foreach ($children[$n] ?? [] as $c) {
                    $next[] = $c;
                }
            }
            if (! $next) {
                break;
            }
            $levels[$lvl] = $next;
            $frontier = $next;
        }

        return $levels;
    }
}
