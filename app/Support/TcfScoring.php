<?php

namespace App\Support;

class TcfScoring
{
    public static function weights(): array
    {
        return config('tcf_results.weights', []);
    }

    public static function normalizeWeights(?array $weights = null): array
    {
        $weights ??= self::weights();

        if ($weights === []) {
            return self::weights();
        }

        $normalized = [];

        foreach ($weights as $key => $value) {
            if (is_array($value)) {
                $normalized[] = [
                    'from' => (int) ($value['from'] ?? 0),
                    'to' => (int) ($value['to'] ?? 0),
                    'level' => (string) ($value['level'] ?? ''),
                    'points' => (int) ($value['points'] ?? 0),
                ];
            } elseif (is_numeric($key)) {
                $normalized[] = [
                    'from' => (int) $key,
                    'to' => (int) $key,
                    'level' => '',
                    'points' => (int) $value,
                ];
            }
        }

        return $normalized;
    }

    public static function weightForPosition(int $position, ?array $weights = null): int
    {
        foreach (self::normalizeWeights($weights) as $band) {
            if ($position >= $band['from'] && $position <= $band['to']) {
                return $band['points'];
            }
        }

        return 0;
    }

    public static function maxScoreForCount(int $questionCount, ?array $weights = null): int
    {
        $total = 0;

        for ($position = 1; $position <= $questionCount; $position++) {
            $total += self::weightForPosition($position, $weights);
        }

        return $total;
    }

    /**
     * Pure QCM scorer. Answers and key may be ordered lists or maps keyed by
     * question id; weights are applied by question order (easiest to hardest).
     */
    public static function scoreQcm(array $answers, array $key, ?array $weights = null): int
    {
        $score = 0;
        $position = 0;

        foreach ($key as $questionKey => $correct) {
            $position++;
            $selected = array_key_exists($questionKey, $answers)
                ? $answers[$questionKey]
                : ($answers[$position - 1] ?? null);

            if (is_array($selected)) {
                $selected = $selected['option_id'] ?? $selected['answer'] ?? $selected['label'] ?? null;
            }

            if (is_array($correct)) {
                $correct = $correct['option_id'] ?? $correct['answer'] ?? $correct['label'] ?? null;
            }

            if ($selected !== null && $correct !== null && (string) $selected === (string) $correct) {
                $score += self::weightForPosition($position, $weights);
            }
        }

        return $score;
    }

    public static function cefrQcm(int $score): string
    {
        return self::bandLabel('qcm', $score);
    }

    public static function cefrExpression(int $grade): string
    {
        return self::bandLabel('expression', $grade);
    }

    public static function nclc(string $skill, int $score): int|string
    {
        $key = self::nclcKey($skill);

        foreach (config('tcf_results.nclc.'.$key, []) as $band) {
            if ($score >= $band['min'] && $score <= $band['max']) {
                return (int) $band['nclc'];
            }
        }

        return (string) config('tcf_results.nclc_below_minimum', '< NCLC 4');
    }

    public static function gapToNext(string $skill, int $score): array
    {
        $section = self::section($skill);
        $expression = in_array($section, ['EE', 'EO'], true);
        $cefrBands = config('tcf_results.cefr.'.($expression ? 'expression' : 'qcm'), []);

        $currentCefr = $expression ? self::cefrExpression($score) : self::cefrQcm($score);
        $nextCefr = null;
        $cefrPoints = null;
        $found = false;

        foreach ($cefrBands as $band) {
            if ($found) {
                $nextCefr = $band['label'];
                $cefrPoints = max(0, $band['min'] - $score);
                break;
            }

            if ($band['label'] === $currentCefr) {
                $found = true;
            }
        }

        $currentNclc = self::nclc($skill, $score);
        $nextNclc = null;
        $nclcPoints = null;

        if ($currentNclc === '< NCLC 4' || $currentNclc === config('tcf_results.nclc_below_minimum')) {
            $nextNclc = 4;
        } elseif ((int) $currentNclc < 10) {
            $nextNclc = (int) $currentNclc + 1;
        }

        if ($nextNclc !== null) {
            $key = self::nclcKey($skill);
            foreach (config('tcf_results.nclc.'.$key, []) as $band) {
                if ((int) $band['nclc'] === $nextNclc) {
                    $nclcPoints = max(0, $band['min'] - $score);
                    break;
                }
            }
        }

        return [
            'cefr' => ['current' => $currentCefr, 'next' => $nextCefr, 'points' => $cefrPoints],
            'nclc' => ['current' => $currentNclc, 'next' => $nextNclc, 'points' => $nclcPoints],
            'next_cefr' => $nextCefr,
            'cefr_points' => $cefrPoints,
            'next_nclc' => $nextNclc,
            'nclc_points' => $nclcPoints,
        ];
    }

