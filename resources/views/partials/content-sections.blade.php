@foreach ($sections as $section)
    <h2>{{ $section['title'] }}</h2>
    @foreach ($section['paragraphs'] ?? [] as $paragraph)
        <p>{{ $paragraph }}</p>
    @endforeach
    @if (! empty($section['list']))
        <ul>
            @foreach ($section['list'] as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
    @endif
@endforeach
