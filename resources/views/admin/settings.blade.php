@extends('admin.layout')

@section('title', 'Réglages')

@section('content')
    <section class="card">
        <h1>{{ $clubName }}</h1>
        <p class="muted">
            <a href="{{ $publicUrl }}" target="_blank" rel="noopener">Voir le site public</a>
            · <a href="{{ route('admin.setup.club') }}">Changer de club</a>
        </p>
    </section>

    <section class="card">
        <h2>Logo principal</h2>
        <div class="logo-row">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="Logo actuel" class="logo-preview">
            @endif
            <p class="muted">
                @if ($hasCustomLogo)
                    Logo envoyé depuis l'admin.
                @else
                    Logo FFBB, fond retiré automatiquement. Envoyez votre propre logo s'il s'affiche mal.
                @endif
            </p>
        </div>
        <form method="post" action="{{ route('admin.logo.upload') }}" enctype="multipart/form-data">
            @csrf
            <label for="logo">Nouveau logo (PNG, WebP ou SVG sans fond, 2 Mo max.)</label>
            <input id="logo" name="logo" type="file" accept="image/png,image/webp,image/svg+xml" required>
            @error('logo') <p class="error">{{ $message }}</p> @enderror
            <button class="primary">Envoyer</button>
        </form>
        @if ($hasCustomLogo)
            <form method="post" action="{{ route('admin.logo.remove') }}">
                @csrf
                <button>Revenir au logo FFBB</button>
            </form>
        @endif
    </section>

    <form method="post" action="{{ route('admin.settings.update') }}" class="card">
        @csrf
        <h2>Présentation</h2>
        @foreach ($layouts as $key => $label)
            <label class="inline">
                <input type="radio" name="layout" value="{{ $key }}" @checked(old('layout', $layout) === $key)>
                {{ $label }}
            </label>
        @endforeach
        @error('layout') <p class="error">{{ $message }}</p> @enderror

        <h2>Couleurs</h2>
        @include('admin.partials.colors')

        <button class="primary">Enregistrer</button>
    </form>

    <section class="card">
        <h2>Synchronisation FFBB</h2>
        <p>{{ $gameCount }} matchs enregistrés.</p>
        <p class="muted">
            Dernière synchro réussie :
            {{ $lastSync ? \Illuminate\Support\Carbon::parse($lastSync)->timezone(config('app.timezone'))->format('d/m/Y à H:i') : 'jamais' }}
        </p>
        @if ($lastError && (! $lastSync || $lastError['at'] > $lastSync))
            <p class="error">Dernière erreur ({{ \Illuminate\Support\Carbon::parse($lastError['at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}) : {{ $lastError['message'] }}</p>
        @endif
        <form method="post" action="{{ route('admin.sync') }}">
            @csrf
            <button>Synchroniser maintenant</button>
        </form>
    </section>
@endsection
