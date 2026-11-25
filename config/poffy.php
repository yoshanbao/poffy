<?php

return [
    'daily_limit' => 5,
    'solo_seconds' => 45,
    'party_seconds' => 35,
    'preview_seconds' => 3,
    'offline' => env('POFFY_OFFLINE', false),

    'locations' => require __DIR__.'/locations.php',

    // Integer weights out of 2,000,000,000 preserve even the smallest chance.
    'rewards' => [
        'orange' => ['name' => 'Orange Tabby', 'rarity' => 'Very common', 'chance' => '50%', 'weight' => 1000000000, 'color' => '#e7a75f'],
        'tuxedo' => ['name' => 'Black & White', 'rarity' => 'Common', 'chance' => '30%', 'weight' => 600000000, 'color' => '#54515a'],
        'silver' => ['name' => 'Silver Tabby', 'rarity' => 'Uncommon', 'chance' => '15%', 'weight' => 300000000, 'color' => '#a4b1b6'],
        'calico' => ['name' => 'Calico', 'rarity' => 'Rare', 'chance' => '4%', 'weight' => 80000000, 'color' => '#d89871'],
        'lilac' => ['name' => 'Lilac', 'rarity' => 'Very rare', 'chance' => '0.99999985%', 'weight' => 19999997, 'color' => '#b8a5ce'],
        'aaron' => ['name' => 'Aaron Clerf', 'rarity' => 'Extremely rare', 'chance' => '0.00000015%', 'weight' => 3, 'color' => '#96bdb0'],
    ],
];
