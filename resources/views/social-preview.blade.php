@extends('layouts.site')

@section('content')
    @include('partials.banner', ['intro' => 'Retrouvez nos exemples corrigés et échangez avec l’équipe.'])
    <section class="section">
        <div class="container article-body">
            <p>Nos formateurs publient régulièrement des exemples corrigés d’expression écrite et orale, ainsi que des conseils pour aborder les épreuves du TCF Canada.</p>

            <div class="guide-grid section-action">
                <article class="guide-card" id="youtube">
                    <span class="skill-icon"><span class="icon icon-youtube" aria-hidden="true"></span></span>
                    <h2>YouTube</h2>
                    <p>Exemples corrigés et méthodes pour l’expression écrite et orale.</p>
                    <a class="text-link" href="https://www.youtube.com/channel/UCtuW2wwSbIPD4dbiS7IkaKg" target="_blank" rel="noopener">Voir la chaîne <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                </article>
                <article class="guide-card" id="whatsapp">
                    <span class="skill-icon"><span class="icon icon-message-circle" aria-hidden="true"></span></span>
                    <h2>WhatsApp</h2>
                    <p>Une question rapide sur un forfait ou sur votre préparation ? Écrivez-nous.</p>
                    <a class="text-link" href="https://wa.me/+212647908046" target="_blank" rel="noopener">Discuter sur WhatsApp <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                </article>
                <article class="guide-card" id="email">
                    <span class="skill-icon"><span class="icon icon-mail" aria-hidden="true"></span></span>
                    <h2>E-mail</h2>
                    <p>Pour les demandes détaillées, les inscriptions et le suivi de votre dossier.</p>
                    <a class="text-link" href="mailto:info@reussir-tcfcanada.com">info@reussir-tcfcanada.com <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                </article>
            </div>

            <div class="button-row section-action">
                <a class="button" href="{{ route('page', 'contactez-nous') }}">Contacter l’équipe</a>
                <a class="button button-outline" href="{{ route('page', 'blog') }}">Lire le blog</a>
            </div>
        </div>
    </section>
@endsection
