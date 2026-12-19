<?php

use App\Support\TcfScoring;

if (! function_exists('scoreQcm')) {
    function scoreQcm(array $answers, array $key, ?array $weights = null): int
    {
        return TcfScoring::scoreQcm($answers, $key, $weights);
    }
}

if (! function_exists('cefrQcm')) {
    function cefrQcm(int $score): string
    {
        return TcfScoring::cefrQcm($score);
    }
}

if (! function_exists('cefrExpression')) {
    function cefrExpression(int $grade): string
    {
        return TcfScoring::cefrExpression($grade);
    }
}

if (! function_exists('nclc')) {
    function nclc(string $skill, int $score): int|string
    {
        return TcfScoring::nclc($skill, $score);
    }
}

if (! function_exists('gapToNext')) {
    function gapToNext(string $skill, int $score): array
    {
        return TcfScoring::gapToNext($skill, $score);
    }
}

if (! function_exists('checkEligibility')) {
    function checkEligibility(array $results): bool
    {
        return TcfScoring::checkEligibility($results);
    }
}
