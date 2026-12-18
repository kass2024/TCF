<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <img class="footer-logo" src="{{ asset('media/logo-reussir-white.png') }}" alt="Réussir TCF-TEF Canada" width="900" height="300" loading="lazy">
            <p>Plateforme de préparation au TCF Canada avec des tests, des sujets récents et des formations.</p>
            <a href="{{ route('page', 'contactez-nous') }}#coordonnees">{{ config('tcf.phone') }}</a>
            <a href="mailto:{{ config('tcf.email') }}">{{ config('tcf.email') }}</a>
            <p class="footer-location">{{ config('tcf.location') }}</p>
            <div class="footer-social" aria-label="Réseaux sociaux">
                @include('partials.social-links')
            </div>
        </div>
        <div>
            <h2>Les pages</h2>
            <ul>
                @foreach (['page-formation', 'consultation-tcf-canada', 'blog', 'centres-dexamen', 'a-propos-packs-nabil', 'faq', 'contactez-nous'] as $link)
                    <li><a href="{{ route('page', $link) }}">{{ config('tcf.pages.'.$link.'.title') }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2>Les méthodologies</h2>
            <ul>
                @foreach (config('tcf.skills') as $item)
                    <li><a href="{{ route('page', $item['method'] ?? $item['path']) }}">{{ $item['title'] }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2>Informations</h2>
            <ul>
                @foreach (['politique-de-retour', 'politique-de-confidentialite', 'mentions-legales-et-cgu'] as $link)
                    <li><a href="{{ route('page', $link) }}">{{ config('tcf.pages.'.$link.'.title') }}</a></li>
                @endforeach
            </ul>
            <img class="payments" src="{{ asset('media/paiement.png') }}" alt="Modes de paiement acceptés" width="85" height="77" loading="lazy">
        </div>
    </div>
    <div class="copyright">
        <div class="container">Réussir TCF Canada LTD. © {{ now()->year }} · Tous droits réservés · <a href="{{ asset('licenses/photos.txt') }}">Crédits photo</a></div>
    </div>
</footer>
