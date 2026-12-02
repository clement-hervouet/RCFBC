@php($activeCount = collect($filters)->except('periode')->filter()->count() + ($filters['periode'] !== 'tout' ? 1 : 0))
<details class="filters-panel" id="filters-panel" @if ($activeCount) open @endif>
    <summary>
        <span>Filtres @if ($activeCount)<span class="filters-count">({{ $activeCount }})</span>@endif</span>
    </summary>
<form method="get" action="{{ route('site.home') }}" class="filters" id="filters">
    <label>
        <span>Période</span>
        <select name="periode">
            @foreach (\App\Http\Controllers\SiteController::PERIODS as $value => $label)
                <option value="{{ $value }}" @selected($filters['periode'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>

    <label>
        <span>Catégorie</span>
        <select name="categorie">
            <option value="">Toutes</option>
            @foreach ($options['categories'] as $value => $label)
                <option value="{{ $value }}" @selected($filters['categorie'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>

    <label>
        <span>Genre</span>
        <select name="genre">
            <option value="">Tous</option>
            @foreach (\App\Http\Controllers\SiteController::GENDERS as $value => $label)
                <option value="{{ $value }}" @selected($filters['genre'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>

    <label>
        <span>Équipe</span>
        <select name="equipe">
            <option value="">Toutes</option>
            @foreach ($options['teams'] as $team)
                <option value="{{ $team }}" @selected($filters['equipe'] === $team)>{{ $team }}</option>
            @endforeach
        </select>
    </label>

    <label>
        <span>Lieu</span>
        <select name="lieu">
            <option value="">Tous</option>
            @foreach (\App\Http\Controllers\SiteController::VENUES as $value => $label)
                <option value="{{ $value }}" @selected($filters['lieu'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>

    <div class="filter-actions">
        <button type="submit" class="apply">Filtrer</button>
        @if ($hasFilters)
            <a href="{{ route('site.home') }}">Réinitialiser</a>
        @endif
    </div>
</form>
</details>
<script>
    // Apply a filter as soon as it changes; the button stays as a fallback.
    document.getElementById('filters').addEventListener('change', e => e.currentTarget.submit());
    document.querySelector('#filters .apply').hidden = true;
    // Filters are always shown on larger screens, folded by default on phones.
    if (window.matchMedia('(min-width: 521px)').matches) {
        document.getElementById('filters-panel').open = true;
    }
</script>
