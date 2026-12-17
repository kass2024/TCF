@extends('layouts.site')

@section('content')
<section class="hero" aria-labelledby="home-title">
    <img class="hero-photo" src="{{ asset('media/budweiser-gardens.jpg') }}" alt="" fetchpriority="high">
    <div class="container hero-copy">
        <h1 id="home-title">Réussir son TCF Canada</h1>
        <p class="hero-lead">Plateforme spécialisée dans la <br class="hero-lead-break">préparation au TCF Canada. Entraînez-<br class="hero-lead-break">vous avec des tests adaptés et des sujets <br class="hero-lead-break">mis à jour</p>
        <div class="hero-actions">
            <a class="button hero-button" href="{{ route('page', 'expression-ecrite') }}">Sujets récents d’expression écrite <span class="icon icon-pen-line" aria-hidden="true"></span></a>
            <a class="button hero-button" href="{{ route('page', 'expression-orale') }}">Sujets récents d’expression orale <span class="icon icon-users-round" aria-hidden="true"></span></a>
        </div>
    </div>
    <div class="hero-wave" aria-hidden="true"></div>
</section>

<section class="home-training" aria-labelledby="home-training-title">
    <div class="container">
        <h2 id="home-training-title">Nos formations</h2>
        <div class="home-training-grid">
            <img class="training-photo" data-photo-reveal="left" src="{{ asset('media/formation-tcf.jpg') }}" alt="Logo de Réussir TCF Canada sur fond bleu" width="999" height="691" loading="lazy">
            <div class="home-training-copy">
                <h3>Préparation au <em>TCF</em> Canada</h3>
                <p>Cette formation regroupe quatre types d’épreuves</p>
                <div class="training-skills">
                    @foreach (['lecture', 'ecriture', 'ecoute', 'oral'] as $key)
                        @php($skill = config('tcf.skills.'.$key))
                        @php([$type, $mode] = explode(' ', $skill['title'], 2))
                        <a href="{{ route('page', $skill['path']) }}"><span>{{ $type }}<br>{{ $mode }}</span></a>
                    @endforeach
                </div>
                <a class="button training-program" href="{{ route('page', 'page-formation') }}">Programme de la formation <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
            </div>
        </div>
    </div>
</section>

<section class="home-benefits" aria-labelledby="home-benefits-title">
    <div class="container">
        <h2 id="home-benefits-title">Votre <em>cheminement vers le Canada</em> commence ici</h2>
        <div class="home-benefits-grid">
            @foreach ([
                ['wallet', 'Abordabilité', 'Nous vous formons à des prix réduits'],
                ['badge-check', 'Accréditation', 'Testez votre niveau et obtenez votre note selon le NCLC pour chaque épreuve'],
                ['graduation-cap', 'Excellence', 'Obtenez une note après chaque formation.'],
                ['handshake', 'Meilleurs résultats', 'Meilleurs résultats, obtenez un C2 niveau 10'],
            ] as [$icon, $label, $copy])
                <article class="home-benefit"><span class="icon icon-{{ $icon }}" aria-hidden="true"></span><h3>{{ $label }}</h3><p>{{ $copy }}</p></article>
            @endforeach
        </div>
    </div>
</section>

<section class="home-coaching">
    <div class="container home-coaching-grid">
        <div>
            <h2>Pourquoi se former au <em>TCF</em> chez nous?</h2>
            <div class="coaching-point">
                <span class="icon icon-check" aria-hidden="true"></span>
                <div>
                    <h3>Multipliez vos chances de réussite</h3>
                    <p>Nous offrons un suivi personnalisé à tous nos candidats et nous nous assurons de leurs progrès dans les différents modules de formation.</p>
                </div>
            </div>
            <div class="coaching-point">
                <span class="icon icon-cloud-upload" aria-hidden="true"></span>
                <div>
                    <h3>Une plateforme dédiée à votre formation à distance</h3>
                    <p>Nous vous donnons la possibilité de suivre nos cours via notre plateforme Google Meet ou Zoom, accessible une fois que vous avez rempli nos conditions.</p>
                </div>
            </div>
        </div>
        <div class="coaching-media">
            <a class="button button-outline" href="{{ route('page', 'page-formation') }}">Nos formations <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
            <img data-photo-reveal="right" src="{{ asset('media/nabil-mroussi.jpg') }}" alt="Nabil Mroussi, formateur Réussir TCF Canada" width="1024" height="652" loading="lazy">
        </div>
    </div>
</section>

<section class="home-contact" aria-labelledby="home-contact-title">
    <img class="home-contact-photo" src="{{ asset('media/study-group.jpg') }}" alt="" width="1800" height="1200" loading="lazy">
    <div class="container home-contact-inner">
        <h2 id="home-contact-title">Toujours prêt pour vos besoins</h2>
        <p>N’hésitez pas à nous contacter où que vous soyez, nous vous répondrons</p>
        <div class="home-contact-grid">
            <article>
                <span class="icon icon-clock" aria-hidden="true"></span>
                <h3>Disponibilité</h3>
                <ul><li>Satisfaction</li><li>Intégrité</li><li>Confidentialité des apprenants</li></ul>
            </article>
            <article>
                <span class="icon icon-phone-call" aria-hidden="true"></span>
                <h3><a href="{{ route('page', 'contactez-nous') }}">Contactez-nous</a></h3>
                <a href="{{ route('page', 'contactez-nous') }}#coordonnees">{{ config('tcf.phone') }}</a>
                <p>Vous pouvez nous contacter à votre convenance par WhatsApp, appel téléphonique ou message.</p>
            </article>
            <article>
                <span class="icon icon-mail" aria-hidden="true"></span>
                <h3><a href="{{ route('page', 'contactez-nous') }}">Envoyez un email</a></h3>
                <a href="{{ route('page', 'contactez-nous') }}#coordonnees">info@reussir-tcfcanada.com</a>
                <p>Vous pouvez également nous envoyer un email via cette adresse pour tout renseignement.</p>
            </article>
        </div>
    </div>
</section>

@foreach (config('tcf.groups') as $groupId => $group)
    @include('partials.plans', ['groupId' => $groupId, 'group' => $group])
@endforeach

<section class="section section-tinted">
    <div class="container">
        <div class="section-heading centered">
            <h2>Avis de nos candidats</h2>
        </div>
        <div class="review-grid">
            @foreach ([
                ['Gloria Stephan', 'Elle a préparé son examen en un mois et a obtenu un NCLC 9. Les séances avec un formateur l’ont aidée à cibler ses difficultés à l’oral et à l’écrit.'],
                ['Soumya Nwt', 'Elle souligne l’accompagnement de l’équipe et les conseils de sa formatrice Sarah.'],
                ['Jihad Fikani', 'La pratique sur la plateforme l’a aidé à se sentir prêt le jour du test.'],
                ['Abdelkader Bouzayani', 'Il indique avoir obtenu un NCLC 8 au TCF Québec et a apprécié les séries d’entraînement.'],
                ['Sarah Daryf', 'Elle remercie les formateurs pour leur soutien et leur accompagnement jusqu’à son objectif.'],
                ['Salim Abdelkrim', 'Il a particulièrement apprécié les ressources, les tests actualisés et le suivi de Nabil.'],
            ] as [$name, $review])
                <article class="review-card">
                    <span class="stars" aria-label="5 étoiles sur 5">★★★★★</span>
                    <h3>{{ $name }}</h3>
                    <p>{{ $review }}</p>
                </article>
            @endforeach
        </div>
        <div class="centered section-action"><a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Laissez-nous votre avis</a></div>
    </div>
</section>
@endsection
