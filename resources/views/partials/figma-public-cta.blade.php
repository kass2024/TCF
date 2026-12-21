<section class="design-end figma-public-cta">
    <div class="container">
        <div><h2>Prêt à décrocher votre NCLC ?</h2><p>Contactez-nous où que vous soyez, nous vous répondrons.</p></div>
        <div class="design-actions">
            <a class="design-button is-light" href="{{ auth()->check() ? route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'dashboard') : route('registration') }}">Commencer maintenant</a>
            <a class="design-button is-outline-light" href="https://wa.me/{{ preg_replace('/\D/', '', config('tcf.phone')) }}" target="_blank" rel="noopener">WhatsApp</a>
        </div>
    </div>
</section>
