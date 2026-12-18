<?php

namespace App\Support;

use App\Models\Plan;

class PlanCatalog
{
    public static function groups(): array
    {
        $plans = Plan::active()->get(['slug', 'name', 'price_cents', 'duration_days'])->keyBy('slug');
        $groups = [];

        foreach (config('tcf.groups', []) as $key => $group) {
            $cards = [];

            foreach ($group['plans'] as $card) {
                $plan = $plans->get($card['slug']);

                if ($plan !== null) {
                    $cards[] = [
                        ...$card,
                        'name' => $plan->name,
                        'access_duration' => $plan->accessDurationLabel(),
                        'price' => number_format($plan->price_cents / 100, 2, ',', ' '),
                    ];
                }
            }

            if ($cards !== []) {
                $groups[$key] = [...$group, 'plans' => $cards];
            }
        }

        return $groups;
    }
}
