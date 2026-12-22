@php
    $requestedGroupId = $groupId ?? null;
    $groupId = $requestedGroupId === 'simulateur' ? 'entrainement' : $requestedGroupId;
    $group ??= \App\Support\PlanCatalog::groups()[$groupId] ?? null;
@endphp
@if ($group)
<section id="{{ $groupId }}" class="pricing" aria-labelledby="{{ $groupId }}-title">
    <div class="container pricing-container">
        <div class="pricing-heading">
            <span class="eyebrow">Forfaits</span>
            <h2 id="{{ $groupId }}-title">
                @switch($groupId)
                    @case('formations')
                        Nos forfaits <em>pour formation</em> chez nous
                        @break
                    @case('entrainement')
                        Nos tests et notre <em>simulateur EE/EO</em> sont basés sur le format officiel du <em>TCF</em>
                        @break
                @endswitch
            </h2>
            <p>Faites vos choix, enregistrez-vous, et commencez aujourd’hui</p>
        </div>
        <div class="plan-grid {{ $groupId === 'formations' ? 'plan-grid-four' : (count($group['plans']) === 6 ? 'plan-grid-six' : '') }}">
            @foreach ($group['plans'] as $plan)
                @php([$dollars, $cents] = explode(',', $plan['price']))
                <article class="plan-card">
                    <div class="plan-heading">
                        <h3>{{ $plan['name'] }}</h3>
                        @if ($plan['popular'] ?? false)
                            <p class="plan-ribbon">Le plus populaire</p>
                        @elseif ($groupId !== 'formations')
                            <p class="plan-ribbon plan-ribbon-{{ $loop->iteration }}">{{ ($plan['simulator'] ?? false) ? 'Simulateur EE/EO' : 'Version 2027' }}</p>
                        @endif
                    </div>
                    <div class="plan-body">
                        <div class="price" aria-label="{{ $plan['price'] }} dollars canadiens">
                            <sup aria-hidden="true">$</sup><span aria-hidden="true">{{ $dollars }}</span><sup aria-hidden="true">{{ $cents }}</sup>
                        </div>
                        <p class="plan-billing">CAD · paiement unique · aucun renouvellement automatique</p>
                        @isset($plan['sessions'])
                            <p class="plan-duration">{{ $plan['access_duration'] }}</p>
                        @endisset
                        <ul class="plan-list">
                            @isset($plan['sessions'])
                                <li><em>{{ $plan['sessions'] }}</em> séances (Expression orale, Expression écrite)</li>
                                <li>Durée de la formation : {{ $plan['access_duration'] }} (Extensive)</li>
                                <li>Horaire de la formation : du lundi au samedi</li>
                                <li>Entraînement sur des sujets d’examen adaptés au TCF Canada (niveau avancé : C1/C2)</li>
                                <li>Cours théoriques, exercices et correction approfondie pour améliorer vos rédactions.</li>
                            @endisset
                            @if ($plan['practice'] ?? false)
                                <li>Compréhension écrite : <em>44</em> tests d’entraînement (<strong>+1000</strong> textes)</li>
                                <li>Compréhension orale : <em>44</em> tests d’entraînement (<strong>+1000</strong> extraits sonores)</li>
                                <li>Expression orale : corrections de la tâche <em>2</em> des actualités.</li>
                                <li>Expression orale : corrections de la tâche <em>3</em> des actualités.</li>
                            @elseif (isset($plan['sessions']))
                                <li aria-hidden="true">---------------</li>
                                <li aria-hidden="true">---------------</li>
                            @endif
                            @if ($plan['simulator'] ?? false)
                                <li><em>{{ $plan['duration'] }}</em> au choix : expression écrite ou orale</li>
                                <li>Simulations basées sur le format officiel et des sujets récents</li>
                                <li>Corrections détaillées : cohérence, structure et fluidité</li>
                                <li>Deux passages inclus par test</li>
                            @endif
                            @unless(isset($plan['sessions']))
                                <li><strong>Accès : {{ $plan['access_duration'] }}</strong></li>
                            @endunless
                        </ul>
                        <a class="button plan-action" href="{{ route('forfait', $plan['slug']) }}" aria-label="Choisir le forfait {{ $plan['name'] }}">Choisir ce forfait</a>
                    </div>
                </article>
            @endforeach
        </div>
        @if ($groupId === 'entrainement')
            <div class="centered section-action"><a class="button" href="{{ route('simulator') }}">Accéder à mon espace Simulateur TCF Canada</a></div>
        @endif
    </div>
</section>
@endif
