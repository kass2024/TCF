<?php

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $catalog = [
            ['slugs' => ['essentiel'], 'name' => 'Formation Essentiel', 'price_cents' => 25999, 'duration_days' => 45],
            ['slugs' => ['progression', 'standard'], 'name' => 'Formation Progression', 'price_cents' => 47999, 'duration_days' => 75],
            ['slugs' => ['intensif', 'platinum'], 'name' => 'Formation Intensif', 'price_cents' => 69999, 'duration_days' => 120],
            ['slugs' => ['bronze'], 'name' => 'Entraînement Express', 'price_cents' => 999, 'duration_days' => 7],
            ['slugs' => ['silver'], 'name' => 'Entraînement Essentiel', 'price_cents' => 2799, 'duration_days' => 30],
            ['slugs' => ['gold'], 'name' => 'Entraînement Intensif', 'price_cents' => 4599, 'duration_days' => 60],
        ];

        foreach ($catalog as $entry) {
            Plan::whereIn('slug', $entry['slugs'])->get()->each(function (Plan $plan) use ($entry): void {
                $plan->fill([
                    'name' => $entry['name'],
                    'price_cents' => $entry['price_cents'],
                    'currency' => 'cad',
                    'usage_limit' => $plan->group_key === 'entrainement' ? null : $plan->usage_limit,
                ]);
                $plan->changeAccessDuration($entry['duration_days']);
                $plan->save();
            });
        }
    }

    public function down(): void
    {
        // Catalog data is kept in sync with the payment provider; no rollback.
    }
};
