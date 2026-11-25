<?php

namespace App\Services;

class LocationService
{
    public function all(): array
    {
        return ['places' => config('poffy.locations'), 'online' => false];
    }

    public function find(string $code): array
    {
        return config('poffy.locations')[$code] + ['code' => $code, 'verified_online' => false];
    }
}
