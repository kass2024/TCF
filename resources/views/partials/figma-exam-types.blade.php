@php
    $formats = [
        ['TCF Canada', 'France Éducation international', [35, 60, 60, 12], ['39 questions', '39 questions', '3 tâches', '3 tâches']],
        ['TEF Canada', 'CCI Paris Île-de-France', [40, 60, 60, 15], ['40 questions', '40 questions', '2 sections', '2 sections']],
    ];
    $skills = config('tcf.skills');
@endphp
<div class="design-exams" data-tabs>
    <div class="design-segment" role="tablist" aria-label="Format de l’examen">
        @foreach ($formats as [$name])
            <button type="button" role="tab" id="formation-tab-{{ $loop->index }}" aria-controls="formation-format-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $name }}</button>
        @endforeach
    </div>
    @foreach ($formats as [$name, $agency, $minutes, $items])
        <div class="design-exam-panel" id="formation-format-{{ $loop->index }}" role="tabpanel" aria-labelledby="formation-tab-{{ $loop->index }}" @unless($loop->first) hidden @endunless>
            <p class="design-format-org">Conçu par {{ $agency }}</p>
            <div class="design-exam-grid">
                @foreach (['ecoute','lecture','ecriture','oral'] as $key)
                    <article class="design-exam">
                        <div><h3>{{ $skills[$key]['title'] }}</h3><p>{{ $skills[$key]['description'] }}</p><a class="design-link" href="{{ route('page', $skills[$key]['path']) }}">{{ $loop->index < 2 ? 'S’entraîner' : 'Sujets récents' }} <span class="icon icon-arrow-right" aria-hidden="true"></span></a></div>
                        <div class="design-exam-duration"><strong>{{ $minutes[$loop->index] }}</strong><span>minutes</span><small>{{ $items[$loop->index] }}</small></div>
                    </article>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
