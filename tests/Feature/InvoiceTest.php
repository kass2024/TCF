<?php

namespace Tests\Feature;

use App\Mail\PaymentInvoiceMail;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\Invoices\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_confirmed_payment_generates_a_pdf_invoice_and_emails_it(): void
    {
        Mail::fake();
        Storage::fake('local');
        [$user, $enrollment] = $this->paidCheckout();

        $mail = Mail::sent(PaymentInvoiceMail::class)->first();
        $this->assertNotNull($mail);
        $this->assertTrue($mail->hasTo($user->email));
        $this->assertTrue($mail->enrollment->is($enrollment));
        $this->assertCount(1, $mail->attachments());
        $this->assertStringContainsString('facture-', $mail->filename);
        $this->assertNotNull($enrollment->refresh()->invoice_emailed_at);

        $path = app(InvoiceService::class)->path($enrollment);
        Storage::disk('local')->assertExists($path);
        $pdf = Storage::disk('local')->get($path);
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('facture', $mail->render());
        $this->assertStringContainsString('/Type /Page', $pdf);
        $this->assertStringContainsString('/Subtype /Image', $pdf);
        $this->assertStringContainsString('/XObject << /Logo', $pdf);
        $this->assertStringContainsString('startxref', $pdf);
    }

    public function test_a_duplicate_settlement_does_not_email_the_invoice_twice(): void
    {
        Mail::fake();
        Storage::fake('local');
        [, $enrollment] = $this->paidCheckout();

        app(EnrollmentService::class)->activateFromCheckoutSession([
            'id' => 'cs_invoice_paid',
            'payment_status' => 'paid',
            'amount_total' => $enrollment->payment_amount_minor,
            'currency' => 'cad',
            'payment_intent' => 'pi_invoice_paid',
        ]);

        Mail::assertSent(PaymentInvoiceMail::class, 1);
    }

    public function test_a_member_can_download_their_own_invoice_but_not_another_clients(): void
    {
        Mail::fake();
        Storage::fake('local');
        [$user, $enrollment] = $this->paidCheckout();
        Storage::disk('local')->delete(app(InvoiceService::class)->path($enrollment));

        $this->signIn($user);
        $response = $this->get(route('member.invoices.download', $enrollment));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment; filename=', (string) $response->headers->get('Content-Disposition'));

        $preview = $this->get(route('member.invoices.preview', $enrollment));
        $preview->assertOk();
        $preview->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('inline;', (string) $preview->headers->get('Content-Disposition'));

        $other = User::factory()->create();
        $this->signIn($other);
        $this->get(route('member.invoices.download', $enrollment))->assertNotFound();
        $this->get(route('member.invoices.preview', $enrollment))->assertNotFound();

        $pending = app(EnrollmentService::class)->startPending($other, $this->makePlan(), 'stripe');
        $this->get(route('member.invoices.download', $pending))->assertNotFound();
        $this->get(route('member.invoices.preview', $pending))->assertNotFound();
    }

    public function test_an_admin_can_download_and_resend_a_client_invoice(): void
    {
        Mail::fake();
        Storage::fake('local');
        [$user, $enrollment] = $this->paidCheckout();
        $admin = User::factory()->admin()->create();
        $this->signIn($admin);

        $this->get(route('admin.invoices.download', $enrollment))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $preview = $this->get(route('admin.invoices.preview', $enrollment));
        $preview->assertOk();
        $preview->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('inline;', (string) $preview->headers->get('Content-Disposition'));

        $this->post(route('admin.invoices.email', $enrollment))
            ->assertRedirect()
            ->assertSessionHas('status');

        Mail::assertSent(PaymentInvoiceMail::class, 2);
        Mail::assertSent(PaymentInvoiceMail::class, fn (PaymentInvoiceMail $mail) => $mail->hasTo($user->email));
    }

    public function test_the_backfill_command_prepares_invoices_for_existing_payments(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $enrollment = $this->enroll($user, $this->makePlan(), [
            'payment_provider' => 'stripe',
            'payment_status' => 'paid',
            'paid_at' => now()->subDays(3),
        ]);

        $this->artisan('invoices:generate')->assertSuccessful();

        Storage::disk('local')->assertExists(app(InvoiceService::class)->path($enrollment));
    }

    public function test_member_billing_page_lists_the_invoice_download_link(): void
    {
        Mail::fake();
        Storage::fake('local');
        [$user, $enrollment] = $this->paidCheckout();
        $this->signIn($user);

        $this->get(route('member.billing'))
            ->assertOk()
            ->assertSee(route('member.invoices.download', $enrollment), false)
            ->assertSee(route('member.invoices.preview', $enrollment), false)
            ->assertSee('Aperçu')
            ->assertSee('Facture PDF');
    }

    private function paidCheckout(): array
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['price_cents' => 12000, 'currency' => 'cad']);
        $enrollments = app(EnrollmentService::class);
        $enrollment = $enrollments->startPending($user, $plan, 'stripe', ['payment_mode' => 'test']);
        $enrollment->forceFill(['stripe_checkout_session_id' => 'cs_invoice_paid'])->save();

        $settled = $enrollments->activateFromCheckoutSession([
            'id' => 'cs_invoice_paid',
            'payment_status' => 'paid',
            'amount_total' => 12000,
            'currency' => 'cad',
            'payment_intent' => 'pi_invoice_paid',
        ]);

        return [$user, $settled->refresh()];
    }
}