    public static function checkEligibility(array $results): bool
    {
        $normalized = [];

        foreach ($results as $skill => $result) {
            $section = self::section((string) $skill);
            if (! in_array($section, ['CO', 'CE', 'EE', 'EO'], true)) {
                continue;
            }

            if (is_array($result)) {
                $value = $result['nclc'] ?? self::nclc($skill, (int) ($result['score'] ?? 0));
            } else {
                $value = self::nclc($skill, (int) $result);
            }

            $normalized[$section] = self::nclcValue($value);
        }

        foreach (['CO', 'CE', 'EE', 'EO'] as $section) {
            if (! isset($normalized[$section]) || $normalized[$section] < (int) config('tcf_results.target_nclc', 7)) {
                return false;
            }
        }

        return true;
    }

    public static function section(string $skill): string
    {
        $value = strtolower(trim($skill));

        return match ($value) {
            'co', 'listening', 'orale', 'comprehension-orale', 'comprehension_orale' => 'CO',
            'ce', 'reading', 'ecrite', 'comprehension-ecrite', 'comprehension_ecrite', 'grammar' => 'CE',
            'ee', 'writing', 'ecriture', 'expression-ecrite', 'expression_ecrite' => 'EE',
            'eo', 'speaking', 'oral', 'expression-orale', 'expression_orale' => 'EO',
            default => strtoupper($value),
        };
    }

    public static function isExpressionSkill(string $skill): bool
    {
        return in_array(self::section($skill), ['EE', 'EO'], true);
    }

    public static function sectionLabel(string $skill): string
    {
        $section = self::section($skill);

        return config('tcf_results.sections.'.$section.'.label', $section);
    }

    public static function maxScore(string $skill): int
    {
        return self::isExpressionSkill($skill)
            ? (int) config('tcf_results.expression.max', 20)
            : (int) config('tcf_results.qcm_max', 699);
    }

    public static function bandBreakdown(array $correctPositions, int $questionCount, ?array $weights = null): array
    {
        $correctLookup = array_fill_keys(array_map('intval', $correctPositions), true);
        $bands = [];

        foreach (self::normalizeWeights($weights) as $band) {
            if ($band['from'] > $questionCount) {
                continue;
            }

            $to = min($band['to'], $questionCount);
            $count = max(0, $to - $band['from'] + 1);
            $correct = 0;

            for ($position = $band['from']; $position <= $to; $position++) {
                if (isset($correctLookup[$position])) {
                    $correct++;
                }
            }

            $bands[] = [
                'level' => $band['level'],
                'from' => $band['from'],
                'to' => $to,
                'points_each' => $band['points'],
                'correct' => $correct,
                'total' => $count,
                'points' => $correct * $band['points'],
                'max_points' => $count * $band['points'],
            ];
        }

        return $bands;
    }

    public static function nclcValue(int|string|null $value): int
    {
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return (int) $value;
        }

        return 0;
    }

    private static function bandLabel(string $type, int $value): string
    {
        foreach (config('tcf_results.cefr.'.$type, []) as $band) {
            if ($value >= $band['min'] && $value <= $band['max']) {
                return (string) $band['label'];
            }
        }

        $bands = config('tcf_results.cefr.'.$type, []);
        if ($bands === []) {
            return '';
        }

        return $value < $bands[0]['min']
            ? (string) $bands[0]['label']
            : (string) $bands[count($bands) - 1]['label'];
    }

    private static function nclcKey(string $skill): string
    {
        return match (self::section($skill)) {
            'CO' => 'co',
            'CE' => 'ce',
            'EE' => 'ee',
            'EO' => 'eo',
            default => 'co',
        };
    }
}
