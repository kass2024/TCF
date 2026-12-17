<?php

namespace Tests\Feature;

use App\Models\Enrollment;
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
    }

    public function test_an_administrator_can_view_the_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Tableau de bord');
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
