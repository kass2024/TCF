<?php

namespace App\Support;

use Illuminate\Support\Str;

class SubjectArchive
{
    public static function forSkill(string $skill): array
    {
        $monthNames = config('library.months');
        $archive = config('tcf.skills.'.$skill.'.path');

        return collect(config('library.archive_'.$skill))->map(function (array $months, int $year) use ($archive, $monthNames, $skill) {
            return array_map(function (string $entry) use ($archive, $monthNames, $skill, $year) {
                [$month, $legacyPath] = array_pad(explode('|', $entry, 2), 2, null);
                $label = $monthNames[$month].' '.$year;

                return [
                    'label' => $label,
                    'path' => $legacyPath ?? Str::slug($label).'-'.$archive,
                    'archive' => $archive,
                    'skill' => $skill,
                    'year' => $year,
                ];
            }, $months);
        })->all();
    }

    public static function find(string $path): ?array
    {
        foreach (['ecriture', 'oral'] as $skill) {
            foreach (self::forSkill($skill) as $months) {
                foreach ($months as $month) {
                    if ($month['path'] === $path) {
                        return $month;
                    }
                }
            }
        }

        return null;
    }
}
