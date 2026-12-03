{{--
    Team logo, or a badge with the team's initials when there is none
    (also used if the logo fails to load). The club's own badge uses its colour.
--}}
@php
    $src = $isClub ? \App\Support\ClubLogo::url() : ($logoId ? route('logo', $logoId) : null);
@endphp
@if ($src)
    <img src="{{ $src }}" alt="" loading="lazy" width="68" height="68"
         onerror="this.hidden=true;this.nextElementSibling.hidden=false">
@endif
<span class="badge {{ $isClub ? 'is-club' : '' }}" @if ($src) hidden @endif aria-hidden="true">{{ \App\Support\TeamBadge::initials($name) }}</span>
