<div class="skill-grid">
    @foreach (config('tcf.skills') as $skill)
        <a class="skill-card" href="{{ route('page', $skill['path']) }}">
            <span class="skill-icon"><span class="icon icon-{{ $skill['icon'] }}" aria-hidden="true"></span></span>
            <h3>{{ $skill['title'] }}</h3>
            <p>{{ $skill['description'] }}</p>
            <span class="skill-link">Découvrir <span class="icon icon-arrow-right" aria-hidden="true"></span></span>
        </a>
    @endforeach
</div>
