@extends('layouts.member')

@section('content')
    <header class="member-heading">
        <div>
            <h1>Mes résultats</h1>
            <p>Historique par épreuve, progression et accès à votre profil TCF.</p>
        </div>
        <div class="member-filter" style="margin:0">
            <a class="button button-outline" href="{{ route('member.results', ['mode' => 'latest']) }}">Derniers résultats</a>
            <a class="button button-outline" href="{{ route('member.results', ['mode' => 'best']) }}">Meilleurs résultats</a>
            <a class="button button-outline" href="{{ route('member.tests') }}">Banque de tests</a>
        </div>
    </header>

    <section class="result-page">
        <div class="results-overview">
            @foreach ($history as $section => $data)
                @php
                    $items = $data['items'];
                    $latest = $data['latest'];
                    $max = max(1, (int) ($latest['total'] ?? \App\Support\TcfScoring::maxScore($section)));
                    $width = 300;
                    $height = 76;
                    $pad = 10;
                    $count = count($items);
                    $coords = [];
                    foreach ($items as $index => $item) {
                        $x = $count > 1 ? $pad + ($index * ($width - $pad * 2) / ($count - 1)) : $width / 2;
                        $ratio = min(1, max(0, ($item['score'] ?? 0) / max(1, $item['total'] ?? $max)));
                        $y = $height - $pad - ($ratio * ($height - $pad * 2));
                        $coords[] = [round($x, 1), round($y, 1)];
                    }
                    $polyline = collect($coords)->map(fn ($point) => $point[0].','.$point[1])->implode(' ');
                    $area = $coords ? $coords[0][0].','.($height - $pad).' '.$polyline.' '.$coords[$count - 1][0].','.($height - $pad) : '';
                @endphp
                <article class="results-section-card">
                    <h3>{{ $data['label'] }} <small>{{ $section }}</small></h3>
                    @if ($latest)
                        <p class="latest-score">{{ $latest['score'] }} <span style="font-size:.55em;color:var(--muted)">/ {{ $latest['total'] }}</span></p>
                        <p class="latest-meta">{{ $latest['cefr'] }} · NCLC {{ $latest['nclc'] }} · {{ $latest['label'] }}</p>
                        <svg class="sparkline" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="Progression {{ $data['label'] }}">
                            @if ($count > 1)
                                <polygon class="spark-area" points="{{ $area }}"></polygon>
                                <polyline class="spark-line" points="{{ $polyline }}"></polyline>
                            @endif
                            @foreach ($coords as $index => $point)
                                <circle class="spark-dot" cx="{{ $point[0] }}" cy="{{ $point[1] }}" r="{{ $count === 1 ? 4 : 2.4 }}"></circle>
                            @endforeach
                        </svg>
                        <ul class="history-list">
                            @foreach (array_slice(array_reverse($items), 0, 6) as $item)
                                <li>
                                    <a href="{{ $item['url'] }}">
                                        <span>{{ $item['label'] }} · {{ $item['title'] }}</span>
                                        <strong>{{ $item['score'] }}/{{ $item['total'] }}</strong>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="latest-meta">Aucune tentative pour cette épreuve.</p>
                        <p style="margin-top:.5rem"><a class="text-link" href="{{ route('member.tests', ['skill' => config('tcf_results.sections.'.$section.'.skill')]) }}">Commencer une série <span class="icon icon-arrow-right" aria-hidden="true"></span></a></p>
                    @endif
                </article>
            @endforeach
        </div>

        @if ($profile['complete'])
            <section class="profile-callout">
                <div>
                    <h2>Profil TCF — {{ $mode === 'best' ? 'meilleurs résultats' : 'derniers résultats' }}</h2>
                    <p>
                        Catégorie française Entrée express :
                        <strong>{{ $profile['eligible'] ? '✅ admissible (NCLC ≥ 7 partout)' : '❌ objectif NCLC ' . $profile['target_nclc'] . ' non atteint partout' }}</strong>
                        @if ($profile['lowest_label'])
                            · Compétence à travailler : <strong>{{ $profile['lowest_label'] }}</strong>
                        @endif
                    </p>
                </div>
                <a class="button" href="{{ route('member.profile', ['mode' => $mode]) }}">Voir mon profil TCF</a>
            </section>
        @else
            <section class="profile-callout">
                <div>
                    <h2>Profil TCF incomplet</h2>
                    <p>Il manque encore {{ count($profile['missing']) }} épreuve{{ count($profile['missing']) > 1 ? 's' : '' }} pour afficher le profil TCF combiné :
                        {{ collect($profile['missing'])->pluck('label')->implode(', ') }}.</p>
                </div>
                <a class="button button-outline" href="{{ route('member.profile', ['mode' => $mode]) }}">Voir les résultats manquants</a>
            </section>
        @endif

        <section class="member-section">
            <div class="member-section-heading"><h2>Toutes mes tentatives</h2></div>
            @include('member.attempt-table')
        </section>
        <div class="member-pagination">{{ $attempts->links() }}</div>
        <p class="result-disclaimer">{{ config('tcf_results.disclaimer') }}</p>
    </section>
@endsection
