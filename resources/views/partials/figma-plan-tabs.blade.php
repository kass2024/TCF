@php
    $groups = App\Support\PlanCatalog::groups();
    $order = ['formations' => 'Formations', 'entrainement' => 'Entraînement et simulateur'];
    $available = array_intersect_key($order, $groups);
    $active = isset($available[$defaultGroup]) ? $defaultGroup : array_key_first($available);
@endphp
@if ($available)
    <section class="design-section {{ ($tinted ?? false) ? 'design-tinted' : '' }}" id="forfaits-comparaison" aria-labelledby="page-plans-title">
        <div class="container" data-tabs>
            <div class="design-price-head">
                <h2 id="page-plans-title">Choisissez votre forfait</h2>
                <div class="design-segment" role="tablist" aria-label="Types de forfaits">
                    @foreach ($available as $key => $label)
                        <button id="page-tab-{{ $key }}" @if ($key === 'formations') aria-label="Nos forfaits de formation individuelle" @endif type="button" role="tab" aria-controls="{{ $key }}" aria-selected="{{ $active === $key ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            @foreach ($available as $key => $label)
                <div id="{{ $key }}" data-anchor="{{ $key }}" role="tabpanel" aria-labelledby="page-tab-{{ $key }}" @if ($active !== $key) hidden @endif>
                    <p class="design-lead">{{ $groups[$key]['description'] }}</p>
                    @include('partials.formation-plans', ['plans' => $groups[$key]['plans'], 'isFormation' => $key === 'formations'])
                </div>
            @endforeach
            <p class="design-payment-note">Prix en dollars américains (USD). Paiement unique et non récurrent : aucun renouvellement automatique. Accès ouvert dans votre espace membre après confirmation du paiement, pour la durée indiquée.</p>
        </div>
    </section>
@endif
