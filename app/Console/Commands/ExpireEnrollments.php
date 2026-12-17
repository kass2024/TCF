<?php

namespace App\Console\Commands;

use App\Models\Enrollment;
use Illuminate\Console\Command;

class ExpireEnrollments extends Command
{
    protected $signature = 'enrollments:expire';

    protected $description = 'Mark active enrollments whose access date has passed as expired';

    public function handle(): int
    {
        $count = Enrollment::where('status', Enrollment::STATUS_ACTIVE)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => Enrollment::STATUS_EXPIRED]);

        $this->info($count.' inscription(s) expirée(s).');

        return self::SUCCESS;
    }
}
