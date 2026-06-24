<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Coins Reward Configuration
    |--------------------------------------------------------------------------
    |
    | These values determine how many coins students earn for different
    | types of Quran activities. Coins include all points (including bonus
    | and redemptions) and represent the current balance.
    |
    */
    'coins' => [
        'repeat' => 1,      // Coins per page for Quran repeats
        'old' => 2,         // Coins per old page (review)
        'new' => 6,         // Coins per new page (memorization)
    ],

    /*
    |--------------------------------------------------------------------------
    | XP Reward Configuration
    |--------------------------------------------------------------------------
    |
    | These values determine how much XP students earn for different
    | types of Quran activities. XP excludes bonus points and redemptions
    | and is used for ranking calculations.
    |
    */
    'xp' => [
        'repeat' => 1,      // XP per page for Quran repeats
        'old' => 0,         // XP per old page (review)
        'new' => 0,         // XP per new page (memorization)
    ],

    /*
    |--------------------------------------------------------------------------
    | Ranking Reward Configuration
    |--------------------------------------------------------------------------
    |
    | These values determine rewards and penalties for rank changes.
    |
    */
    'ranking' => [
        'improvement_per_rank' => 10,  // Points awarded per rank gained
        'penalty_per_surpass' => 2,    // Points deducted when surpassed
    ],
];
