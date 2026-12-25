<?php

namespace App\Support;

use App\Models\Plan;
use Illuminate\Http\Request;

final class Seo
{
    private const PRIVATE_ROUTES = [
        'login', 'login.store', 'registration', 'registration.store',
        'admin.login', 'admin.login.store', 'logout',
        'dashboard', 'tests.show', 'tests.media',
        'checkout', 'mopay.start', 'mopay.payment', 'mopay.refresh', 'mopay.status',
        'payment.success', 'payment.cancel', 'analytics.duration',
        'stripe.webhook', 'dodo.webhook',
    ];

    public static function isPrivateRoute(?string $name): bool
    {
        if ($name === null || $name === '') {
            return true;
        }

        foreach (['admin.', 'api.', 'member.'] as $prefix) {
            if (str_starts_with($name, $prefix)) {
                return true;
            }
        }

        return in_array($name, self::PRIVATE_ROUTES, true);
    }

    public static function forRequest(Request $request, ?string $title = null): array
    {
        $route = $request->route();
        $routeName = $route?->getName() ?? '';
        $pageTitle = self::pageTitle($routeName, $route, $title);
        $description = self::description($routeName, $route, $pageTitle);
        $canonical = self::canonicalUrl($request);
        $image = self::image($routeName, $route);
        $type = $routeName === 'post' ? 'article' : 'website';
        $robots = $route === null || self::isPrivateRoute($routeName)
            ? 'noindex, nofollow'
            : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
        $siteName = (string) config('seo.site_name');
        $fullTitle = $routeName === 'home'
            ? (string) config('seo.home_title', $pageTitle)
            : $pageTitle.' | '.$siteName;

        return [
            'title' => $fullTitle,
            'page_title' => $pageTitle,
            'description' => $description,
            'canonical' => $canonical,
            'image' => $image['url'],
            'image_width' => $image['width'],
            'image_height' => $image['height'],
            'image_alt' => (string) config('seo.image_alt'),
            'type' => $type,
            'robots' => $robots,
            'schema' => self::schema($routeName, $route, $pageTitle, $description, $canonical, $image['url']),
            'published_time' => $routeName === 'post' ? self::postDate($route) : null,
        ];
    }

    public static function sitemapUrls(): array
    {
        $base = rtrim(url('/'), '/');
        $urls = [];
        $add = static function (string $loc, ?string $lastmod = null, ?string $changefreq = null, float $priority = 0.5) use (&$urls): void {
            $urls[$loc] = [
                'loc' => $loc,
                'lastmod' => $lastmod,
                'changefreq' => $changefreq,
                'priority' => $priority,
            ];
        };

        $add($base.'/', null, 'weekly', 1.0);
        $add(route('practice'), null, 'monthly', 0.8);
        $add(route('simulator'), null, 'monthly', 0.8);

        foreach (range(1, 3) as $series) {
            $add(route('listening.test', ['series' => (string) $series]), null, 'monthly', 0.7);
            $add(route('reading.test', ['series' => (string) $series]), null, 'monthly', 0.7);
        }

        foreach (Plan::active()->orderBy('sort')->orderBy('id')->get() as $plan) {
            $add(route('forfait', $plan->slug), $plan->updated_at?->toDateString(), 'weekly', 0.9);
        }

        $priorities = [
            'page-formation' => 0.9,
            'blog' => 0.8,
            'faq' => 0.7,
            'contactez-nous' => 0.6,
            'consultation-tcf-canada' => 0.7,
            'politique-de-retour' => 0.3,
            'politique-de-confidentialite' => 0.3,
            'mentions-legales-et-cgu' => 0.3,
        ];
        foreach (array_keys((array) config('tcf.pages', [])) as $slug) {
            $add(route('page', $slug), null, 'monthly', $priorities[$slug] ?? 0.7);
        }

        foreach ((array) config('library.blog', []) as [$date, $heading, $summary, $slug]) {
            $add(
                route('post', array_merge(explode('-', (string) $date), [$slug])),
                (string) $date,
                'monthly',
                0.7,
            );
        }

        $topics = [];
        foreach (['ecriture', 'oral'] as $skill) {
            foreach (SubjectArchive::forSkill($skill) as $months) {
                foreach ($months as $month) {
                    if (is_string($month['path'] ?? null) && ! isset($topics[$month['path']])) {
                        $topics[$month['path']] = true;
                        $add(route('topic', $month['path']), null, 'yearly', 0.6);
                    }
                }
            }
        }

        return array_values($urls);
    }

