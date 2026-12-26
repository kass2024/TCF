<?php

namespace App\Http\Controllers\Admin;

use App\Models\Enrollment;
use App\Services\Invoices\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InvoiceController
{
    public function download(Enrollment $enrollment, InvoiceService $invoices): BinaryFileResponse
    {
        abort_unless($enrollment->isInvoiceEligible(), 404);

        return $invoices->downloadResponse($enrollment);
    }

    public function preview(Enrollment $enrollment, InvoiceService $invoices): BinaryFileResponse
    {
        abort_unless($enrollment->isInvoiceEligible(), 404);

        return $invoices->previewResponse($enrollment);
    }

    public function email(Enrollment $enrollment, InvoiceService $invoices): RedirectResponse
    {
        abort_unless($enrollment->isInvoiceEligible(), 404);

        $sent = $invoices->email($enrollment, true);
        if (! $sent) {
            return back()->withErrors(['invoice' => 'Impossible d’envoyer la facture par e-mail pour ce paiement.']);
        }

        return back()->with('status', 'Facture envoyée à '.($enrollment->user?->email ?? 'le client').'.');
    }
}
