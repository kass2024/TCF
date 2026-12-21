<span class="test-wave" aria-hidden="true">
    @foreach ([7, 12, 17, 9, 22, 14, 25, 12, 19, 10, 23, 15, 9, 24, 12, 19, 26, 14, 21, 10, 17, 25, 13, 21, 26, 11, 16, 24, 13, 21, 16, 23, 9, 15, 19] as $bar)
        <i style="--wave-height: {{ $bar }}px"></i>
    @endforeach
</span>
