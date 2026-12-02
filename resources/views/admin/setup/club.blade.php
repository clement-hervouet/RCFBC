@extends('admin.layout')

@section('title', 'Choix du club')

@section('content')
    <div class="card">
        <p class="step">Étape 1 sur 2</p>
        <h1>Quel club afficher ?</h1>
        @if ($current)
            <p class="muted">Club actuel : {{ $current }}. Choisir un autre club remplace l'affichage du site.</p>
        @endif

        <form method="get" action="{{ route('admin.setup.club') }}" class="search">
            <input name="q" value="{{ $query }}" placeholder="Nom du club ou de la ville" minlength="2" required autofocus>
            <button class="primary">Rechercher</button>
        </form>

        @if ($error)
            <p class="error">{{ $error }}</p>
        @endif
        @error('club_id') <p class="error">{{ $message }}</p> @enderror

        @if ($query !== '' && ! $error)
            @forelse ($results as $club)
                <form method="post" action="{{ route('admin.setup.club.save') }}" class="result">
                    @csrf
                    <input type="hidden" name="club_id" value="{{ $club['id'] }}">
                    @if ($club['logo_id'])
                        <img src="{{ rtrim(config('ffbb.base_url'), '/') }}/api/v1/assets/{{ $club['logo_id'] }}" alt="" width="40" height="40" loading="lazy">
                    @else
                        <span class="logo-placeholder"></span>
                    @endif
                    <span class="grow">
                        <strong>{{ $club['name'] }}</strong>
                        <small class="muted">{{ $club['city'] }} · {{ $club['code'] }}</small>
                    </span>
                    <button>Choisir</button>
                </form>
            @empty
                <p class="muted">Aucun club trouvé pour « {{ $query }} ».</p>
            @endforelse
        @endif
    </div>
@endsection
