<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Services\Invoices\InvoiceService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InvoiceController
{
    public function download(Request $request, Enrollment $enrollment, InvoiceService $invoices): BinaryFileResponse
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isInvoiceEligible(), 404);

        return $invoices->downloadResponse($enrollment);
    }

    public function preview(Request $request, Enrollment $enrollment, InvoiceService $invoices): BinaryFileResponse
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isInvoiceEligible(), 404);

        return $invoices->previewResponse($enrollment);
    }
}
