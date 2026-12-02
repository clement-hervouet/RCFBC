@php
    $clubScore = $game->club_is_home ? $game->home_score : $game->away_score;
    $otherScore = $game->club_is_home ? $game->away_score : $game->home_score;
    $outcome = ! $game->is_played ? 'upcoming' : ($clubScore > $otherScore ? 'win' : ($clubScore < $otherScore ? 'loss' : 'draw'));
    $outcomeLabel = ['win' => 'Victoire', 'loss' => 'Défaite', 'draw' => 'Nul', 'upcoming' => 'À venir'][$outcome];
@endphp
<article class="match {{ $outcome }}">
    <div class="meta">
        <time datetime="{{ $game->starts_at->toIso8601String() }}">
            {{ ucfirst($game->starts_at->translatedFormat('D j M')) }} · {{ $game->starts_at->format('H\hi') }}
        </time>
        <span class="pill {{ $outcome }}">{{ $outcomeLabel }}</span>
    </div>

    <div class="teams">
        <div class="team home {{ $game->club_is_home ? 'is-club' : '' }}">
            @if ($game->home_logo_id)
                <img src="{{ route('logo', $game->home_logo_id) }}" alt="" loading="lazy" width="32" height="32">
            @else
                <span class="logo-empty"></span>
            @endif
            <span class="name">{{ $game->home_name }}</span>
        </div>

        <div class="score">
            @if ($game->is_played)
                <span @class(['winner' => $game->home_score > $game->away_score])>{{ $game->home_score }}</span><span class="sep">–</span><span @class(['winner' => $game->away_score > $game->home_score])>{{ $game->away_score }}</span>
            @else
                <span class="time">{{ $game->starts_at->format('H\hi') }}</span>
            @endif
        </div>

        <div class="team away {{ $game->club_is_home ? '' : 'is-club' }}">
            <span class="name">{{ $game->away_name }}</span>
            @if ($game->away_logo_id)
                <img src="{{ route('logo', $game->away_logo_id) }}" alt="" loading="lazy" width="32" height="32">
            @else
                <span class="logo-empty"></span>
            @endif
        </div>
    </div>

    <div class="level">
        @if ($showTeam)
            <strong>{{ \App\Http\Controllers\SiteController::teamTitle($game) }}</strong> ·
        @endif
        {{ $game->competition }}@if ($game->poule) · {{ $game->poule }}@endif
        @if ($game->location && ! $game->is_played)
            <span class="location">· {{ $game->location }}</span>
        @endif
    </div>
</article>
