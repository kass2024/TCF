<?php

namespace App\Mail;

use App\Models\Enrollment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Storage;

class PaymentInvoiceMail extends Mailable
{
    public function __construct(
        public readonly Enrollment $enrollment,
        public readonly string $invoicePath,
        public readonly string $filename,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre facture '.$this->enrollment->invoiceNumber().' — Réussir TCF Canada',
        );
    }

    public function content(): Content
    {
        $this->enrollment->loadMissing(['user', 'plan']);

        return new Content(
            view: 'emails.payment-invoice',
            with: [
                'enrollment' => $this->enrollment,
                'plan' => $this->enrollment->plan,
                'user' => $this->enrollment->user,
                'invoiceNumber' => $this->enrollment->invoiceNumber(),
                'amount' => Enrollment::formatMoney(
                    (int) ($this->enrollment->payment_amount_minor ?? $this->enrollment->amount_cents),
                    (string) ($this->enrollment->payment_currency ?? $this->enrollment->currency),
                ),
            ],
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromPath(Storage::disk('local')->path($this->invoicePath))
                ->as($this->filename)
                ->withMime('application/pdf'),
        ];
    }
}
