<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $sort = 0;

        foreach (config('tcf.groups', []) as $groupKey => $group) {
            foreach ($group['plans'] as $plan) {
                $package = Plan::firstOrNew(['slug' => $plan['slug']], [
                    'name' => $plan['name'],
                    'price_cents' => (int) round(((float) str_replace(',', '.', $plan['price'])) * 100),
                    'duration_days' => $this->durationInDays($plan['duration']),
                    'duration_label' => $plan['duration'],
                ]);

                $isFormation = $groupKey === 'formations';
                $package->fill([
                    'group_key' => $groupKey,
                    'currency' => 'cad',
                    'usage_limit' => $this->usageLimit($plan['duration']),
                    'lessons_count' => $isFormation ? ($plan['lessons'] ?? 4) : null,
                    'lesson_minutes' => $isFormation ? ($plan['lesson_minutes'] ?? 60) : null,
                    'description' => $isFormation ? ($plan['description'] ?? null) : null,
                    'popular' => $isFormation && (bool) ($plan['popular'] ?? false),
                    'features' => $isFormation && isset($plan['features'])
                        ? $plan['features']
                        : $this->features($plan, $package->duration_label ?? $package->accessDurationLabel()),
                    'active' => true,
                    'sort' => $sort++,
                ])->save();
            }
        }
    }

    private function durationInDays(string $label): int
    {
        if (preg_match('/(\d+)\s*mois/u', $label, $matches)) {
            return (int) $matches[1] * 30;
        }

        if (preg_match('/(\d+)\s*jours?/u', $label, $matches)) {
            return (int) $matches[1];
        }

        return 30;
    }

    private function usageLimit(string $label): ?int
    {
        return preg_match('/(\d+)\s*usages?/u', $label, $matches) ? (int) $matches[1] : null;
    }

    private function features(array $plan, string $durationLabel): array
    {
        $features = [];

        if (isset($plan['sessions'])) {
            $features[] = $plan['sessions'].' séances d’expression orale et d’expression écrite.';
            $features[] = 'Durée de la formation : '.$durationLabel.' (extensive), du lundi au samedi.';
            $features[] = 'Entraînement sur des sujets adaptés au TCF Canada, niveau C1/C2.';
            $features[] = 'Cours théoriques, exercices et correction approfondie des rédactions.';
        }

        if ($plan['practice'] ?? false) {
            $features[] = 'Compréhension écrite : tests d’entraînement et textes variés.';
            $features[] = 'Compréhension orale : séries d’entraînement avec documents sonores.';
            $features[] = 'Corrections détaillées des tâches d’expression orale.';
        }

        if ($plan['simulator'] ?? false) {
            $features[] = $plan['duration'].' au choix : expression écrite ou expression orale.';
            $features[] = 'Simulations basées sur le format officiel et des sujets récents.';
            $features[] = 'Corrections détaillées : cohérence, structure et fluidité.';
        }

        if (! isset($plan['sessions'])) {
            $features[] = 'Accès : '.(($plan['simulator'] ?? false) ? $plan['duration'] : $durationLabel).'.';
        }

        return $features;
    }
}
