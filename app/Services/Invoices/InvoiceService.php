<?php

namespace App\Services\Invoices;

use App\Mail\PaymentInvoiceMail;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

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
        $disk = Storage::disk('local');

        try {
            $written = $disk->put($path, $this->renderer->render($enrollment));
        } catch (\Throwable $exception) {
            Log::error('Invoice PDF could not be written', [
                'enrollment_id' => $enrollment->id,
                'path' => $path,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

        return $written !== false && $disk->exists($path) ? $path : null;
    }

    public function ensure(Enrollment $enrollment): ?string
    {
        if (! $enrollment->isInvoiceEligible()) {
            return null;
        }

        $path = $this->path($enrollment);
        $disk = Storage::disk('local');
        if (! $disk->exists($path) && $this->generate($enrollment) === null) {
            return null;
        }

        return $disk->exists($path) ? $path : null;
    }

    public function downloadResponse(Enrollment $enrollment): BinaryFileResponse
    {
        $path = $this->ensure($enrollment);
        abort_if($path === null, 404);

        $fullPath = Storage::disk('local')->path($path);
        abort_unless(is_file($fullPath) && is_readable($fullPath), 404);

        return response()->download($fullPath, $this->filename($enrollment), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function previewResponse(Enrollment $enrollment): BinaryFileResponse
    {
        $path = $this->ensure($enrollment);
        abort_if($path === null, 404);

        $fullPath = Storage::disk('local')->path($path);
        abort_unless(is_file($fullPath) && is_readable($fullPath), 404);

        $response = response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $this->filename($enrollment));

        return $response;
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
