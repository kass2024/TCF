<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\User;
use App\Support\TcfScoring;

class TcfProfileService
{
    private const SECTIONS = ['CO', 'CE', 'EE', 'EO'];

    public function profile(User $user, bool $best = false): array
    {
        $attempts = $user->attempts()
            ->with('test')
            ->where('status', Attempt::STATUS_SUBMITTED)
            ->whereNotNull('score')
            ->whereIn('section', self::SECTIONS)
            ->get();

        $rows = [];

        foreach (self::SECTIONS as $section) {
            $sectionAttempts = $attempts->where('section', $section);
            if ($sectionAttempts->isEmpty()) {
                continue;
            }

            $attempt = $best
                ? $sectionAttempts->sortByDesc(fn (Attempt $item) => (int) $item->score)->first()
                : $sectionAttempts->sortByDesc(fn (Attempt $item) => [
                    ($item->completed_at ?? $item->submitted_at)?->timestamp ?? 0,
                    $item->id,
                ])->first();

            $rows[$section] = $this->row($section, $attempt);
        }

        $missing = [];
        foreach (self::SECTIONS as $section) {
            if (! isset($rows[$section])) {
                $missing[] = [
                    'section' => $section,
                    'label' => config('tcf_results.sections.'.$section.'.label', $section),
                    'url' => route('member.tests', ['skill' => config('tcf_results.sections.'.$section.'.skill', '')]),
                ];
            }
        }

        $lowest = null;
        foreach ($rows as $section => $row) {
            if ($lowest === null || TcfScoring::nclcValue($row['nclc']) < TcfScoring::nclcValue($rows[$lowest]['nclc'])) {
                $lowest = $section;
            }
        }

        $scoresForEligibility = [];
        foreach ($rows as $section => $row) {
            $scoresForEligibility[$section] = ['score' => $row['score'], 'nclc' => $row['nclc']];
        }

        return [
            'rows' => $rows,
            'missing' => $missing,
            'complete' => count($rows) === count(self::SECTIONS),
            'eligible' => TcfScoring::checkEligibility($scoresForEligibility),
            'lowest_section' => $lowest,
            'lowest_label' => $lowest ? $rows[$lowest]['label'] : null,
            'target_nclc' => (int) config('tcf_results.target_nclc', 7),
            'mode' => $best ? 'best' : 'latest',
        ];
    }

    public function history(User $user): array
    {
        $attempts = $user->attempts()
            ->with('test')
            ->where('status', Attempt::STATUS_SUBMITTED)
            ->whereNotNull('score')
            ->whereIn('section', self::SECTIONS)
            ->orderBy('completed_at')
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get()
            ->groupBy('section');

        $history = [];

        foreach (self::SECTIONS as $section) {
            $items = $attempts->get($section, collect())->map(fn (Attempt $attempt) => [
                'id' => $attempt->id,
                'title' => $attempt->test?->title ?? 'Série archivée',
                'score' => (int) $attempt->score,
                'total' => (int) ($attempt->total ?? TcfScoring::maxScore($section)),
                'cefr' => $attempt->cefr,
                'nclc' => $attempt->nclc,
                'completed_at' => ($attempt->completed_at ?? $attempt->submitted_at)?->toIso8601String(),
                'label' => ($attempt->completed_at ?? $attempt->submitted_at)?->translatedFormat('j M Y'),
                'url' => route('member.result', $attempt),
            ])->values()->all();

            $history[$section] = [
                'section' => $section,
                'label' => config('tcf_results.sections.'.$section.'.label', $section),
                'items' => $items,
                'latest' => $items === [] ? null : $items[count($items) - 1],
            ];
        }

        return $history;
    }

    private function row(string $section, Attempt $attempt): array
    {
        $score = (int) $attempt->score;
        $total = (int) ($attempt->total ?? TcfScoring::maxScore($section));
        $cefr = $attempt->cefr ?: (in_array($section, ['EE', 'EO'], true)
            ? TcfScoring::cefrExpression($score)
            : TcfScoring::cefrQcm($score));
        $nclc = $attempt->nclc ?: (string) TcfScoring::nclc($section, $score);
        $target = (int) config('tcf_results.target_nclc', 7);

        return [
            'section' => $section,
            'label' => config('tcf_results.sections.'.$section.'.label', $section),
            'skill' => config('tcf_results.sections.'.$section.'.skill', ''),
            'attempt_id' => $attempt->id,
            'test_title' => $attempt->test?->title,
            'score' => $score,
            'total' => $total,
            'cefr' => $cefr,
            'nclc' => $nclc,
            'target_nclc_met' => TcfScoring::nclcValue($nclc) >= $target,
            'completed_at' => ($attempt->completed_at ?? $attempt->submitted_at)?->toIso8601String(),
            'date' => ($attempt->completed_at ?? $attempt->submitted_at)?->translatedFormat('j M Y'),
            'url' => route('member.result', $attempt),
            'certificate_url' => route('member.certificate', $attempt),
        ];
    }
}
