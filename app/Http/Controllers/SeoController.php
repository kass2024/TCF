<?php

namespace App\Http\Controllers;

use App\Support\Seo;
use Illuminate\Http\Response;

class SeoController
{
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /mon-compte',
            'Disallow: /connexion',
            'Disallow: /inscription',
            'Disallow: /paiement',
            'Disallow: /tests',
            'Disallow: /api',
            'Disallow: /analytique',
            'Disallow: /stripe',
            'Disallow: /dodo',
            '',
            'Sitemap: '.url('/sitemap.xml'),
            '',
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        return response()
            ->view('seo.sitemap', ['urls' => Seo::sitemapUrls()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function securityTxt(): Response
    {
        $lines = [
            'Contact: mailto:'.config('tcf.email'),
            'Expires: '.now()->addYear()->startOfDay()->toIso8601ZuluString(),
            'Preferred-Languages: fr, en',
            'Canonical: '.url('/.well-known/security.txt'),
            'Policy: '.route('page', 'politique-de-confidentialite'),
            '',
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
