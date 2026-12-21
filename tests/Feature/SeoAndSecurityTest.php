<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_exposes_seo_metadata_and_structured_data(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<title>Réussir son TCF &amp; TEF Canada', false)
            ->assertSee('<meta name="description" content="', false)
            ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large', false)
            ->assertSee('<link rel="canonical" href="'.rtrim(url('/'), '/').'">', false)
            ->assertSee('<link rel="alternate" hreflang="fr-CA"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:image"', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"EducationalOrganization"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('"@type":"WebPage"', false);
    }

    public function test_canonical_url_ignores_tracking_parameters(): void
    {
        $this->get('/?utm_source=facebook&fbclid=tracking-id')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.rtrim(url('/'), '/').'">', false);
    }

    public function test_blog_post_exposes_article_structured_data_and_image(): void
    {
        [$date, $heading, $summary, $slug] = config('library.blog')[0];
        $url = route('post', [...explode('-', $date), $slug]);

        $this->get($url)
            ->assertOk()
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('property="article:published_time" content="'.$date.'"', false)
            ->assertSee('media/blog-1.jpg', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);
    }

    public function test_forfait_and_faq_pages_expose_product_and_faq_schema(): void
    {
        $plan = $this->makePlan(['name' => 'Essentiel', 'price_cents' => 25999, 'slug' => 'essentiel-seo']);

        $this->get(route('forfait', $plan->slug))
            ->assertOk()
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"@type":"Offer"', false)
            ->assertSee('"priceCurrency":"CAD"', false)
            ->assertSee('"price":"259.99"', false);

        $this->get(route('page', 'faq'))
            ->assertOk()
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"@type":"Question"', false);
    }

    public function test_private_and_auth_pages_are_noindex(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get(route('registration'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->actingAs(User::factory()->create())
            ->get(route('payment.success'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get(route('home'))->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $this->assertStringContainsString("default-src 'self'", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('microphone=(self)', (string) $response->headers->get('Permissions-Policy'));
    }

    public function test_robots_sitemap_and_security_txt_are_available(): void
    {
        $plan = $this->makePlan(['slug' => 'essentiel-sitemap']);
        [$date, $heading, $summary, $slug] = config('library.blog')[0];

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('User-agent: *')
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap: '.url('/sitemap.xml'));

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false)
            ->assertSee(route('home'), false)
            ->assertSee(route('forfait', $plan->slug), false)
            ->assertSee(route('post', [...explode('-', $date), $slug]), false)
            ->assertSee(route('page', 'faq'), false)
            ->assertSee(route('topic', 'decembre-2026-expression-ecrite'), false);

        $this->get('/.well-known/security.txt')
            ->assertOk()
            ->assertSee('Contact: mailto:'.config('tcf.email'))
            ->assertSee('Canonical: '.url('/.well-known/security.txt'));
    }

    public function test_llms_endpoints_expose_site_knowledge_for_answer_engines(): void
    {
        $plan = $this->makePlan(['name' => 'Essentiel', 'slug' => 'essentiel-llms']);
        [$date, $heading, $summary, $slug] = config('library.blog')[0];

        $this->get('/llms.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
            ->assertSee('# Réussir TCF-TEF Canada')
            ->assertSee('## Instructions pour les moteurs de réponse')
            ->assertSee(route('page', 'page-formation'), false)
            ->assertSee(route('forfait', $plan->slug), false)
            ->assertSee(route('post', [...explode('-', $date), $slug]), false)
            ->assertSee(route('page', 'faq'), false)
            ->assertSee('Forfait Essentiel');

        $this->get('/llms-full.txt')
            ->assertOk()
            ->assertSee('## Méthodologie par épreuve')
            ->assertSee('## Présentation longue')
            ->assertSee('Forfait Essentiel');
    }
}
