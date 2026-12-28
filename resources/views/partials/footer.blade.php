<footer class="site-footer design-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="design-footer-logo" href="{{ route('home') }}" aria-label="Réussir TCF Canada, accueil">
                <img src="{{ asset('media/design/figma-logo.webp') }}" alt="Réussir TCF-TEF Canada" width="520" height="164" loading="lazy">
            </a>
            <a href="tel:{{ config('tcf.phone') }}">{{ config('tcf.phone') }}</a>
            <a href="mailto:{{ config('tcf.email') }}">{{ config('tcf.email') }}</a>
            <a href="{{ route('page', 'contactez-nous') }}">Formulaire de contact</a>
            <p class="footer-location">{{ config('tcf.location') }}</p>
        </div>
        <div>
            <h2>Les pages</h2>
            <ul>
                @foreach (['page-formation', 'consultation-tcf-canada', 'centres-dexamen', 'blog', 'faq', 'contactez-nous'] as $page)
                    <li><a href="{{ route('page', $page) }}">{{ preg_replace('/\s*[–-]\s*Pack Nabil$/u', '', (string) config('tcf.pages.'.$page.'.title')) }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2>Méthodologies</h2>
            <ul>
                @foreach (config('tcf.skills') as $skill)
                    <li><a href="{{ route('page', $skill['method'] ?? $skill['path']) }}">{{ $skill['title'] }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2>Informations légales</h2>
            <ul>
                @foreach (['mentions-legales-et-cgu', 'politique-de-confidentialite', 'politique-de-retour'] as $page)
                    <li><a href="{{ route('page', $page) }}">{{ config('tcf.pages.'.$page.'.title') }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="container design-copyright">Réussir TCF Canada LTD. © {{ now()->year }}. Tous droits réservés.</div>
</footer>
