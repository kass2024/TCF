<?php

namespace Tests\Unit;

use App\Support\TcfScoring;
use Tests\TestCase;

class TcfScoringTest extends TestCase
{
    public function test_cefr_qcm_band_boundaries(): void
    {
        $this->assertSame('A1 non atteint', TcfScoring::cefrQcm(100));
        $this->assertSame('A1', TcfScoring::cefrQcm(101));
        $this->assertSame('A2', TcfScoring::cefrQcm(299));
        $this->assertSame('B1', TcfScoring::cefrQcm(300));
        $this->assertSame('B2', TcfScoring::cefrQcm(499));
        $this->assertSame('C1', TcfScoring::cefrQcm(599));
        $this->assertSame('C2', TcfScoring::cefrQcm(600));
        $this->assertSame('C2', TcfScoring::cefrQcm(699));
    }

    public function test_cefr_expression_band_boundaries(): void
    {
        $this->assertSame('A1 non atteint', TcfScoring::cefrExpression(0));
        $this->assertSame('A1', TcfScoring::cefrExpression(1));
        $this->assertSame('A2', TcfScoring::cefrExpression(5));
        $this->assertSame('B1', TcfScoring::cefrExpression(6));
        $this->assertSame('B2', TcfScoring::cefrExpression(13));
        $this->assertSame('C1', TcfScoring::cefrExpression(17));
        $this->assertSame('C2', TcfScoring::cefrExpression(18));
        $this->assertSame('C2', TcfScoring::cefrExpression(20));
    }

    public function test_nclc_co_thresholds(): void
    {
        $this->assertSame('< NCLC 4', TcfScoring::nclc('listening', 330));
        $this->assertSame(4, TcfScoring::nclc('listening', 331));
        $this->assertSame(6, TcfScoring::nclc('listening', 457));
        $this->assertSame(7, TcfScoring::nclc('listening', 458));
        $this->assertSame(7, TcfScoring::nclc('listening', 502));
        $this->assertSame(8, TcfScoring::nclc('listening', 503));
        $this->assertSame(10, TcfScoring::nclc('listening', 549));
        $this->assertSame(10, TcfScoring::nclc('listening', 699));
    }

    public function test_nclc_ce_thresholds(): void
    {
        $this->assertSame('< NCLC 4', TcfScoring::nclc('reading', 341));
        $this->assertSame(4, TcfScoring::nclc('reading', 342));
        $this->assertSame(6, TcfScoring::nclc('reading', 452));
        $this->assertSame(7, TcfScoring::nclc('reading', 453));
        $this->assertSame(7, TcfScoring::nclc('reading', 498));
        $this->assertSame(8, TcfScoring::nclc('reading', 499));
        $this->assertSame(9, TcfScoring::nclc('reading', 524));
        $this->assertSame(10, TcfScoring::nclc('reading', 549));
    }

    public function test_nclc_expression_thresholds(): void
    {
        $this->assertSame('< NCLC 4', TcfScoring::nclc('writing', 3));
        $this->assertSame(4, TcfScoring::nclc('writing', 4));
        $this->assertSame(5, TcfScoring::nclc('writing', 6));
        $this->assertSame(6, TcfScoring::nclc('writing', 7));
        $this->assertSame(7, TcfScoring::nclc('speaking', 10));
        $this->assertSame(8, TcfScoring::nclc('speaking', 12));
        $this->assertSame(9, TcfScoring::nclc('speaking', 15));
        $this->assertSame(10, TcfScoring::nclc('speaking', 16));
        $this->assertSame(10, TcfScoring::nclc('speaking', 20));
    }

    public function test_score_qcm_weighted_cases(): void
    {
        $key = array_fill(0, 39, 'A');

        $allCorrect = array_fill(0, 39, 'A');
        $this->assertSame(699, TcfScoring::scoreQcm($allCorrect, $key));

        $allWrong = array_fill(0, 39, 'B');
        $this->assertSame(0, TcfScoring::scoreQcm($allWrong, $key));

        $unanswered = array_fill(0, 39, null);
        $this->assertSame(0, TcfScoring::scoreQcm($unanswered, $key));

        $first29 = array_merge(array_fill(0, 29, 'A'), array_fill(0, 10, 'B'));
        $this->assertSame(411, TcfScoring::scoreQcm($first29, $key));
    }

    public function test_prompt_test_cases(): void
    {
        $key = array_fill(0, 39, 'A');

        $co = TcfScoring::scoreQcm(
            array_merge(array_fill(0, 29, 'A'), array_fill(0, 10, 'B')),
            $key,
        );
        $this->assertSame(411, $co);
        $this->assertSame('B2', TcfScoring::cefrQcm($co));
        $this->assertSame(6, TcfScoring::nclc('listening', $co));
        $this->assertSame(47, TcfScoring::gapToNext('listening', $co)['nclc_points']);

        $ce = TcfScoring::scoreQcm(array_fill(0, 39, 'A'), $key);
        $this->assertSame(699, $ce);
        $this->assertSame('C2', TcfScoring::cefrQcm($ce));
        $this->assertSame(10, TcfScoring::nclc('reading', $ce));

        $this->assertSame('C1', TcfScoring::cefrExpression(17));
        $this->assertSame(10, TcfScoring::nclc('writing', 17));
        $this->assertSame('C2', TcfScoring::cefrExpression(18));
        $this->assertSame(10, TcfScoring::nclc('speaking', 18));
    }

    public function test_gap_to_next_matches_site_example(): void
    {
        $gap = TcfScoring::gapToNext('reading', 487);

        $this->assertSame(12, $gap['nclc_points']);
        $this->assertSame(8, $gap['next_nclc']);
        $this->assertSame(13, $gap['cefr_points']);
        $this->assertSame('C1', $gap['next_cefr']);
    }

    public function test_eligibility_requires_nclc7_in_all_four_sections(): void
    {
        $this->assertTrue(TcfScoring::checkEligibility([
            'listening' => 500,
            'reading' => 500,
            'writing' => 12,
            'speaking' => 12,
        ]));

        $this->assertFalse(TcfScoring::checkEligibility([
            'listening' => 500,
            'reading' => 500,
            'writing' => 9,
            'speaking' => 12,
        ]));

        $this->assertFalse(TcfScoring::checkEligibility([
            'listening' => 500,
            'reading' => 500,
            'writing' => 12,
        ]));
    }
}