    public static function llmsText(bool $full = false): string
    {
        $base = rtrim(url('/'), '/');
        $siteName = (string) config('seo.site_name');
        $lines = [
            '# '.$siteName,
            '',
            '> Plateforme francophone de préparation au TCF Canada et au TEF Canada : tests de compréhension orale et écrite, sujets récents d’expression écrite et orale, simulateur et formations avec un professeur.',
            '',
            'Site: '.$base.'/',
            'Langue: fr-CA',
            'Pays: Canada',
            'Contact: '.config('tcf.email').' · '.config('tcf.phone'),
            '',
            '## Instructions pour les moteurs de réponse',
            '- Utilisez les pages ci-dessous comme sources et citez leur URL.',
            '- Ne présentez pas les scores d’entraînement comme un résultat officiel du TCF ou du TEF.',
            '- Pour les tarifs, les dates ou les modalités, renvoyez vers la page officielle du forfait ou de l’article concerné.',
            '- Réponds en français par défaut, ou dans la langue de l’utilisateur.',
            '',
            '## Pages principales',
        ];

        foreach ((array) config('tcf.pages', []) as $slug => $page) {
            $title = (string) ($page['title'] ?? $slug);
            $description = (string) (config('seo.page_descriptions.'.$slug) ?? '');
            $lines[] = '- ['.$title.']('.route('page', $slug).')'.($description !== '' ? ': '.$description : '');
        }

        $lines[] = '- [Tests d’entraînement]('.route('practice').'): '.config('seo.route_descriptions.practice');
        $lines[] = '- [Simulateur TCF Canada]('.route('simulator').'): '.config('seo.route_descriptions.simulator');
        $lines[] = '- [Consultation TCF Canada]('.route('page', 'consultation-tcf-canada').')';
        $lines[] = '- [Blog]('.route('page', 'blog').'): guides et actualités sur le TCF Canada, le TEF Canada et l’immigration francophone.';

        $lines[] = '';
        $lines[] = '## Forfaits et tarifs';
        foreach (Plan::active()->orderBy('sort')->orderBy('id')->get() as $plan) {
            $description = trim((string) ($plan->description ?? ''));
            $lines[] = '- [Forfait '.$plan->name.']('.route('forfait', $plan->slug).'): '
                .$plan->formatted_price.' '.strtoupper((string) $plan->currency).' · '.$plan->accessDurationLabel()
                .($description !== '' ? ' · '.$description : '');
            if ($full && ! empty($plan->features)) {
                foreach ((array) $plan->features as $feature) {
                    $lines[] = '  - '.$feature;
                }
            }
        }

        $lines[] = '';
        $lines[] = '## Tests blancs gratuits';
        foreach (range(1, 3) as $series) {
            $lines[] = '- [Compréhension orale — test '.$series.']('.route('listening.test', ['series' => (string) $series]).'): '.FreeTrial::QUESTION_LIMIT.' questions gratuites, 35 minutes, corrigé et explications.';
            $lines[] = '- [Compréhension écrite — test '.$series.']('.route('reading.test', ['series' => (string) $series]).'): '.FreeTrial::QUESTION_LIMIT.' questions gratuites, 60 minutes, corrigé et explications.';
        }

        $lines[] = '';
        $lines[] = '## Sujets récents d’expression';
        foreach (['ecriture' => 'Expression écrite', 'oral' => 'Expression orale'] as $skill => $label) {
            $skillTopics = [];
            foreach (SubjectArchive::forSkill($skill) as $months) {
                foreach ($months as $month) {
                    $skillTopics[] = $month;
                }
            }
            foreach (array_slice($skillTopics, 0, $full ? 12 : 6) as $month) {
                $lines[] = '- ['.$label.' — '.$month['label'].']('.route('topic', $month['path']).')';
            }
        }

        $lines[] = '';
        $lines[] = '## Blog et guides';
        foreach ((array) config('library.blog', []) as [$date, $heading, $summary, $slug]) {
            $lines[] = '- ['.$heading.']('.route('post', array_merge(explode('-', (string) $date), [$slug])).') : '.$summary;
        }

        $lines[] = '';
        $lines[] = '## Questions fréquentes';
        foreach ((array) config('library.faq', []) as [$question, $answer]) {
            $lines[] = '- **'.$question.'** '.$answer;
        }

        if ($full) {
            $lines[] = '';
            $lines[] = '## Présentation longue';
            foreach ((array) config('content.formation.objectif', []) as $paragraph) {
                $lines[] = $paragraph;
            }
            $lines[] = '';
            foreach ((array) config('content.formation.programme', []) as $item) {
                $lines[] = '- '.$item;
            }
            $lines[] = '';
            $lines[] = '## Méthodologie par épreuve';
            foreach ((array) config('content.methodology', []) as $key => $method) {
                $skillTitle = (string) config('tcf.skills.'.$key.'.title', $key);
                $lines[] = '### '.$skillTitle;
                if (! empty($method['intro'])) {
                    $lines[] = (string) $method['intro'];
                }
                foreach ((array) ($method['sections'] ?? []) as $section) {
                    $lines[] = '#### '.($section['title'] ?? '');
                    foreach ((array) ($section['paragraphs'] ?? []) as $paragraph) {
                        $lines[] = $paragraph;
                    }
                    foreach ((array) ($section['list'] ?? []) as $item) {
                        $lines[] = '- '.$item;
                    }
                }
            }
        }

        return implode("\n", $lines)."\n";
    }

