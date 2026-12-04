@extends('frontend.layouts.app')

@section('title', 'Matches')

@section('content')
    <div class="container players-page">
        <div class="players-head">
            <div>
                <h1 class="players-title">{{ __('site.matches') }}</h1>
                <p class="muted" style="font-size: 0.9rem; margin-top: 4px;">{{ __('site.fixtures_subtitle') }}</p>
            </div>
            
            <div class="player-filters">
                <a href="{{ route('fixtures.index') }}" class="filter-btn {{ $status === 'all' ? 'active' : '' }}">{{ __('site.all') }}</a>
                <a href="{{ route('fixtures.index', ['status' => 'live']) }}" class="filter-btn {{ $status === 'live' ? 'active' : '' }}">{{ __('site.live_score.live') }}</a>
                <a href="{{ route('fixtures.index', ['status' => 'completed']) }}" class="filter-btn {{ $status === 'completed' ? 'active' : '' }}">{{ ucfirst(__('site.completed')) }}</a>
                <a href="{{ route('fixtures.index', ['status' => 'upcoming']) }}" class="filter-btn {{ $status === 'upcoming' ? 'active' : '' }}">{{ ucfirst(__('site.upcoming')) }}</a>
                @if ($status && $status !== 'all')
                    <a href="{{ route('fixtures.index') }}" class="filter-btn clear-btn">&#10005; {{ __('site.clear') }}</a>
                @endif
            </div>
        </div>

        <div class="match-grid">
            @forelse ($matches as $match)
                @if ($match->status === 'live')
                    @include('frontend.partials.live-match-card', ['match' => $match])
                @else
                <div class="match-card" data-href="{{ route('scoreboard.show', $match->scoreboard_route_key) }}">
                    <span class="badge badge-matchno">Match {{ $match->match_number }}</span>
                    <span class="badge badge-{{ $match->status }}">{{ $match->status === 'live' ? __('site.live_score.live') : __('site.' . $match->status) }}</span>
                    <div class="match-date-pill">{{ $match->match_date->translatedFormat('d M Y') }}</div>
                    <div class="match-teams">
                        <div class="match-team">
                            <img loading="lazy" class="team-logo" src="{{ $match->rcb_logo_url }}" alt="Real Challenger Boys">
                            <div class="match-score">{{ in_array($match->status, ['completed', 'live'], true) ? ($match->rcb_score ?: '-') : '-' }} <small>({{ in_array($match->status, ['completed', 'live'], true) ? ($match->rcb_overs ?: '-') : '-' }})</small></div>
                        </div>
                        <span class="vs-badge">vs</span>
                        <div class="match-team right">
                            <div class="match-score">{{ in_array($match->status, ['completed', 'live'], true) ? ($match->opponent_score ?: '-') : '-' }} <small>({{ in_array($match->status, ['completed', 'live'], true) ? ($match->opponent_overs ?: '-') : '-' }})</small></div>
                            @if ($match->opponent_logo_url)
                                <img loading="lazy" class="team-logo opponent" src="{{ $match->opponent_logo_url }}" alt="{{ $match->display_opponent_name }}">
                            @else
                                <span class="team-logo opponent">{{ mb_strtoupper(mb_substr($match->opponent_name, 0, 2)) }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="match-names">
                        <a href="{{ route('teams.profile', 'real-challenger-boys') }}">Real Challenger Boys</a>
                        <a href="{{ route('teams.profile', \Illuminate\Support\Str::slug($match->opponent_name)) }}">{{ $match->display_opponent_name }}</a>
                    </div>
                    @if ($match->status === 'live' || ($match->liveScoreSession && $match->liveScoreSession->status !== 'setup'))
                        <a class="match-footer live-match-footer" href="{{ route('live-score.show', $match->scoreboard_route_key) }}">
                            <i class="fas fa-broadcast-tower"></i> {{ $match->status === 'live' ? __('site.live_score.watch_live') : __('site.live_score.public_view') }}
                        </a>
                    @elseif ($match->status === 'completed' && $match->result_text)
                        <div class="match-footer {{ $match->won ? '' : 'lost' }}">{{ $match->result_text }}</div>
                    @else
                        <div class="match-footer">📍 {{ $match->venue }}</div>
                    @endif
                </div>
                @endif
            @empty
                <div class="card"><p class="muted">{{ __('site.no_matches') }}</p></div>
            @endforelse
        </div>

        @include('frontend.partials.pagination', ['paginator' => $matches])
    </div>
@endsection