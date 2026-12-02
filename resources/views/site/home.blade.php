<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $clubName }} · Résultats</title>
    <meta name="description" content="Résultats et calendrier des équipes de {{ $clubName }}.">
    @if ($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <style>:root { --primary: {{ $primary }}; --secondary: {{ $secondary }}; }</style>
</head>
<body class="layout-{{ $layout }}">
    @if ($logoUrl)
        {{-- Club logo repeated in light grey behind the page, staggered rows (quincunx). --}}
        <div class="tiles" aria-hidden="true">
            @for ($row = 0; $row < 14; $row++)
                <div class="tile-row">
                    @for ($i = 0; $i < 16; $i++)
                        <img src="{{ $logoUrl }}" alt="">
                    @endfor
                </div>
            @endfor
        </div>
    @endif

    <header class="site-header">
        <div class="wrap">
            <div>
                <p class="eyebrow">Résultats et calendrier</p>
                <h1>{{ $clubName }}</h1>
            </div>
            @if ($logoUrl)
                <img class="club-logo" src="{{ $logoUrl }}" alt="Logo {{ $clubName }}">
            @endif
        </div>
    </header>

    <main class="wrap">
        @include('site.partials.filters')

        @forelse ($groups as $group)
            <section class="group">
                @if ($group['title'])
                    <h2>{{ $group['title'] }}</h2>
                @endif
                @if ($group['subtitle'])
                    <p class="subtitle">{{ $group['subtitle'] }}</p>
                @endif

                @isset($group['days'])
                    @foreach ($group['days'] as $day)
                        <h3 class="day">{{ $day['title'] }}</h3>
                        <div class="matches">
                            @foreach ($day['games'] as $game)
                                @include('site.partials.match', ['game' => $game, 'showTeam' => true])
                            @endforeach
                        </div>
                    @endforeach
                @else
                    <div class="matches">
                        @foreach ($group['games'] as $game)
                            @include('site.partials.match', ['game' => $game, 'showTeam' => $layout !== 'teams'])
                        @endforeach
                    </div>
                @endisset
            </section>
        @empty
            <p class="empty">
                @if ($hasFilters)
                    Aucun match ne correspond à ces filtres. <a href="{{ route('site.home') }}">Tout afficher</a>
                @else
                    Aucun match pour le moment.
                @endif
            </p>
        @endforelse
    </main>

    <footer class="wrap site-footer">
        Données FFBB
        @if ($lastSync)
            · mises à jour le {{ \Illuminate\Support\Carbon::parse($lastSync)->timezone(config('app.timezone'))->translatedFormat('j F à H:i') }}
        @endif
    </footer>
</body>
</html>
