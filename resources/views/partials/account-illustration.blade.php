<aside class="account-illustration">
    <h2>{{ $accountTitle }}</h2>
    <p>{{ $accountText }}</p>
    <div class="account-art" aria-hidden="true">
        <img src="{{ asset('media/design/figma-candidate-back.webp') }}" alt="" width="1024" height="1024" fetchpriority="high">
        <img class="account-ring" src="{{ asset('media/design/figma-ring.svg') }}" alt="" width="532" height="532">
        <img class="account-candidate-front" src="{{ asset('media/design/figma-candidate-front.webp') }}" alt="" width="1024" height="1024" fetchpriority="high">
        <div class="design-float account-demo">
            <strong>Compréhension orale</strong>
            <small>{{ \App\Support\FreeTrial::QUESTION_LIMIT }} questions · 35 min</small>
            <span class="design-demo-track">
                <span class="design-play">▶</span>
                <span class="design-wave">@foreach ([9, 16, 11, 22, 26, 13, 29, 17, 28, 18, 32, 16, 23, 16, 24, 14, 25, 10, 18, 12, 16, 8, 16, 9] as $height)<i style="--bar: {{ $height }}px; --motion-index: {{ $loop->index }}"></i>@endforeach</span>
            </span>
        </div>
        <div class="design-float design-candidate-note"><span>GS</span><div><strong>Gloria Stephan</strong><small>NCLC 9 après un mois</small></div></div>
    </div>
</aside>
