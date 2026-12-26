<?php

namespace App\Console\Commands;

use App\Models\Enrollment;
use App\Services\Invoices\InvoiceService;
use Illuminate\Console\Command;

class GenerateInvoices extends Command
{
    protected $signature = 'invoices:generate {--email : Envoyer aussi les factures non encore envoyées}';

    protected $description = 'Generate PDF invoices for all confirmed payments';

    public function handle(InvoiceService $invoices): int
    {
        $generated = 0;
        $emailed = 0;

        Enrollment::query()
            ->whereIn('payment_status', ['paid', 'partially_refunded', 'refunded'])
            ->with(['user', 'plan'])
            ->orderBy('id')
            ->chunkById(100, function ($enrollments) use ($invoices, &$generated, &$emailed): void {
                foreach ($enrollments as $enrollment) {
                    if ($invoices->generate($enrollment) !== null) {
                        $generated++;
                    }

                    if ($this->option('email') && $enrollment->invoice_emailed_at === null) {
                        if ($invoices->email($enrollment)) {
                            $emailed++;
                        }
                    }
                }
            });

        $this->info($generated.' facture(s) générée(s).');
        if ($this->option('email')) {
            $this->info($emailed.' facture(s) envoyée(s) par e-mail.');
        }

        return self::SUCCESS;
    }
}
