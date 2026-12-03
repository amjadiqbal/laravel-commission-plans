<?php

/*
 * Commission plans. All money is integer minor units (cents); all rates are
 * basis points (100 bps = 1%). Commissions are driven ONLY by retail sales
 * volume. The engine rejects any plan key that pays on enrolment, recruitment,
 * sign-up or investment returns (see Support\PlanGuard).
 */
return [
    'currency' => 'USD',
    'timezone' => 'UTC',

    'plans' => [
        'unilevel' => [
            // Percentage of a downline member's retail volume paid to the sponsor at each level (level 1 = direct).
            'levels_bps' => [500, 300, 200],
            // A sponsor earns only if their own retail volume in the period reaches this.
            'min_personal_volume_cents' => 5000,
        ],

        'binary' => [
            // Paid on the matched volume of the weaker leg.
            'rate_bps' => 1000,
            'min_personal_volume_cents' => 5000,
            // Maximum payout per distributor per period (null = no cap).
            'period_cap_cents' => 200000,
            // Keep unmatched volume for the next period (false = discard it).
            'carry_over' => true,
        ],

        'hybrid' => [
            'unilevel' => [
                'levels_bps' => [500, 300],
                'min_personal_volume_cents' => 5000,
            ],
            // Highest rank whose thresholds are both met wins. Bonus = bonus_bps of the member's group volume.
            'ranks' => [
                ['name' => 'Silver', 'min_personal_volume_cents' => 10000, 'min_group_volume_cents' => 100000, 'bonus_bps' => 100],
                ['name' => 'Gold', 'min_personal_volume_cents' => 20000, 'min_group_volume_cents' => 500000, 'bonus_bps' => 200],
            ],
        ],
    ],

    'back_office' => [
        'enabled' => false,
        'prefix' => 'commission-plans',
        'middleware' => ['web', 'auth'],
        // fn ($user): ?Distributor. Default: distributor whose email matches the user's email.
        'distributor_resolver' => null,
        // Admin pages require the Gate ability below; define it in your app (denied if undefined).
        'admin_ability' => 'manage-commission-plans',
    ],
];
