<?php

namespace App\Services\Invoices;

use App\Mail\PaymentInvoiceMail;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InvoiceService
{
    public function __construct(private readonly InvoicePdfRenderer $renderer) {}

    public function path(Enrollment $enrollment): string
    {
        return 'invoices/facture-'.$enrollment->invoiceNumber().'.pdf';
    }

    public function filename(Enrollment $enrollment): string
    {
        return 'facture-'.$enrollment->invoiceNumber().'.pdf';
    }

    public function generate(Enrollment $enrollment): ?string
    {
        if (! $enrollment->isInvoiceEligible()) {
            return null;
        }

        $path = $this->path($enrollment);
        Storage::disk('local')->put($path, $this->renderer->render($enrollment));

        return $path;
    }

    public function ensure(Enrollment $enrollment): ?string
    {
        if (! $enrollment->isInvoiceEligible()) {
            return null;
        }

        $path = $this->path($enrollment);
        if (! Storage::disk('local')->exists($path)) {
            $this->generate($enrollment);
        }

        return $path;
    }

    public function downloadResponse(Enrollment $enrollment): BinaryFileResponse
    {
        $path = $this->ensure($enrollment);
        abort_if($path === null, 404);

        return response()->download(Storage::disk('local')->path($path), $this->filename($enrollment), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function email(Enrollment $enrollment, bool $force = false): bool
    {
        if (! $enrollment->isInvoiceEligible()) {
            return false;
        }

        $enrollment->loadMissing(['user', 'plan']);
        $user = $enrollment->user;
        if ($user === null || ! is_string($user->email) || $user->email === '') {
            return false;
        }

        if (! $force && $enrollment->invoice_emailed_at !== null) {
            return false;
        }

        $path = $this->ensure($enrollment);
        if ($path === null) {
            return false;
        }

        try {
            Mail::to($user->email)->send(new PaymentInvoiceMail($enrollment, $path, $this->filename($enrollment)));
        } catch (\Throwable $exception) {
            Log::warning('Payment invoice email could not be sent', [
                'enrollment_id' => $enrollment->id,
                'email' => $user->email,
                'message' => $exception->getMessage(),
            ]);

            return false;
        }

        $enrollment->forceFill(['invoice_emailed_at' => now()])->saveQuietly();

        return true;
    }
}
