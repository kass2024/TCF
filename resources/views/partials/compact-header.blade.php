<header class="figma-compact-header">
    <div class="container">
        <a href="{{ route('home') }}"><img src="{{ asset('media/design/figma-logo.webp') }}" alt="Réussir TCF-TEF Canada" width="158" height="50"></a>
        <a class="text-link" href="@yield('compact-link')">
            <span class="compact-label-desktop">@yield('compact-label')</span>
            <span class="compact-label-mobile">@hasSection('compact-label-mobile')@yield('compact-label-mobile')@else @yield('compact-label') @endif</span>
        </a>
    </div>
</header>
