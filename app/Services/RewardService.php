<?php

namespace App\Services;

class RewardService
{
    public function draw(): string
    {
        $draw = random_int(1, array_sum(array_column(config('poffy.rewards'), 'weight')));
        $total = 0;

        foreach (config('poffy.rewards') as $key => $reward) {
            $total += $reward['weight'];
            if ($draw <= $total) {
                return $key;
            }
        }

        return 'orange';
    }
}
