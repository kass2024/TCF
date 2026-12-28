<?php

namespace App\Support;

use App\Models\Plan;

class PlanCatalog
{
    public static function groups(): array
    {
        $plans = Plan::active()->orderBy('sort')->orderBy('id')->get()->groupBy('group_key');
        $configGroups = config('tcf.groups', []);
        $legacyBySlug = collect($configGroups)
            ->flatMap(fn (array $group) => $group['plans'] ?? [])
            ->keyBy('slug');
        $groups = [];

        foreach (array_keys($configGroups) as $key) {
            if ($key === 'simulateur') {
                continue;
            }

            $groupPlans = $key === 'entrainement'
                ? $plans->get('entrainement', collect())->concat($plans->get('simulateur', collect()))
                : $plans->get($key, collect());

            $groupPlans = $groupPlans->sortBy([['sort', 'asc'], ['id', 'asc']])->values();

            if ($key === 'entrainement') {
                $groupPlans = $groupPlans->take(3);
            }

            if ($groupPlans->isEmpty()) {
                continue;
            }

            $cards = $groupPlans->map(function (Plan $plan) use ($legacyBySlug): array {
                $legacy = $legacyBySlug->get($plan->slug, []);

                return [
                    'id' => $plan->id,
                    'slug' => $plan->slug,
                    'name' => $plan->name,
                    'description' => $plan->description,
                    'price' => Plan::formatPrice((int) $plan->price_cents),
                    'currency' => strtoupper((string) $plan->currency),
                    'features' => $plan->features ?? [],
                    'access_duration' => $plan->accessDurationLabel(),
                    'duration_days' => $plan->duration_days,
                    'lessons_count' => $plan->lessons_count,
                    'lesson_minutes' => $plan->lesson_minutes,
                    'popular' => (bool) $plan->popular,
                    'sessions' => $legacy['sessions'] ?? null,
                    'practice' => (bool) ($legacy['practice'] ?? false),
                    'simulator' => (bool) ($legacy['simulator'] ?? false),
                    'duration' => $legacy['duration'] ?? $plan->accessDurationLabel(),
                ];
            })->all();

            $description = $configGroups[$key]['description'] ?? '';
            if ($key === 'entrainement') {
                $description = 'Entraînez-vous en compréhension écrite et orale et profitez du simulateur d’expression écrite et orale.';
            }

            $groups[$key] = [
                'title' => $configGroups[$key]['title'] ?? 'Forfaits',
                'description' => $description,
                'plans' => $cards,
            ];
        }

        return $groups;
    }
}