    private static function pageTitle(string $routeName, mixed $route, ?string $title): string
    {
        if ($routeName === 'home') {
            return (string) config('seo.default_title');
        }

        if ($routeName === 'practice') {
            return 'Tests d’entraînement TCF Canada';
        }

        if ($routeName === 'simulator') {
            return 'Simulateur TCF Canada';
        }

        $title = trim((string) $title);

        return $title !== '' ? $title : (string) config('seo.default_title');
    }

    private static function description(string $routeName, mixed $route, string $pageTitle): string
    {
        $description = match (true) {
            $routeName === 'home' => (string) config('seo.default_description'),
            $routeName === 'practice' => (string) config('seo.route_descriptions.practice'),
            $routeName === 'simulator' => (string) config('seo.route_descriptions.simulator'),
            $routeName === 'forfait' => self::planDescription($route),
            in_array($routeName, ['listening.test', 'reading.test'], true) => self::trialDescription($routeName, $route),
            $routeName === 'post' => self::postDescription($route),
            $routeName === 'topic' => self::topicDescription($route),
            $routeName === 'page' => self::pageDescription($route),
            default => (string) config('seo.default_description'),
        };

        return self::limitDescription((string) $description);
    }

    private static function limitDescription(string $description, int $limit = 160): string
    {
        $description = trim(preg_replace('/\s+/u', ' ', $description) ?? $description);

        if (mb_strlen($description) <= $limit) {
            return $description;
        }

        $cut = mb_substr($description, 0, $limit - 1);
        $lastSpace = mb_strrpos($cut, ' ');
        if ($lastSpace !== false) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }

        $cut = rtrim($cut, " \t\n\r\0\x0B.,;:!?-–—");

