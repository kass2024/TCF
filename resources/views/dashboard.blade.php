@extends('layouts.site')

@section('content')
    <section class="dash-hero">
        <div class="container dash-hero-inner">
            <div>
                <p class="eyebrow">Mon espace</p>
                <h1>Bonjour {{ $user->name }}.</h1>
                <p>Votre préparation au TCF Canada, vos résultats et vos forfaits réunis ici.</p>
            </div>

            <div class="dash-status">
                @if ($enrollment)
                    <span class="badge badge-success"><span class="icon icon-badge-check" aria-hidden="true"></span> Accès actif — {{ $enrollment->plan->name }}</span>
                    <p>Votre forfait est valable jusqu’au {{ $enrollment->expires_at?->translatedFormat('j F Y') ?? 'nouvel ordre' }}.</p>
                @elseif ($testAccess)
                    <span class="badge badge-success">Accès administrateur</span>
                @else
                    <span class="badge badge-warning"><span class="icon icon-credit-card" aria-hidden="true"></span> Aucun forfait actif</span>
                    <p>Choisissez un forfait pour débloquer les tests.</p>
                @endif

                @if ($user->active_device)
                    <p class="dash-device"><span class="icon icon-user-round" aria-hidden="true"></span> Appareil connecté : {{ $user->active_device }}</p>
                @endif
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="stat-grid">
                <div class="stat-card">
                    <span>Tests terminés</span>
                    <strong>{{ $stats['attempts'] }}</strong>
                </div>
                <div class="stat-card">
                    <span>Moyenne</span>
                    <strong>{{ $stats['average'] !== null ? $stats['average'].' %' : '—' }}</strong>
                </div>
                <div class="stat-card">
                    <span>Meilleur score</span>
                    <strong>{{ $stats['best'] !== null ? $stats['best'].' %' : '—' }}</strong>
                </div>
            </div>

            <div class="section-heading dash-heading">
                <p class="eyebrow">Banque de tests</p>
                <h2>Séries d’entraînement TCF Canada</h2>
                <p>{{ $tests->sum('questions_count') }} questions réparties en {{ $tests->count() }} séries corrigées automatiquement. Les tests blancs sont des exercices originaux d’entraînement.</p>
            </div>

            @foreach ($tests->groupBy('skill') as $skill => $group)
                <div class="test-skill">
                    <h3>{{ $group->first()->skillLabel() }}</h3>
                    <div class="test-grid">
                        @foreach ($group as $test)
                            <article class="test-card-link">
                                <div>
                                    <p class="test-card-meta">
                                        {{ $test->level }} · {{ $test->duration_minutes }} min · {{ $test->questions_count }} questions
                                    </p>
                                    <h4>{{ $test->title }}</h4>
                                    <p>{{ $test->description }}</p>
                                </div>

                                @if ($testAccess)
                                    <a class="button button-outline" href="{{ route('tests.show', $test->slug) }}">Commencer</a>
                                @else
                                    <span class="test-locked"><span class="icon icon-credit-card" aria-hidden="true"></span> Forfait requis</span>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </div>
            @endforeach

            @if ($testAccess && $tests->isEmpty())
                <p>Aucune série n’est disponible pour vos forfaits actifs.</p>
            @endif

            @unless ($testAccess)
                <div class="section-heading dash-heading">
                    <p class="eyebrow">Forfaits</p>
                    <h2>Débloquez votre accès</h2>
                    <p>Un paiement confirmé donne accès à toutes les séries publiées pendant la durée du forfait.</p>
                </div>

                @foreach ($plans as $groupKey => $groupPlans)
                    <div class="test-skill">
                        <h3>{{ config('tcf.groups.'.$groupKey.'.title') }}</h3>
                        <div class="plan-grid">
                            @foreach ($groupPlans as $plan)
                                <article class="plan-card">
                                    <h4>{{ $plan->name }}</h4>
                                    <p class="plan-price">{{ $plan->formatted_price }} <span>/ {{ $plan->duration_label }}</span></p>
                                    <ul>
                                        @foreach (($plan->features ?? []) as $feature)
                                            <li>{{ $feature }}</li>
                                        @endforeach
                                    </ul>
                                    <a class="button" href="{{ route('forfait', $plan->slug) }}">Choisir un mode de paiement</a>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endunless

            @if ($attempts->isNotEmpty())
                <div class="section-heading dash-heading">
                    <p class="eyebrow">Historique</p>
                    <h2>Vos derniers tests</h2>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Test</th>
                                <th>Date</th>
                                <th>Score</th>
                                <th>Statut</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attempts as $attempt)
                                <tr>
                                    <td>{{ $attempt->test->title }}</td>
                                    <td>{{ $attempt->started_at?->translatedFormat('j M Y') }}</td>
                                    <td>{{ $attempt->score !== null ? $attempt->score.' / '.$attempt->total : '—' }}</td>
                                    <td>
                                        @if ($attempt->isSubmitted())
                                            <span class="badge badge-success">{{ $attempt->scorePercent() }} %</span>
                                        @else
                                            <span class="badge badge-warning">En cours</span>
                                        @endif
                                    </td>
                                    <td><a class="text-link" href="{{ route('tests.show', $attempt->test->slug) }}">{{ $attempt->isSubmitted() ? 'Revoir' : 'Reprendre' }}</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($enrollments->isNotEmpty())
                <div class="section-heading dash-heading">
                    <p class="eyebrow">Inscriptions</p>
                    <h2>Vos paiements</h2>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Forfait</th>
                                <th>Montant</th>
                                <th>Statut</th>
                                <th>Accès jusqu’au</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($enrollments as $item)
                                <tr>
                                    <td>{{ $item->plan->name }}</td>
                                    <td>{{ \App\Models\Enrollment::formatMoney($item->payment_amount_minor ?? $item->amount_cents, $item->payment_currency ?? $item->currency) }}</td>
                                    <td><span class="badge {{ $item->isCurrentlyActive() ? 'badge-success' : 'badge-warning' }}">{{ \App\Models\Enrollment::PAYMENT_STATUSES[$item->payment_status] ?? ucfirst($item->effectiveStatus()) }}</span>
    @if ($item->payment_status === 'pending' && $item->payment_provider === 'mopay')
        <br><a class="text-link" href="{{ route('mopay.payment', $item) }}">Suivre MoPay</a>
    @elseif ($item->payment_status === 'pending' && $item->stripe_checkout_session_id)
        <br><a class="text-link" href="{{ route('payment.success', ['session_id' => $item->stripe_checkout_session_id]) }}">Vérifier Stripe</a>
    @endif
</td>
                                    <td>{{ $item->expires_at?->translatedFormat('j F Y') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
