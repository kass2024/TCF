<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorPageview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_visits_are_tracked_with_device_utm_and_referrer_details(): void
    {
        $response = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
            'Referer' => 'https://www.google.com/search?q=preparation+tcf+canada',
        ])->get(route('home', [
            'utm_source' => 'facebook',
            'utm_medium' => 'social',
            'utm_campaign' => 'rentree',
        ]));

        $response->assertOk();
        $response->assertCookie('visitor_uid');

        $this->assertDatabaseCount('visitors', 1);
        $this->assertDatabaseCount('visitor_pageviews', 1);

        $visitor = Visitor::firstOrFail();
        $this->assertSame('facebook', $visitor->utm_source);
        $this->assertSame('social', $visitor->utm_medium);
        $this->assertSame('rentree', $visitor->utm_campaign);
        $this->assertSame('google.com', $visitor->referrer_host);
        $this->assertSame('preparation tcf canada', $visitor->referrer_keyword);
        $this->assertSame('/', $visitor->landing_page);
        $this->assertSame('desktop', $visitor->device);
        $this->assertSame('Chrome', $visitor->browser);
        $this->assertSame('Windows', $visitor->os);
        $this->assertSame('Local', $visitor->country);
        $this->assertNull($visitor->country_code);
        $this->assertSame(1, $visitor->pageviews_count);

        $pageview = VisitorPageview::firstOrFail();
        $this->assertSame($visitor->id, $pageview->visitor_id);
        $this->assertSame('/', $pageview->path);
        $this->assertSame('home', $pageview->route_name);
    }

    public function test_bots_and_admin_visits_are_not_tracked(): void
    {
        $this->withHeader('User-Agent', 'Googlebot/2.1 (+http://www.google.com/bot.html)')
            ->get(route('home'))->assertOk();
        $this->assertDatabaseCount('visitors', 0);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->assertDatabaseCount('visitors', 0);
    }

    public function test_logged_in_members_are_linked_to_their_visitor_profile(): void
    {
        $member = $this->enrolledUser();

        $this->actingAs($member)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('name="visitor-pageview-id"', false);

        $visitor = Visitor::firstOrFail();
        $this->assertSame($member->id, $visitor->user_id);
        $this->assertNotNull($visitor->first_seen_at);
        $this->assertNotNull($visitor->last_seen_at);
        $this->assertNotNull($visitor->current_page);
    }

    public function test_duration_and_scroll_beacon_updates_pageview(): void
    {
        $visitor = Visitor::create([
            'uuid' => 'beacon-test',
            'device' => 'desktop',
            'browser' => 'Chrome',
            'os' => 'Windows',
            'pageviews_count' => 1,
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);
        $pageview = VisitorPageview::create([
            'visitor_id' => $visitor->id,
            'path' => '/',
            'visited_at' => now(),
        ]);

        $this->postJson(route('analytics.duration'), [
            'pageview_id' => $pageview->id,
            'duration' => 42,
            'scroll' => 78,
        ])->assertOk()->assertJsonPath('ok', true);

        $this->assertSame(42, $pageview->fresh()->duration_seconds);
        $this->assertSame(78, $pageview->fresh()->scroll_depth);
    }

    public function test_admin_can_view_smart_analytics_and_visitor_timeline(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create(['name' => 'Aline Client', 'email' => 'aline@example.test']);
        $plan = $this->makePlan(['group_key' => 'formations']);
        $this->enroll($student, $plan, [
            'payment_provider' => 'stripe',
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        $anonymous = Visitor::create([
            'uuid' => 'abc123anonyme',
            'ip' => '41.186.14.66',
            'device' => 'mobile',
            'browser' => 'Chrome',
            'os' => 'Android',
            'country_code' => 'RW',
            'country' => 'Rwanda',
            'region' => 'Kigali',
            'city' => 'Kigali',
            'utm_source' => 'facebook',
            'referrer_host' => 'facebook.com',
            'landing_page' => '/',
            'current_page' => '/page-formation',
            'pageviews_count' => 2,
            'first_seen_at' => now()->subHour(),
            'last_seen_at' => now()->subMinutes(2),
        ]);
        VisitorPageview::create([
            'visitor_id' => $anonymous->id,
            'path' => '/',
            'route_name' => 'home',
            'visited_at' => now()->subHour(),
            'duration_seconds' => 25,
            'scroll_depth' => 70,
        ]);
        VisitorPageview::create([
            'visitor_id' => $anonymous->id,
            'path' => '/page-formation',
            'route_name' => 'page',
            'visited_at' => now()->subMinutes(2),
            'duration_seconds' => 95,
            'scroll_depth' => 100,
        ]);

        $identified = Visitor::create([
            'uuid' => 'client123456',
            'user_id' => $student->id,
            'device' => 'desktop',
            'browser' => 'Firefox',
            'os' => 'Linux',
            'country' => 'Canada',
            'city' => 'Montréal',
            'utm_source' => 'google',
            'landing_page' => '/',
            'current_page' => '/mon-compte',
            'pageviews_count' => 3,
            'first_seen_at' => now()->subDays(2),
            'last_seen_at' => now()->subMinutes(1),
        ]);
        VisitorPageview::create([
            'visitor_id' => $identified->id,
            'user_id' => $student->id,
            'path' => '/mon-compte',
            'visited_at' => now()->subMinutes(1),
        ]);

        $this->actingAs($admin)->get(route('admin.analytics.index'))
            ->assertOk()
            ->assertSee('Analytique des visiteurs')
            ->assertSee('Tunnel de conversion')
            ->assertSee('Visiteur #ABC123')
            ->assertSee('Aline Client')
            ->assertSee('Rwanda')
            ->assertSee('Facebook')
            ->assertSee('/page-formation')
            ->assertSee('Visiteurs en ligne');

        $this->get(route('admin.analytics.visitor', $anonymous))
            ->assertOk()
            ->assertSee('Visiteur #ABC123')
            ->assertSee('41.186.14.66')
            ->assertSee('Kigali')
            ->assertSee('/page-formation')
            ->assertSee('1 min 35 s')
            ->assertSee('100 %');

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Visiteurs du site')
            ->assertSee('Ouvrir l’analytique complète');

        $this->get(route('admin.analytics.index', ['period' => 30]))->assertOk()->assertSee('30 jours');
    }
}
