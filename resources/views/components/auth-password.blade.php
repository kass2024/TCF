@props(['name', 'label', 'autocomplete', 'minimum' => null, 'help' => null])

<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="password-field">
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="password" placeholder="Votre mot de passe"
            autocomplete="{{ $autocomplete }}"
            @if ($minimum !== null) minlength="{{ $minimum }}" @endif
            @if ($help !== null) aria-describedby="{{ $name }}-help" @endif
            @error($name) aria-invalid="true" @enderror
            required
        >
        <button
            class="password-toggle"
            type="button"
            data-password-toggle
            aria-controls="{{ $name }}"
            aria-pressed="false"
            aria-label="{{ $name === 'password_confirmation' ? 'Afficher la confirmation du mot de passe' : 'Afficher le mot de passe' }}"
            hidden
        >
            <span class="icon icon-eye" aria-hidden="true"></span>
        </button>
    </div>
    @if ($help !== null)
        <p id="{{ $name }}-help" class="field-help">{{ $help }}</p>
    @endif
</div>