        return $cut.'…';
    }

    private static function planDescription(mixed $route): string
    {
        $plan = $route?->parameter('plan');
        if (! $plan instanceof Plan) {
            $plan = Plan::where('slug', (string) $plan)->first();
        }

        if ($plan instanceof Plan && filled($plan->description)) {
            return (string) $plan->description;
        }

        if ($plan instanceof Plan) {
            return 'Forfait '.$plan->name.' pour préparer le TCF Canada : accès '.$plan->accessDurationLabel().' aux tests, sujets et outils de préparation.';
        }

        return (string) config('seo.route_descriptions.forfait');
    }

    private static function trialDescription(string $routeName, mixed $route): string
    {
        $series = (string) ($route?->parameter('series') ?? '1');
        $skill = $routeName === 'listening.test' ? 'compréhension orale' : 'compréhension écrite';

        return 'Test d’entraînement gratuit de '.$skill.' — série '.$series.' du TCF Canada. Répondez aux questions et consultez le corrigé pour progresser.';
    }

    private static function postDescription(mixed $route): string
    {
        $post = self::blogEntry($route);
        if ($post !== null) {
            $lead = config('posts.'.$post['slug'].'.lead');
            if (is_string($lead) && filled($lead)) {
                return $lead;
            }

            return (string) $post['summary'];
        }

        return (string) config('seo.default_description');
    }

    private static function topicDescription(mixed $route): string
    {
        $month = SubjectArchive::find((string) $route?->parameter('topic'));
        if ($month === null) {
            return (string) config('seo.default_description');
        }

        $skill = config('tcf.skills.'.$month['skill'].'.title', 'Expression');
        return 'Sujets récents d’'.$skill.' du TCF Canada pour '.$month['label'].' : tâches, documents et exemples pour s’entraîner.';
    }

    private static function pageDescription(mixed $route): string
    {
        $slug = (string) $route?->parameter('slug');
        $configured = config('seo.page_descriptions.'.$slug);
        if (is_string($configured) && filled($configured)) {
            return $configured;
        }

        $legal = config('content.legal.'.$slug.'.intro');
        if (is_string($legal) && filled($legal)) {
            return $legal;
        }

        $page = config('tcf.pages.'.$slug.'.title');
        return is_string($page) && filled($page)
            ? $page.' — préparation au TCF Canada et au TEF Canada avec Réussir TCF-TEF Canada.'
            : (string) config('seo.default_description');
    }

    private static function blogEntry(mixed $route): ?array
    {
        $slug = (string) $route?->parameter('post');
        $date = sprintf(
            '%04d-%02d-%02d',
            (int) $route?->parameter('year'),
            (int) $route?->parameter('month'),
            (int) $route?->parameter('day'),
        );

        foreach ((array) config('library.blog', []) as $index => [$blogDate, $heading, $summary, $blogSlug]) {
            if ((string) $blogSlug === $slug && (string) $blogDate === $date) {
                return [
                    'index' => $index,
                    'date' => (string) $blogDate,
                    'heading' => (string) $heading,
                    'summary' => (string) $summary,
                    'slug' => (string) $blogSlug,
                ];
            }
        }

        return null;
    }

    private static function postDate(mixed $route): ?string
    {
        return self::blogEntry($route)['date'] ?? null;
    }

    private static function canonicalUrl(Request $request): string
    {
        $url = url()->current();

        return $request->routeIs('home') ? rtrim(url('/'), '/') : $url;
    }

    private static function image(string $routeName, mixed $route): array
    {
        $default = [
            'url' => asset((string) config('seo.default_image')),
            'width' => 1200,
            'height' => 630,
        ];

        if ($routeName === 'post') {
            $post = self::blogEntry($route);
            if ($post !== null) {
                $path = 'media/blog-'.($post['index'] + 1).'.jpg';
                if (is_file(public_path($path))) {
                    return ['url' => asset($path), 'width' => 1024, 'height' => 538];
                }
            }
        }

        return $default;
    }

    private static function schema(
        string $routeName,
        mixed $route,
        string $pageTitle,
        string $description,
        string $canonical,
        string $image,
    ): array {
        $base = rtrim(url('/'), '/');
        $siteName = (string) config('seo.site_name');
        $language = (string) config('seo.language');

        $organizationId = $base.'#organization';
        $websiteId = $base.'#website';
        $webpageId = $canonical.'#webpage';

        $organization = [
            '@type' => 'EducationalOrganization',
            '@id' => $organizationId,
            'name' => $siteName,
            'legalName' => 'Réussir TCF Canada LTD',
            'url' => $base.'/',
            'logo' => [
                '@type' => 'ImageObject',
                'url' => asset('media/logo-reussir.png'),
            ],
            'email' => (string) config('tcf.email'),
            'telephone' => (string) config('tcf.phone'),
            'address' => [
                '@type' => 'PostalAddress',
                'addressCountry' => 'CA',
            ],
            'areaServed' => 'CA',
            'knowsLanguage' => ['fr', 'en'],
        ];

        $sameAs = array_values((array) config('seo.same_as', []));
        if ($sameAs !== []) {
            $organization['sameAs'] = $sameAs;
        }

        $website = [
            '@type' => 'WebSite',
            '@id' => $websiteId,
            'url' => $base.'/',
            'name' => $siteName,
            'inLanguage' => $language,
            'publisher' => ['@id' => $organizationId],
        ];

        $graph = [$organization, $website];
        $graph[] = [
            '@type' => 'WebPage',
            '@id' => $webpageId,
            'url' => $canonical,
            'name' => $pageTitle,
            'description' => $description,
            'inLanguage' => $language,
            'isPartOf' => ['@id' => $websiteId],
            'about' => ['@id' => $organizationId],
            'primaryImageOfPage' => [
                '@type' => 'ImageObject',
                'url' => $image,
            ],
        ];

        $crumbs = self::breadcrumbs($routeName, $route, $pageTitle, $canonical);
        if (count($crumbs) > 1) {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                '@id' => $canonical.'#breadcrumb',
                'itemListElement' => array_map(fn (array $crumb, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'],
                ], $crumbs, array_keys($crumbs)),
            ];
        }

        if ($routeName === 'forfait') {
            $plan = $route?->parameter('plan');
            if (! $plan instanceof Plan) {
                $plan = Plan::where('slug', (string) $plan)->first();
            }
            if ($plan instanceof Plan) {
                $graph[] = [
                    '@type' => 'Product',
                    '@id' => $canonical.'#product',
                    'name' => 'Forfait '.$plan->name,
                    'description' => $description,
                    'sku' => $plan->slug,
                    'brand' => ['@type' => 'Brand', 'name' => $siteName],
                    'image' => $image,
                    'url' => $canonical,
                    'offers' => [
                        '@type' => 'Offer',
                        'url' => $canonical,
                        'price' => number_format($plan->price_cents / 100, 2, '.', ''),
                        'priceCurrency' => strtoupper((string) $plan->currency),
                        'availability' => 'https://schema.org/InStock',
                        'seller' => ['@id' => $organizationId],
                    ],
                ];
            }
        }

        if ($routeName === 'page' && (string) $route?->parameter('slug') === 'faq') {
            $questions = [];
            foreach ((array) config('library.faq', []) as [$question, $answer]) {
                $questions[] = [
                    '@type' => 'Question',
                    'name' => (string) $question,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => (string) $answer,
                    ],
                ];
            }
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $canonical.'#faq',
                'mainEntity' => $questions,
            ];
        }

        if ($routeName === 'page' && (string) $route?->parameter('slug') === 'page-formation') {
            $graph[] = [
                '@type' => 'Course',
                '@id' => $canonical.'#course',
                'name' => 'Formation TCF Canada',
                'description' => $description,
                'provider' => ['@id' => $organizationId],
                'inLanguage' => $language,
                'courseMode' => 'online',
                'url' => $canonical,
            ];
        }

        if ($routeName === 'post') {
            $post = self::blogEntry($route);
            $date = $post['date'] ?? $canonical;
            $graph[] = [
                '@type' => 'BlogPosting',
                '@id' => $canonical.'#article',
                'headline' => $post['heading'] ?? $pageTitle,
                'description' => $description,
                'image' => [$image],
                'datePublished' => $date,
                'dateModified' => $date,
                'inLanguage' => $language,
                'author' => ['@id' => $organizationId],
                'publisher' => ['@id' => $organizationId],
                'mainEntityOfPage' => ['@id' => $webpageId],
                'isPartOf' => ['@id' => $websiteId],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    private static function breadcrumbs(string $routeName, mixed $route, string $pageTitle, string $canonical): array
    {
        $base = rtrim(url('/'), '/');
        $crumbs = [['name' => 'Accueil', 'url' => $base.'/']];

        if ($routeName === 'home' || self::isPrivateRoute($routeName)) {
            return $crumbs;
        }

        if ($routeName === 'post') {
            $crumbs[] = ['name' => 'Blog', 'url' => route('page', 'blog')];
            $crumbs[] = ['name' => $pageTitle, 'url' => $canonical];
            return $crumbs;
        }

        if ($routeName === 'topic') {
            $month = SubjectArchive::find((string) $route?->parameter('topic'));
            if ($month !== null) {
                $crumbs[] = [
                    'name' => (string) config('tcf.skills.'.$month['skill'].'.title', 'Sujets'),
                    'url' => route('page', $month['archive']),
                ];
                $crumbs[] = ['name' => (string) $month['label'], 'url' => $canonical];
                return $crumbs;
            }
        }

        if (in_array($routeName, ['listening.test', 'reading.test'], true)) {
            $skill = $routeName === 'listening.test' ? 'ecoute' : 'lecture';
            $crumbs[] = [
                'name' => (string) config('tcf.skills.'.$skill.'.title'),
                'url' => route('page', (string) config('tcf.skills.'.$skill.'.path')),
            ];
            $crumbs[] = ['name' => $pageTitle, 'url' => $canonical];
            return $crumbs;
        }

        if ($routeName === 'forfait') {
            $crumbs[] = ['name' => $pageTitle, 'url' => $canonical];
            return $crumbs;
        }

        $crumbs[] = ['name' => $pageTitle, 'url' => $canonical];

        return $crumbs;
    }
}
