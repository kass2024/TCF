<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactAndPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_validates_and_stores_a_message(): void
    {
        Mail::fake();

        $this->post(route('contact.preview', 'contactez-nous'), [
            'name' => 'Amina Test',
            'email' => 'amina@example.com',
            'subject' => 'Question sur un forfait',
            'message' => 'Bonjour, je souhaite des informations sur le forfait.',
        ])
            ->assertRedirect(route('page', 'contactez-nous'))
            ->assertSessionHas('contact_success');

        $message = ContactMessage::sole();
        $this->assertSame('Amina Test', $message->name);
        $this->assertSame('amina@example.com', $message->email);
        $this->assertSame('Question sur un forfait', $message->subject);
        $this->assertSame('contactez-nous', $message->slug);

        $this->get(route('page', 'contactez-nous'))
            ->assertOk()
            ->assertSee('Votre message a bien été envoyé');
    }

    public function test_contact_form_rejects_invalid_input(): void
    {
        $this->from(route('page', 'contactez-nous'))
            ->post(route('contact.preview', 'contactez-nous'), [
                'name' => '',
                'email' => 'not-an-email',
                'subject' => '',
                'message' => '',
            ])
            ->assertRedirect(route('page', 'contactez-nous'))
            ->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_footer_links_to_all_three_policies_and_support_contact(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('page', 'mentions-legales-et-cgu'), false)
            ->assertSee(route('page', 'politique-de-confidentialite'), false)
            ->assertSee(route('page', 'politique-de-retour'), false)
            ->assertSee('mailto:'.config('tcf.email'), false)
            ->assertSee(route('page', 'contactez-nous'), false)
            ->assertSee('Paiement unique')
            ->assertSee('sans renouvellement automatique');
    }

    public function test_legal_pages_explain_sales_delivery_and_billing_frequency(): void
    {
        $this->get(route('page', 'mentions-legales-et-cgu'))
            ->assertOk()
            ->assertSee('Conditions d’utilisation (CGU)')
            ->assertSee('Services proposés et livraison')
            ->assertSee('Prix, paiement et facturation')
            ->assertSee('sans renouvellement automatique')
            ->assertSee('Dodo Payments');

        $this->get(route('page', 'politique-de-retour'))
            ->assertOk()
            ->assertSee('Politique de remboursement et d’annulation')
            ->assertSee('Produits vendus et accès')
            ->assertSee('Prix et facturation')
            ->assertSee('paiement unique et non récurrent')
            ->assertSee('14 jours');

        $this->get(route('page', 'politique-de-confidentialite'))
            ->assertOk()
            ->assertSee('Paiement et prestataires')
            ->assertSee('Dodo Payments')
            ->assertSee(config('tcf.email'));
    }

    public function test_plan_catalog_matches_dodo_products_and_prices(): void
    {
        $expected = [
            'essentiel' => ['Formation Essentiel', 25999, 45],
            'progression' => ['Formation Progression', 47999, 75],
            'intensif' => ['Formation Intensif', 69999, 120],
            'bronze' => ['Entraînement Express', 999, 7],
            'silver' => ['Entraînement Essentiel', 2799, 30],
            'gold' => ['Entraînement Intensif', 4599, 60],
        ];

        $this->seed(\Database\Seeders\PlanSeeder::class);

        foreach ($expected as $slug => [$name, $price, $days]) {
            $plan = Plan::whereSlug($slug)->firstOrFail();
            $this->assertSame($name, $plan->name);
            $this->assertSame($price, $plan->price_cents);
            $this->assertSame($days, $plan->duration_days);
            $this->assertSame('cad', $plan->currency);
        }
    }

    public function test_admin_can_read_contact_messages(): void
    {
        ContactMessage::create([
            'name' => 'Client Test',
            'email' => 'client@example.com',
            'subject' => 'Assistance',
            'message' => 'Merci de me répondre.',
            'slug' => 'contactez-nous',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.messages'))
            ->assertOk()
            ->assertSee('Client Test')
            ->assertSee('client@example.com')
            ->assertSee('Assistance');
    }
}
