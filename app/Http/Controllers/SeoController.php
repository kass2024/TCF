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
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .view('seo.sitemap', ['urls' => Seo::sitemapUrls()])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function llms(): Response
    {
        return response(Seo::llmsText(false), 200, ['Content-Type' => 'text/markdown; charset=UTF-8']);
    }

    public function llmsFull(): Response
    {
        return response(Seo::llmsText(true), 200, ['Content-Type' => 'text/markdown; charset=UTF-8']);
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
