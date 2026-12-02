<div class="colors">
    <label>
        Couleur principale
        <input type="color" name="primary" value="{{ old('primary', $primary) }}">
    </label>
    <label>
        Couleur secondaire
        <input type="color" name="secondary" value="{{ old('secondary', $secondary) }}">
    </label>
</div>
@error('primary') <p class="error">{{ $message }}</p> @enderror
@error('secondary') <p class="error">{{ $message }}</p> @enderror
