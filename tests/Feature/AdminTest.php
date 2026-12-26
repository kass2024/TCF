<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_student_cannot_access_the_admin_area(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/admin')->assertForbidden();
        $this->actingAs($student)->get('/admin/inscriptions')->assertForbidden();
        $this->get(route('admin.customers'))->assertForbidden();
        $this->get(route('admin.settings'))->assertForbidden();
        $this->patch(route('admin.payments.mopay.update'), ['mopay_receiver' => '0788000111'])->assertForbidden();
        $this->assertDatabaseCount('payment_settings', 0);
    }

    public function test_an_administrator_can_view_the_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Tableau de bord')
            ->assertSee('aria-label="Menu d’administration"', false)
            ->assertSee(route('admin.settings'), false)
            ->assertDontSee('id="member-content"', false);

        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_administrators_can_find_customers_with_and_without_a_purchase(): void
    {
        $admin = User::factory()->admin()->create();
        $unpaid = User::factory()->create(['name' => 'Candidate sans achat', 'phone' => '0788000444']);
        $paid = User::factory()->create(['name' => 'Candidate avec achat']);
        $plan = $this->makePlan(['name' => 'Premium']);
        $this->enroll($paid, $plan, ['payment_provider' => 'stripe', 'payment_status' => 'paid']);

        $this->actingAs($admin)->get(route('admin.customers'))->assertOk()
            ->assertSee($unpaid->name)->assertSee($paid->name)->assertSee($plan->name)
            ->assertSee(route('admin.payments.transactions', ['q' => $paid->email]), false)
            ->assertViewHas('customers', fn ($customers) => ! $customers->getCollection()->contains('id', $admin->id));
        $this->get(route('admin.customers', ['access' => 'active']))->assertOk()
            ->assertSee($paid->name)->assertDontSee($unpaid->name);
        $this->get(route('admin.customers', ['q' => '0788000444']))->assertOk()
            ->assertSee($unpaid->name)->assertDontSee($paid->name);
    }

    public function test_an_administrator_can_set_the_mopay_receiving_number(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.payments.mopay.update'), ['mopay_receiver' => '+1 202 555 0100'])
            ->assertSessionHasErrors('mopay_receiver');
        $this->assertDatabaseCount('payment_settings', 0);

        $this->patch(route('admin.payments.mopay.update'), ['mopay_receiver' => '+250 788 000 111'])
            ->assertRedirect(route('admin.settings').'#mopay-settings');
        $this->assertDatabaseHas('payment_settings', [
            'id' => PaymentSetting::CURRENT,
            'mopay_receiver' => '250788000111',
            'updated_by' => $admin->id,
        ]);
        $this->get(route('admin.settings'))->assertOk()->assertSee('250788000111');
    }

    public function test_only_an_administrator_can_assign_tests_to_packages(): void
    {
        $test = $this->makeTest();
        $plan = $this->makePlan(['name' => 'Premium']);
        $settings = ['plan_access' => 'selected', 'plan_ids' => [$plan->id]];
        $url = route('admin.tests.plans.update', $test);
        $catalogUrl = route('admin.tests', ['view' => 'catalogue']);

        $this->actingAs(User::factory()->create())->patch($url, $settings)->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->from($catalogUrl)
            ->patch($url, ['plan_access' => 'selected', 'plan_ids' => [0]])
            ->assertSessionHasErrors('plan_ids.0');

        $this->from($catalogUrl)->patch($url, $settings)->assertRedirect($catalogUrl);
        $this->assertTrue($test->fresh()->restricted_to_plans);
        $this->assertDatabaseHas('plan_test', ['test_id' => $test->id, 'plan_id' => $plan->id]);
        $this->get($catalogUrl)->assertOk()
            ->assertSee('Forfaits autorisés')
            ->assertSee($plan->name);
        $this->get(route('tests.show', $test->slug))->assertOk();

        $this->patch($url, ['plan_access' => 'all'])->assertRedirect();
        $this->assertFalse($test->fresh()->restricted_to_plans);
        $this->assertDatabaseCount('plan_test', 0);
    }

    public function test_an_administrator_can_list_enrollments(): void
    {
        $admin = User::factory()->admin()->create();
        $this->enroll(User::factory()->create());

        $this->actingAs($admin)
            ->get('/admin/inscriptions')
            ->assertOk()
            ->assertSee('Inscriptions');
    }

    public function test_an_administrator_can_activate_a_pending_enrollment(): void
    {
        $admin = User::factory()->admin()->create();
        $enrollment = $this->enroll(User::factory()->create(), null, [
            'status' => Enrollment::STATUS_PENDING,
            'starts_at' => null,
            'expires_at' => null,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.enrollments.update', $enrollment), ['action' => 'activate'])
            ->assertRedirect();

        $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->fresh()->status);
        $this->assertNotNull($enrollment->fresh()->expires_at);
    }

    public function test_an_administrator_can_cancel_an_enrollment(): void
    {
        $admin = User::factory()->admin()->create();
        $enrollment = $this->enroll(User::factory()->create());

        $this->actingAs($admin)
            ->patch(route('admin.enrollments.update', $enrollment), ['action' => 'cancel'])
            ->assertRedirect();

        $this->assertSame(Enrollment::STATUS_CANCELLED, $enrollment->fresh()->status);
    }
}
