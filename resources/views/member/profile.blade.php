@extends('layouts.member')

@section('content')
    <header class="member-heading">
        <div>
            <h1>Profil TCF</h1>
            <p>Synthèse des quatre épreuves — {{ $mode === 'best' ? 'meilleurs résultats' : 'derniers résultats' }}.</p>
        </div>
        <div class="member-filter" style="margin:0">
            <a class="button button-outline" href="{{ route('member.profile', ['mode' => 'latest']) }}">Derniers résultats</a>
            <a class="button button-outline" href="{{ route('member.profile', ['mode' => 'best']) }}">Meilleurs résultats</a>
            <a class="button button-outline" href="{{ route('member.results') }}">Mes résultats</a>
        </div>
    </header>

    <section class="result-page">
        <div class="profile-callout">
            <div>
                <h2>Catégorie française Entrée express</h2>
                @if ($profile['complete'])
                    <p>
                        @if ($profile['eligible'])
                            Toutes les compétences atteignent au moins NCLC {{ $profile['target_nclc'] }} : vous remplissez le critère de langue française.
                        @else
                            Une ou plusieurs compétences sont sous NCLC {{ $profile['target_nclc'] }}. Compétence à travailler : <strong>{{ $profile['lowest_label'] }}</strong>.
                        @endif
                    </p>
                @else
                    <p>Le profil combiné sera disponible lorsque les quatre épreuves auront un résultat corrigé.</p>
                @endif
            </div>
            @if ($profile['complete'])
                <span class="profile-eligible {{ $profile['eligible'] ? 'is-good' : 'is-bad' }}">
                    {{ $profile['eligible'] ? '✅ Critère français rempli' : '❌ Critère français non rempli' }}
                </span>
            @endif
        </div>

        <section class="member-section">
            <div class="member-section-heading"><h2>Résumé par compétence</h2></div>
            <div class="member-card" style="overflow-x:auto">
                <table class="profile-table">
                    <thead>
                        <tr>
                            <th>Compétence</th>
                            <th>Score</th>
                            <th>CECR</th>
                            <th>NCLC</th>
                            <th>Objectif NCLC {{ $profile['target_nclc'] }}</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (['CO', 'CE', 'EE', 'EO'] as $section)
                            @php
                                $row = $profile['rows'][$section] ?? null;
                                $label = config('tcf_results.sections.'.$section.'.label', $section);
                            @endphp
                            @if ($row)
                                <tr class="{{ $profile['lowest_section'] === $section && $profile['complete'] ? 'is-lowest' : '' }}">
                                    <td>
                                        <strong>{{ $label }}</strong>
                                        @if ($profile['lowest_section'] === $section && $profile['complete'])
                                            <span class="pill" style="background:#fff1c9;color:#7a4c06">Compétence à travailler</span>
                                        @endif
                                        <small style="display:block;color:var(--muted)">{{ $row['test_title'] }} · {{ $row['date'] }}</small>
                                    </td>
                                    <td><strong>{{ $row['score'] }} / {{ $row['total'] }}</strong></td>
                                    <td><span class="pill">{{ $row['cefr'] }}</span></td>
                                    <td><strong>NCLC {{ $row['nclc'] }}</strong></td>
                                    <td><span class="pill {{ $row['target_nclc_met'] ? '' : 'is-bad' }}">{{ $row['target_nclc_met'] ? '✅ Atteint' : '❌ À travailler' }}</span></td>
                                    <td>
                                        <a class="text-link" href="{{ $row['url'] }}">Résultats</a>
                                        <a class="text-link" href="{{ $row['certificate_url'] }}" target="_blank" rel="noopener">Attestation TEST</a>
                                    </td>
                                </tr>
                            @else
                                <tr class="is-missing">
                                    <td><strong>{{ $label }}</strong></td>
                                    <td colspan="4">Résultat manquant</td>
                                    <td>
                                        <a class="button button-outline" style="min-height:2.2rem;padding:.35rem .7rem" href="{{ route('member.tests', ['skill' => config('tcf_results.sections.'.$section.'.skill')]) }}">Commencer</a>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if (! $profile['complete'])
            <section class="member-section">
                <div class="member-section-heading"><h2>Résultats manquants</h2></div>
                <div class="results-overview">
                    @foreach ($profile['missing'] as $missing)
                        <article class="results-section-card">
                            <h3>{{ $missing['label'] }} <small>{{ $missing['section'] }}</small></h3>
                            <p class="latest-meta">Aucun résultat corrigé pour cette épreuve.</p>
                            <p style="margin-top:.55rem"><a class="text-link" href="{{ $missing['url'] }}">Choisir une série <span class="icon icon-arrow-right" aria-hidden="true"></span></a></p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <p class="result-disclaimer">{{ config('tcf_results.disclaimer') }}</p>
    </section>
@endsection
