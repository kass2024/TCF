<?php

namespace App\Console\Commands;

use App\Services\Referrals\ReferralService;
use Illuminate\Console\Command;

class ApproveReferralCommissions extends Command
{
    protected $signature = 'referrals:approve';

    protected $description = 'Approve referral commissions whose holding period has ended';

    public function handle(ReferralService $referrals): int
    {
        $count = $referrals->maturePending();

        $this->info($count.' commission(s) de parrainage validée(s).');

        return self::SUCCESS;
    }
}
