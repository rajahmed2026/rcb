@extends('backend.layout')

@section('title', __('site.live_score.live_console'))

@php
    $hasState = $snapshot['available'] ?? false;
    $stateStatus = $hasState ? $snapshot['status'] : 'setup';
    $rcbName = $rcbTeam?->display_name ?? 'Real Challenger Boys';
    $opponentName = $match->display_opponent_name;
    $matchTitle = $match->match_name ?: ($rcbName . ' vs ' . $opponentName);
    $formatOvers = preg_match('/(\d+)/', (string) $match->format, $formatMatch) ? (int) $formatMatch[1] : 15;
    $setupBattingSide = 'rcb';
    if ($match->toss_winner_id && $match->toss_elected && $rcbTeam) {
        $tossSide = (int) $match->toss_winner_id === (int) $rcbTeam->id ? 'rcb' : 'opponent';
        $setupBattingSide = $match->toss_elected === 'bat' ? $tossSide : ($tossSide === 'rcb' ? 'opponent' : 'rcb');
    }
    $initialTossSide = $hasState && $snapshot['toss']['winner_id']
        ? ((int) $snapshot['toss']['winner_id'] === (int) ($rcbTeam?->id ?? 0) ? 'rcb' : 'opponent')
        : '';
@endphp

@section('content')
<main class="live-score-page live-score-console"
      id="liveConsole"
      data-state-url="{{ route('admin.live_scoring.state', $match) }}"
      data-start-url="{{ route('admin.live_scoring.start', $match) }}"
      data-toss-url="{{ route('admin.live_scoring.toss', $match) }}"
      data-crease-url="{{ route('admin.live_scoring.crease', $match) }}"
      data-delivery-url="{{ route('admin.live_scoring.delivery', $match) }}"
      data-undo-url="{{ route('admin.live_scoring.undo', $match) }}"
      data-second-url="{{ route('admin.live_scoring.second_innings', $match) }}"
      data-note-url="{{ route('admin.live_scoring.note', $match) }}"
      data-finish-url="{{ route('admin.live_scoring.finish', $match) }}"
      data-rcb-name="{{ $rcbName }}"
      data-opponent-name="{{ $opponentName }}">
    <header class="lc-head">
        <h1><span class="li-live-dot"></span>{{ __('site.live_score.live_console') }} <span class="lc-match-title">— {{ $matchTitle }}</span></h1>
        <div class="lc-head-actions">
            <a class="lc-btn" href="{{ $hasState ? route('live-score.show', $match->scoreboard_route_key) : route('scoreboard.show', $match->scoreboard_route_key) }}" target="_blank" rel="noopener">
                <i class="fas fa-external-link-alt" aria-hidden="true"></i> {{ __('site.live_score.view_website') }}
            </a>
            <a class="lc-btn" href="{{ route('admin.live_scoring.index') }}">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> {{ __('site.live_score.admin_title') }}
            </a>
        </div>
    </header>

    <div class="lc-alert" id="lcAlert" role="alert" aria-live="polite"></div>

    <section class="lc-card lc-setup-card" id="lcSetup" @if ($hasState) hidden @endif>
        <h2>{{ __('site.live_score.setup_title') }}</h2>
        <form id="lcStartForm" class="lc-setup-grid">
            <label>
                <span>{{ __('site.live_score.batting_first') }}</span>
                <select name="batting_side" id="lcSetupSide" required>
                    <option value="rcb" @selected($setupBattingSide === 'rcb')>{{ $rcbName }}</option>
                    <option value="opponent" @selected($setupBattingSide === 'opponent')>{{ $opponentName }}</option>
                </select>
            </label>
            <label>
                <span>{{ __('site.live_score.toss_winner') }}</span>
                <select name="toss_winner_side" id="lcSetupToss">
                    <option value="">{{ __('site.live_score.no_toss') }}</option>
                    <option value="rcb">{{ $rcbName }}</option>
                    <option value="opponent">{{ $opponentName }}</option>
                </select>
            </label>
            <label>
                <span>{{ __('site.live_score.elected_to') }}</span>
                <select name="toss_decision" id="lcSetupDecision">
                    <option value="bat">{{ __('site.live_score.bat') }}</option>
                    <option value="bowl">{{ __('site.live_score.bowl') }}</option>
                </select>
            </label>
            <label>
                <span>{{ __('site.live_score.max_overs') }}</span>
                <input type="number" name="max_overs" id="lcSetupOvers" min="1" max="50" value="{{ $formatOvers }}" required>
            </label>
            <div class="lc-setup-action">
                <button class="lc-btn primary" type="submit"><i class="fas fa-broadcast-tower" aria-hidden="true"></i> {{ __('site.live_score.start_scoring') }}</button>
            </div>
        </form>
    </section>

    <div id="lcLiveContent" @unless ($hasState) hidden @endunless>
        <nav class="lc-tabs" role="tablist" aria-label="{{ __('site.live_score.console_tabs') }}">
            <button type="button" class="lc-tab active" id="lcScoreTabButton" role="tab" aria-selected="true" aria-controls="lcScoreTab" data-lc-tab="score">
                <i class="fas fa-cricket-bat-ball" aria-hidden="true"></i> {{ __('site.live_score.score_tab') }}
            </button>
            <button type="button" class="lc-tab" id="lcInfoTabButton" role="tab" aria-selected="false" aria-controls="lcInfoTab" data-lc-tab="info">
                <i class="fas fa-coins" aria-hidden="true"></i> {{ __('site.live_score.toss_match_info') }}
            </button>
        </nav>

        <section class="lc-tab-panel active" id="lcScoreTab" role="tabpanel" aria-labelledby="lcScoreTabButton">
            <div class="lc-score-layout">
                <section class="lc-card lc-score-card">
                    <div class="lc-score-card-head">
                        <div>
                            <span class="lc-team-name" id="lcBattingName">{{ $stateStatus === 'live' && ($snapshot['batting_side'] ?? '') === 'opponent' ? $opponentName : $rcbName }}</span>
                            <span class="lc-score-status" id="lcStatus">{{ __('site.live_score.' . $stateStatus) }}</span>
                        </div>
                        <span class="lc-innings-text" id="lcInningsLabel">
                            {{ __('site.live_score.innings') }} {{ $snapshot['innings_number'] ?? 1 }}
                        </span>
                    </div>
                    <div class="lc-score-line">
                        <strong id="lcRuns">{{ $snapshot['current_innings']['runs'] ?? 0 }}</strong>
                        <span>-</span>
                        <strong id="lcWickets">{{ $snapshot['current_innings']['wickets'] ?? 0 }}</strong>
                        <small>(<span id="lcOvers">{{ $snapshot['current_innings']['overs'] ?? '0.0' }}</span> / <span id="lcMaxOvers">{{ $snapshot['max_overs'] ?? $formatOvers }}</span>)</small>
                    </div>
                    <div class="lc-target" id="lcTargetLine"></div>
                    <div class="lc-score-metrics">
                        <div><span>{{ __('site.live_score.run_rate') }}</span><strong id="lcRunRate">0.00</strong></div>
                        <div><span>{{ __('site.live_score.extras') }}</span><strong id="lcExtras">0</strong></div>
                        <div><span>{{ __('site.live_score.runs_required') }}</span><strong id="lcRunsRequired">—</strong></div>
                        <div><span>{{ __('site.live_score.balls_remaining') }}</span><strong id="lcBallsRemaining">—</strong></div>
                    </div>
                    <p class="lc-hint" id="lcSetupHint">{{ __('site.live_score.setup_required') }}</p>
                </section>

                <section class="lc-card lc-players-card">
                    <form id="lcCreaseForm">
                        <div class="lc-over-hint" id="lcOverChangeHint" role="status" hidden>
                            <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
                            <span id="lcOverChangeHintText"></span>
                        </div>
                        <div class="lc-player-grid">
                            <label class="lc-selection-field" id="lcStrikerField">
                                <span><i class="fas fa-baseball-bat-ball" aria-hidden="true"></i> {{ __('site.live_score.striker') }}</span>
                                <select name="striker_id" id="lcStriker"></select>
                            </label>
                            <label class="lc-selection-field" id="lcNonStrikerField">
                                <span>{{ __('site.live_score.non_striker') }}</span>
                                <select name="non_striker_id" id="lcNonStriker"></select>
                            </label>
                            <label class="lc-selection-field" id="lcBowlerField">
                                <span><i class="fas fa-baseball" aria-hidden="true"></i> {{ __('site.live_score.bowler') }}</span>
                                <div class="lc-bowler-select-wrap">
                                    <select name="bowler_id" id="lcBowler"></select>
                                    <span class="lc-bowler-figures" id="lcBowlerFigures" aria-hidden="true" hidden></span>
                                </div>
                            </label>
                            <button class="lc-btn swap-strike" type="button" id="lcSwapStrike">
                                <i class="fas fa-exchange-alt" aria-hidden="true"></i> {{ __('site.live_score.swap_strike') }}
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            <section class="lc-card lc-scoring-card">
                <div class="lc-over-strip">
                    <strong>{{ __('site.live_score.this_over') }} <span id="lcOverNumber">1</span></strong>
                    <div class="lc-over-balls" id="lcOverBalls"></div>
                    <span class="lc-over-total">{{ __('site.live_score.total') }} <b id="lcOverTotal">0</b></span>
                </div>

                <div class="lc-current-batters" id="lcCurrentBatters"></div>

                <div class="lc-action-heading">
                    <strong>{{ __('site.live_score.tap_runs') }}</strong>
                    <button class="lc-btn lc-undo" type="button" id="lcUndoBtn"><i class="fas fa-undo" aria-hidden="true"></i> {{ __('site.live_score.undo') }}</button>
                </div>
                <div class="lc-modes" role="group" aria-label="{{ __('site.live_score.extra_type') }}">
                    @foreach (['' => 'normal', 'wide' => 'wide', 'no_ball' => 'no_ball', 'bye' => 'bye', 'leg_bye' => 'leg_bye'] as $value => $key)
                        <button type="button" class="lc-mode{{ $value === '' ? ' active' : '' }}" data-extra="{{ $value }}">{{ __('site.live_score.' . $key) }}</button>
                    @endforeach
                </div>

                <div class="lc-run-pad" id="lcRunPad">
                    @foreach ([0, 1, 2, 3, 4, 5, 6] as $run)
                        <button type="button" class="lc-run{{ $run === 4 ? ' boundary-four' : ($run === 6 ? ' boundary-six' : '') }}" data-run="{{ $run }}">{{ $run }}</button>
                    @endforeach
                </div>

                <button class="lc-wicket-button" type="button" id="lcWicketToggle" aria-expanded="false">
                    <i class="fas fa-times-circle" aria-hidden="true"></i> {{ __('site.live_score.wicket') }}
                </button>
                <div class="lc-wicket-panel" id="lcWicketPanel" hidden>
                    <label class="lc-wicket-field" id="lcDismissalField">
                        <span>{{ __('site.live_score.dismissal') }}</span>
                        <select id="lcDismissal">
                            <option value="bowled">{{ __('site.live_score.bowled') }}</option>
                            <option value="caught">{{ __('site.live_score.caught') }}</option>
                            <option value="lbw">{{ __('site.live_score.lbw') }}</option>
                            <option value="run_out">{{ __('site.live_score.run_out') }}</option>
                            <option value="stumped">{{ __('site.live_score.stumped') }}</option>
                            <option value="caught_and_bowled">{{ __('site.live_score.caught_and_bowled') }}</option>
                            <option value="hit_wicket">{{ __('site.live_score.hit_wicket') }}</option>
                        </select>
                    </label>
                    <label class="lc-wicket-field" id="lcDismissedPlayerField">
                        <span>{{ __('site.live_score.dismissed_batter') }}</span>
                        <select id="lcDismissedPlayer"></select>
                    </label>
                    <label class="lc-wicket-field" id="lcFielderField" hidden>
                        <span>{{ __('site.live_score.fielder') }}</span>
                        <select id="lcFielder"></select>
                    </label>
                    <label class="lc-wicket-field" id="lcWicketRunsField">
                        <span>{{ __('site.live_score.runs') }}</span>
                        <input type="number" id="lcWicketRuns" min="0" max="6" value="0">
                    </label>
                    <div class="lc-wicket-actions">
                        <button class="lc-btn danger" type="button" id="lcRecordWicket">{{ __('site.live_score.record_wicket') }}</button>
                        <button class="lc-btn" type="button" id="lcCancelWicket">{{ __('site.admin.cancel') }}</button>
                    </div>
                </div>
                <label class="lc-commentary">
                    <span>{{ __('site.live_score.commentary') }}</span>
                    <input type="text" id="lcCommentary" maxlength="255" placeholder="{{ __('site.live_score.commentary_placeholder') }}">
                </label>
            </section>

            <section class="lc-card">
                <h2>{{ __('site.live_score.bowler_overs') }}</h2>
                <div class="lc-table-wrap">
                    <table class="lc-stats-table">
                        <thead>
                            <tr>
                                <th>{{ __('site.live_score.bowler') }}</th>
                                <th>{{ __('site.live_score.overs') }}</th>
                                <th>{{ __('site.live_score.maidens') }}</th>
                                <th>{{ __('site.runs') }}</th>
                                <th>{{ __('site.live_score.wickets') }}</th>
                                <th>{{ __('site.live_score.wide_short') }}</th>
                                <th>{{ __('site.live_score.no_ball_short') }}</th>
                                <th>{{ __('site.live_score.economy') }}</th>
                            </tr>
                        </thead>
                        <tbody id="lcBowlerStats">
                            <tr><td colspan="8" class="lc-empty-row">{{ __('site.live_score.no_bowler_data') }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="lc-card">
                <h2>{{ __('site.live_score.recent_balls') }}</h2>
                <div class="lc-recent-balls" id="lcRecentBalls"></div>
            </section>

            <div class="lc-bottom-grid">
                <section class="lc-card">
                    <h2>{{ __('site.live_score.match_note') }}</h2>
                    <form id="lcNoteForm">
                        <textarea name="note" id="lcNote" rows="3" maxlength="2000">{{ $snapshot['note'] ?? '' }}</textarea>
                        <button class="lc-btn" type="submit">{{ __('site.live_score.save_note') }}</button>
                    </form>
                </section>
                <section class="lc-card" id="lcFinishCard">
                    <h2>{{ __('site.live_score.finish_match') }}</h2>
                    <form id="lcFinishForm" class="lc-finish-grid">
                        <label>
                            <span>{{ __('site.live_score.result_text') }}</span>
                            <input name="result_text" maxlength="255">
                        </label>
                        <label>
                            <span>{{ __('site.live_score.winner') }}</span>
                            <select name="winner" id="lcWinner" required>
                                <option value="rcb">{{ $rcbName }}</option>
                                <option value="opponent">{{ $opponentName }}</option>
                                <option value="tie">{{ __('site.live_score.tie') }}</option>
                            </select>
                        </label>
                        <label>
                            <span>{{ __('site.live_score.player_of_match') }}</span>
                            <select name="player_of_match_id" id="lcPlayerOfMatch"></select>
                        </label>
                        <button class="lc-btn danger" type="submit">{{ __('site.live_score.finish_match') }}</button>
                    </form>
                </section>
            </div>

            <section class="lc-card lc-transition-card" id="lcSecondInnings" hidden>
                <h2>{{ __('site.live_score.start_second_innings') }}</h2>
                <form id="lcSecondForm" class="lc-player-grid">
                    <label><span>{{ __('site.live_score.striker') }}</span><select name="striker_id" id="lcSecondStriker" required></select></label>
                    <label><span>{{ __('site.live_score.non_striker') }}</span><select name="non_striker_id" id="lcSecondNonStriker" required></select></label>
                    <label><span>{{ __('site.live_score.bowler') }}</span><select name="bowler_id" id="lcSecondBowler" required></select></label>
                    <button class="lc-btn primary" type="submit">{{ __('site.live_score.start_second_innings') }}</button>
                </form>
            </section>

            <section class="lc-card lc-completed-card" id="lcCompleted" hidden>
                <strong><i class="fas fa-check-circle" aria-hidden="true"></i> {{ __('site.live_score.completed') }}</strong>
                <p id="lcResultText">{{ $match->result_text }}</p>
                <button class="lc-btn danger" type="button" id="lcUndoFinalBtn" hidden><i class="fas fa-undo" aria-hidden="true"></i> {{ __('site.live_score.undo') }}</button>
                <a class="lc-btn primary" href="{{ route('live-score.show', $match->scoreboard_route_key) }}" target="_blank" rel="noopener">{{ __('site.live_score.public_view') }}</a>
            </section>
        </section>

        <section class="lc-tab-panel" id="lcInfoTab" role="tabpanel" aria-labelledby="lcInfoTabButton" hidden>
            <section class="lc-card">
                <h2><i class="fas fa-coins" aria-hidden="true"></i> {{ __('site.live_score.toss_title') }}</h2>
                <form id="lcTossForm" class="lc-setup-grid lc-toss-grid">
                    <label>
                        <span>{{ __('site.live_score.toss_winner') }}</span>
                        <select name="toss_winner_side" id="lcTossWinner">
                            <option value="">{{ __('site.live_score.no_toss') }}</option>
                            <option value="rcb">{{ $rcbName }}</option>
                            <option value="opponent">{{ $opponentName }}</option>
                        </select>
                    </label>
                    <label>
                        <span>{{ __('site.live_score.elected_to') }}</span>
                        <select name="toss_decision" id="lcTossDecision">
                            <option value="bat">{{ __('site.live_score.bat') }}</option>
                            <option value="bowl">{{ __('site.live_score.bowl') }}</option>
                        </select>
                    </label>
                    <div class="lc-setup-action">
                        <button class="lc-btn primary" type="submit">{{ __('site.live_score.save_toss') }}</button>
                    </div>
                </form>
            </section>
            <section class="lc-card">
                <h2><i class="fas fa-circle-info" aria-hidden="true"></i> {{ __('site.live_score.match_information') }}</h2>
                <div class="lc-info-grid">
                    <div><small>{{ __('site.live_score.match') }}</small><strong>{{ $matchTitle }}</strong></div>
                    <div><small>{{ __('site.live_score.format') }}</small><strong>{{ $match->format }}</strong></div>
                    <div><small>{{ __('site.live_score.venue') }}</small><strong>{{ $match->venue ?: '—' }}</strong></div>
                    <div><small>{{ __('site.live_score.max_overs') }}</small><strong id="lcInfoOvers">{{ $snapshot['max_overs'] ?? $formatOvers }}</strong></div>
                    <div><small>{{ __('site.admin.date_time') }}</small><strong>{{ $match->match_date->format('d M Y, h:i A') }}</strong></div>
                </div>
            </section>
        </section>
    </div>
</main>

<script>
(() => {
    const root = document.getElementById('liveConsole');
    const players = @json($playerOptions);
    const labels = {
        choose: @json(__('site.live_score.select_player')),
        live: @json(__('site.live_score.live')),
        completed: @json(__('site.live_score.completed')),
        inningsBreak: @json(__('site.live_score.innings_break')),
        setup: @json(__('site.live_score.not_started')),
        innings: @json(__('site.live_score.innings')),
        target: @json(__('site.live_score.target')),
        noBalls: @json(__('site.live_score.no_deliveries')),
        noBowler: @json(__('site.live_score.no_bowler_data')),
        noBatter: @json(__('site.live_score.no_batters_selected')),
        strike: @json(__('site.live_score.on_strike')),
        nonStrike: @json(__('site.live_score.non_striker')),
        chooseNextBowler: @json(__('site.live_score.choose_next_bowler')),
        chooseNextBatter: @json(__('site.live_score.choose_next_batter')),
        chooseFielder: @json(__('site.live_score.choose_fielder')),
        topPerformer: @json(__('site.live_score.top_performer')),
        overLimit: @json(__('site.live_score.over_limit')),
        runs: @json(__('site.runs')),
        balls: @json(__('site.live_score.balls')),
        tapRuns: @json(__('site.live_score.tap_runs')),
        csrfExpired: @json(__('site.live_score.csrf_expired')),
        requestFailed: @json(__('site.live_score.request_failed')),
        finishConfirm: @json(__('site.live_score.finish_confirm')),
        undoConfirm: @json(__('site.live_score.undo_confirm')),
        wide: @json(__('site.live_score.wide')),
        noBall: @json(__('site.live_score.no_ball')),
        bye: @json(__('site.live_score.bye')),
        legBye: @json(__('site.live_score.leg_bye')),
        name: @json(__('site.players')),
        overs: @json(__('site.live_score.overs')),
        oversShort: @json(__('site.scorecard.overs_short')),
    };
    let state = @json($snapshot);
    let selectedExtra = '';
    let wicketOpen = false;
    let busy = false;
    let creaseDraft = null;
    let secondInningsDraft = null;
    let creaseDraftVersion = 0;
    let creaseNeedsSave = false;
    let finishWinner = null;
    let playerOfMatchManuallySelected = false;
    let suggestedPlayerOfMatch = '';
    let playerOfMatchOptionsSignature = '';
    const alertBox = document.getElementById('lcAlert');

    function showError(message) {
        alertBox.textContent = message;
        alertBox.classList.add('visible');
    }

    function clearError() {
        alertBox.textContent = '';
        alertBox.classList.remove('visible');
    }

    async function send(url, method, data) {
        clearError();
        const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (method !== 'GET') {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            if (!token) throw new Error(labels.csrfExpired);
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-TOKEN'] = token;
        }

        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers,
            body: data ? JSON.stringify(data) : undefined,
        });
        const contentType = response.headers.get('content-type') || '';
        const result = contentType.includes('application/json') ? await response.json() : {};

        if (response.status === 419) throw new Error(labels.csrfExpired);
        if (!response.ok) {
            const validationErrors = result.errors ? Object.values(result.errors).flat().join(' ') : '';
            throw new Error(validationErrors || result.message || labels.requestFailed);
        }
        return result;
    }

    async function update(url, method, data) {
        if (busy) return;
        const requestCreaseVersion = url === root.dataset.creaseUrl ? creaseDraftVersion : null;
        busy = true;
        updateControls();
        try {
            const nextState = await send(url, method, data);
            if (url === root.dataset.creaseUrl) {
                if (requestCreaseVersion === creaseDraftVersion) {
                    creaseDraft = null;
                } else {
                    creaseNeedsSave = true;
                }
            }
            if (url === root.dataset.secondUrl) secondInningsDraft = null;
            render(nextState);
        } catch (error) {
            showError(error.message || labels.requestFailed);
        } finally {
            busy = false;
            updateControls();
            if (creaseNeedsSave) {
                creaseNeedsSave = false;
                saveCreaseDraft();
            }
        }
    }

    function saveCreaseDraft() {
        if (!creaseDraft) return;
        if (busy) {
            creaseNeedsSave = true;
            return;
        }
        creaseNeedsSave = false;
        update(root.dataset.creaseUrl, 'PUT', {
            striker_id: creaseDraft.striker_id || null,
            non_striker_id: creaseDraft.non_striker_id || null,
            bowler_id: creaseDraft.bowler_id || null,
        });
    }

    function getPlayerName(id) {
        return state.players?.[id]?.name || players.rcb.concat(players.opponent).find((player) => String(player.id) === String(id))?.name || '—';
    }

    function bowlerLegalBalls(id, innings = state.current_innings) {
        return Number((innings?.bowlers || []).find((bowler) => String(bowler.id) === String(id))?.legal_balls || 0);
    }

    function maxOversPerBowler() {
        const maxOvers = Number(state.max_overs || 0);
        return maxOvers >= 10 && maxOvers <= 15 ? 3 : Math.max(1, Math.ceil(maxOvers / 5));
    }

    function fillSelect(select, side, selectedId, excludedIds = []) {
        if (!select) return;
        const selected = String(selectedId ?? '');
        if (document.activeElement === select) return;
        const excluded = new Set(excludedIds.map((id) => String(id ?? '')).filter(Boolean));
        select.replaceChildren();
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = labels.choose;
        select.appendChild(placeholder);
        (players[side] || []).forEach((player) => {
            if (excluded.has(String(player.id))) return;
            const option = document.createElement('option');
            option.value = player.id;
            option.textContent = player.name;
            if (select.id === 'lcBowler') {
                const legalBalls = bowlerLegalBalls(player.id);
                const overs = `${Math.floor(legalBalls / 6)}.${legalBalls % 6}`;
                if (String(player.id) !== selected) {
                    option.textContent = `${player.name} (${overs} ${labels.oversShort}, ${legalBalls} ${labels.balls})`;
                }
                option.disabled = legalBalls >= maxOversPerBowler() * 6 && String(player.id) !== selected;
                if (option.disabled) option.textContent += ` — ${labels.overLimit}`;
            }
            select.appendChild(option);
        });
        select.value = selected;
    }

    function updateBowlerFigures(innings) {
        const select = document.getElementById('lcBowler');
        const figures = document.getElementById('lcBowlerFigures');
        const bowlerId = select.value;
        if (!bowlerId) {
            figures.textContent = '';
            figures.hidden = true;
            return;
        }
        const legalBalls = bowlerLegalBalls(bowlerId, innings);
        figures.textContent = `${Math.floor(legalBalls / 6)}.${legalBalls % 6} ${labels.oversShort} · ${legalBalls} ${labels.balls}`;
        figures.hidden = false;
    }

    function updatePlayerSelectionGuidance(innings) {
        const current = state.current || {};
        const strikerMissing = !current.striker_id;
        const nonStrikerMissing = !current.non_striker_id;
        const bowlerMissing = !current.bowler_id;
        const legalBalls = Number(innings.legal_balls || 0);
        const overComplete = state.status === 'live' && legalBalls > 0 && legalBalls % 6 === 0 && bowlerMissing;

        document.getElementById('lcStrikerField').classList.toggle('needs-attention', strikerMissing);
        document.getElementById('lcNonStrikerField').classList.toggle('needs-attention', nonStrikerMissing);
        document.getElementById('lcBowlerField').classList.toggle('needs-attention', bowlerMissing);

        const hint = document.getElementById('lcOverChangeHint');
        const text = document.getElementById('lcOverChangeHintText');
        const needsBatter = state.status === 'live' && (strikerMissing || nonStrikerMissing);
        hint.hidden = !(overComplete || needsBatter || (state.status === 'live' && bowlerMissing));
        text.textContent = overComplete || bowlerMissing ? labels.chooseNextBowler : labels.chooseNextBatter;
    }

    function updateWicketFields() {
        const dismissal = document.getElementById('lcDismissal').value;
        const fielderRequired = ['caught', 'run_out', 'stumped'].includes(dismissal);
        const fielderField = document.getElementById('lcFielderField');
        const fielderSelect = document.getElementById('lcFielder');
        fielderField.hidden = !fielderRequired;
        if (!fielderRequired) fielderSelect.value = '';
        fielderField.classList.toggle('needs-attention', fielderRequired && !fielderSelect.value);
    }

    function updatePlayerOfMatchOptions() {
        const winner = document.getElementById('lcWinner').value || 'rcb';
        const select = document.getElementById('lcPlayerOfMatch');
        const winnerChanged = winner !== finishWinner;
        const previousSelection = select.value;
        if (winnerChanged) {
            finishWinner = winner;
            playerOfMatchManuallySelected = false;
            playerOfMatchOptionsSignature = '';
        }

        const sides = winner === 'tie' ? ['rcb', 'opponent'] : [winner];
        const candidateMap = new Map();
        sides.forEach((side) => {
            (players[side] || []).forEach((player) => {
                const id = String(player.id);
                if (!candidateMap.has(id)) {
                    candidateMap.set(id, {
                        id,
                        name: player.name,
                        order: candidateMap.size,
                        runs: 0,
                        wickets: 0,
                        score: 0,
                    });
                }
            });
        });
        const candidates = Array.from(candidateMap.values());
        const candidatesById = new Map(candidates.map((candidate) => [candidate.id, candidate]));
        Object.entries(state.innings || {}).forEach(([inningsNumber, innings]) => {
            const battingSide = state.innings_sides?.[inningsNumber];
            if (!battingSide || !innings) return;
            const battingTeamSide = String(battingSide);
            const bowlingTeamSide = opposite(battingTeamSide);
            if (sides.includes(battingTeamSide)) {
                Object.values(innings.batters || {}).forEach((batter) => {
                    const candidate = candidatesById.get(String(batter.id));
                    if (!candidate) return;
                    const runs = Number(batter.runs || 0);
                    candidate.runs += runs;
                    candidate.score += runs;
                });
            }
            if (sides.includes(bowlingTeamSide)) {
                Object.values(innings.bowlers || {}).forEach((bowler) => {
                    const candidate = candidatesById.get(String(bowler.id));
                    if (!candidate) return;
                    const wickets = Number(bowler.wickets || 0);
                    candidate.wickets += wickets;
                    candidate.score += wickets * 20;
                });
            }
        });

        const rankedCandidates = [...candidates].sort((a, b) =>
            b.score - a.score || b.runs - a.runs || b.wickets - a.wickets || a.order - b.order
        );
        const topPerformer = rankedCandidates[0] || null;
        const signature = JSON.stringify({
            winner,
            candidates: rankedCandidates.map(({ id, name, score }) => [id, name, score]),
            top: topPerformer?.id || '',
        });
        if (signature === playerOfMatchOptionsSignature && !winnerChanged) return;
        playerOfMatchOptionsSignature = signature;

        const selectedCandidateIsValid = candidatesById.has(previousSelection);
        const keepManualSelection = playerOfMatchManuallySelected && selectedCandidateIsValid && !winnerChanged;
        const selectedId = keepManualSelection ? previousSelection : (topPerformer?.id || '');
        const orderedCandidates = topPerformer
            ? [topPerformer, ...rankedCandidates.filter((candidate) => candidate !== topPerformer)]
            : rankedCandidates;

        select.replaceChildren();
        if (topPerformer) {
            const topOption = document.createElement('option');
            topOption.value = topPerformer.id;
            topOption.textContent = `${labels.topPerformer}: ${topPerformer.name}`;
            select.appendChild(topOption);
        } else {
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = labels.choose;
            select.appendChild(placeholder);
        }
        orderedCandidates.forEach((candidate) => {
            if (topPerformer && candidate.id === topPerformer.id) return;
            const option = document.createElement('option');
            option.value = candidate.id;
            option.textContent = candidate.name;
            select.appendChild(option);
        });
        select.value = selectedId;
        suggestedPlayerOfMatch = keepManualSelection ? '' : selectedId;
        if (!select.value && topPerformer) {
            select.value = topPerformer.id;
            suggestedPlayerOfMatch = topPerformer.id;
        }
    }

    function fillBattingPair(striker, nonStriker, side, strikerId, nonStrikerId) {
        const selectedStriker = String(strikerId ?? '');
        let selectedNonStriker = String(nonStrikerId ?? '');
        if (selectedStriker && selectedStriker === selectedNonStriker) selectedNonStriker = '';

        fillSelect(striker, side, selectedStriker, [selectedNonStriker]);
        fillSelect(nonStriker, side, selectedNonStriker, [selectedStriker]);

        return {
            striker_id: striker.value || '',
            non_striker_id: nonStriker.value || '',
        };
    }

    function syncCreaseDraft() {
        const side = state.batting_side || 'rcb';
        const selected = fillBattingPair(
            document.getElementById('lcStriker'),
            document.getElementById('lcNonStriker'),
            side,
            document.getElementById('lcStriker').value,
            document.getElementById('lcNonStriker').value
        );
        creaseDraft = {
            ...selected,
            bowler_id: document.getElementById('lcBowler').value || '',
        };
    }

    function syncSecondInningsDraft() {
        const side = opposite(state.first_innings_side || state.batting_side || 'rcb');
        const selected = fillBattingPair(
            document.getElementById('lcSecondStriker'),
            document.getElementById('lcSecondNonStriker'),
            side,
            document.getElementById('lcSecondStriker').value,
            document.getElementById('lcSecondNonStriker').value
        );
        secondInningsDraft = {
            ...selected,
            bowler_id: document.getElementById('lcSecondBowler').value || '',
        };
    }

    function sideName(side) {
        return side === 'opponent' ? root.dataset.opponentName : root.dataset.rcbName;
    }

    function opposite(side) {
        return side === 'rcb' ? 'opponent' : 'rcb';
    }

    function appendCell(row, value, className) {
        const cell = document.createElement('td');
        cell.textContent = value ?? '';
        if (className) cell.className = className;
        row.appendChild(cell);
    }

    function renderCurrentBatters(innings) {
        const container = document.getElementById('lcCurrentBatters');
        const current = state.current || {};
        const batting = innings.batters || [];
        container.replaceChildren();
        [current.striker_id, current.non_striker_id].forEach((id, index) => {
            const player = document.createElement('div');
            player.className = 'lc-batter-item';
            const stats = batting.find((batter) => String(batter.id) === String(id));
            const name = document.createElement('strong');
            name.textContent = id ? getPlayerName(id) : labels.choose;
            const role = document.createElement('span');
            role.textContent = index === 0 ? labels.strike : labels.nonStrike;
            const score = document.createElement('b');
            score.textContent = `${stats?.runs ?? 0} ${labels.runs} · ${stats?.balls ?? 0} ${labels.balls}`;
            player.append(name, role, score);
            container.appendChild(player);
        });
    }

    function renderBowlerStats(innings) {
        const body = document.getElementById('lcBowlerStats');
        body.replaceChildren();
        if (!(innings.bowlers || []).length) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 8;
            cell.className = 'lc-empty-row';
            cell.textContent = labels.noBowler;
            row.appendChild(cell);
            body.appendChild(row);
            return;
        }
        innings.bowlers.forEach((bowler) => {
            const row = document.createElement('tr');
            appendCell(row, getPlayerName(bowler.id));
            appendCell(row, `${Math.floor(bowler.legal_balls / 6)}.${bowler.legal_balls % 6}`);
            appendCell(row, bowler.maidens ?? 0);
            appendCell(row, bowler.runs);
            appendCell(row, bowler.wickets);
            appendCell(row, bowler.wides);
            appendCell(row, bowler.no_balls);
            appendCell(row, Number(bowler.economy ?? 0).toFixed(2));
            body.appendChild(row);
        });
    }

    function renderBalls(innings) {
        const overBalls = document.getElementById('lcOverBalls');
        const over = innings.current_over || [];
        overBalls.replaceChildren();
        over.forEach((delivery) => {
            const chip = document.createElement('span');
            chip.className = `lc-ball-chip${delivery.wicket ? ' wicket' : ''}`;
            chip.textContent = delivery.label;
            chip.title = delivery.commentary || '';
            overBalls.appendChild(chip);
        });
        document.getElementById('lcOverNumber').textContent = innings.current_over_number || 1;
        document.getElementById('lcOverTotal').textContent = over.reduce((sum, delivery) => sum + Number(delivery.runs || 0), 0);

        const recent = document.getElementById('lcRecentBalls');
        recent.replaceChildren();
        (innings.recent || []).slice().reverse().forEach((delivery) => {
            const item = document.createElement('div');
            item.className = 'lc-recent-item';
            const chip = document.createElement('span');
            chip.className = `lc-ball-chip${delivery.wicket ? ' wicket' : ''}`;
            chip.textContent = delivery.label;
            const text = document.createElement('span');
            text.textContent = delivery.commentary || `${labels.innings} ${state.innings_number} · ${delivery.over_number}.${delivery.legal_ball ? '' : 'x'}`;
            item.append(chip, text);
            recent.appendChild(item);
        });
        if (!recent.childElementCount) {
            const empty = document.createElement('span');
            empty.className = 'lc-empty-text';
            empty.textContent = labels.noBalls;
            recent.appendChild(empty);
        }
    }

    function updateControls() {
        const innings = state.current_innings || {};
        const ready = Boolean(state.current?.striker_id && state.current?.non_striker_id && state.current?.bowler_id);
        const canScore = state.available && state.status === 'live' && ready;
        document.querySelectorAll('#lcRunPad button').forEach((button) => {
            button.disabled = busy || !canScore;
        });
        document.getElementById('lcWicketToggle').disabled = busy || !canScore;
        document.getElementById('lcRecordWicket').disabled = busy || !canScore;
        document.getElementById('lcUndoBtn').disabled = busy || !(innings.recent || []).length || state.status === 'completed';
        document.querySelectorAll('.lc-mode, #lcCreaseForm button, #lcSecondForm button, #lcFinishForm button, #lcNoteForm button, #lcTossForm button').forEach((button) => {
            button.disabled = busy;
        });
        document.querySelectorAll('#lcCreaseForm select').forEach((select) => {
            select.disabled = busy || state.status !== 'live';
        });
        const striker = document.getElementById('lcStriker').value;
        const nonStriker = document.getElementById('lcNonStriker').value;
        document.getElementById('lcSwapStrike').disabled = busy || state.status !== 'live' || !striker || !nonStriker;
    }

    function render(nextState) {
        state = nextState;
        const hasState = Boolean(state.available);
        const setup = document.getElementById('lcSetup');
        const content = document.getElementById('lcLiveContent');
        setup.hidden = hasState;
        content.hidden = !hasState;
        if (!hasState) return;

        const innings = state.current_innings || {};
        const side = state.batting_side || 'rcb';
        const completed = state.status === 'completed';
        const inningsBreak = state.status === 'innings_break';
        document.getElementById('lcBattingName').textContent = sideName(side);
        document.getElementById('lcStatus').textContent = state.status === 'live' ? labels.live : (completed ? labels.completed : labels.inningsBreak);
        document.getElementById('lcInningsLabel').textContent = `${labels.innings} ${state.innings_number} · ${sideName(side)}`;
        document.getElementById('lcRuns').textContent = innings.runs ?? 0;
        document.getElementById('lcWickets').textContent = innings.wickets ?? 0;
        document.getElementById('lcOvers').textContent = innings.overs ?? '0.0';
        document.getElementById('lcMaxOvers').textContent = state.max_overs;
        document.getElementById('lcExtras').textContent = innings.extras?.total ?? 0;
        document.getElementById('lcInfoOvers').textContent = state.max_overs;
        document.getElementById('lcRunRate').textContent = innings.legal_balls ? ((innings.runs * 6) / innings.legal_balls).toFixed(2) : '0.00';

        const targetLine = document.getElementById('lcTargetLine');
        if (state.target) {
            const runsRequired = Math.max(0, state.target - (innings.runs || 0));
            const ballsRemaining = Math.max(0, (state.max_overs * 6) - (innings.legal_balls || 0));
            targetLine.textContent = `${labels.target}: ${state.target}`;
            document.getElementById('lcRunsRequired').textContent = runsRequired;
            document.getElementById('lcBallsRemaining').textContent = ballsRemaining;
        } else {
            targetLine.textContent = '';
            document.getElementById('lcRunsRequired').textContent = '—';
            document.getElementById('lcBallsRemaining').textContent = '—';
        }

        const strikerSelect = document.getElementById('lcStriker');
        const nonStrikerSelect = document.getElementById('lcNonStriker');
        const bowlerSelect = document.getElementById('lcBowler');
        const creaseSelections = fillBattingPair(
            strikerSelect,
            nonStrikerSelect,
            side,
            creaseDraft?.striker_id ?? state.current?.striker_id,
            creaseDraft?.non_striker_id ?? state.current?.non_striker_id
        );
        fillSelect(bowlerSelect, opposite(side), creaseDraft?.bowler_id ?? state.current?.bowler_id);
        updateBowlerFigures(innings);
        updatePlayerSelectionGuidance(innings);
        if (creaseDraft) {
            creaseDraft = { ...creaseDraft, ...creaseSelections, bowler_id: bowlerSelect.value || '' };
        }
        fillSelect(document.getElementById('lcDismissedPlayer'), side, state.current?.striker_id);
        fillSelect(document.getElementById('lcFielder'), opposite(side), '');
        updateWicketFields();
        updatePlayerOfMatchOptions();
        renderCurrentBatters(innings);
        renderBowlerStats(innings);
        renderBalls(innings);

        const ready = Boolean(state.current?.striker_id && state.current?.non_striker_id && state.current?.bowler_id);
        document.getElementById('lcSetupHint').hidden = ready;
        document.getElementById('lcSecondInnings').hidden = !(inningsBreak && state.innings_number === 1);
        document.getElementById('lcFinishCard').hidden = completed;
        document.getElementById('lcCompleted').hidden = !completed;
        document.getElementById('lcResultText').textContent = state.result_text || @json($match->result_text ?? '');
        document.getElementById('lcUndoFinalBtn').hidden = !(completed && state.completion_reason === 'delivery');

        const nextSide = opposite(state.first_innings_side || side);
        const secondStriker = document.getElementById('lcSecondStriker');
        const secondNonStriker = document.getElementById('lcSecondNonStriker');
        const secondBowler = document.getElementById('lcSecondBowler');
        const secondSelections = fillBattingPair(
            secondStriker,
            secondNonStriker,
            nextSide,
            secondInningsDraft?.striker_id,
            secondInningsDraft?.non_striker_id
        );
        fillSelect(secondBowler, opposite(nextSide), secondInningsDraft?.bowler_id);
        if (secondInningsDraft) {
            secondInningsDraft = { ...secondInningsDraft, ...secondSelections, bowler_id: secondBowler.value || '' };
        }
        document.getElementById('lcTossWinner').value = state.toss?.winner_id
            ? (String(state.toss.winner_id) === String(@json($rcbTeam?->id)) ? 'rcb' : 'opponent')
            : '';
        document.getElementById('lcTossDecision').value = state.toss?.decision || 'bat';
        if (state.status !== 'live') {
            wicketOpen = false;
            document.getElementById('lcWicketPanel').hidden = true;
            document.getElementById('lcWicketToggle').setAttribute('aria-expanded', 'false');
        }
        updateControls();
    }

    function uuid() {
        return window.crypto?.randomUUID
            ? window.crypto.randomUUID()
            : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
                const random = Math.floor(Math.random() * 16);
                return (char === 'x' ? random : (random & 0x3) | 0x8).toString(16);
            });
    }

    document.getElementById('lcStartForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(event.currentTarget);
        const tossWinner = formData.get('toss_winner_side') || null;
        await update(root.dataset.startUrl, 'POST', {
            batting_side: formData.get('batting_side'),
            max_overs: Number(formData.get('max_overs')),
            toss_winner_side: tossWinner,
            toss_decision: tossWinner ? formData.get('toss_decision') : null,
        });
    });
    ['lcStriker', 'lcNonStriker', 'lcBowler'].forEach((id) => {
        document.getElementById(id).addEventListener('change', () => {
            syncCreaseDraft();
            creaseDraftVersion++;
            saveCreaseDraft();
        });
    });

    document.getElementById('lcSetupToss').addEventListener('change', (event) => {
        const tossWinner = event.currentTarget.value;
        if (tossWinner) {
            const battingSide = document.getElementById('lcSetupSide');
            const decision = document.getElementById('lcSetupDecision').value;
            battingSide.value = decision === 'bat' ? tossWinner : opposite(tossWinner);
        }
    });
    document.getElementById('lcSetupDecision').addEventListener('change', () => {
        document.getElementById('lcSetupToss').dispatchEvent(new Event('change'));
    });

    document.getElementById('lcCreaseForm').addEventListener('submit', (event) => {
        event.preventDefault();
    });
    document.getElementById('lcSwapStrike').addEventListener('click', () => {
        const striker = document.getElementById('lcStriker');
        const nonStriker = document.getElementById('lcNonStriker');
        if (!striker.value || !nonStriker.value) return;
        fillBattingPair(striker, nonStriker, state.batting_side || 'rcb', nonStriker.value, striker.value);
        syncCreaseDraft();
        creaseDraftVersion++;
        saveCreaseDraft();
    });

    document.querySelectorAll('.lc-mode').forEach((button) => {
        button.addEventListener('click', () => {
            selectedExtra = button.dataset.extra || '';
            document.querySelectorAll('.lc-mode').forEach((item) => item.classList.toggle('active', item === button));
        });
    });

    function submitDelivery(run, wicket = false) {
        if (busy || state.status !== 'live') return;
        if (!state.current?.striker_id || !state.current?.non_striker_id || !state.current?.bowler_id) {
            showError(labels.requestFailed);
            return;
        }
        if (['bye', 'leg_bye'].includes(selectedExtra) && run === 0) {
            showError(labels.requestFailed);
            return;
        }
        let batterRuns = run;
        let extraRuns = 0;
        let extraType = selectedExtra || null;
        if (selectedExtra === 'wide') {
            batterRuns = 0;
            extraRuns = Math.max(1, run);
        } else if (selectedExtra === 'no_ball') {
            extraRuns = 1;
        } else if (selectedExtra === 'bye' || selectedExtra === 'leg_bye') {
            batterRuns = 0;
            extraRuns = run;
        }
        const payload = {
            batter_runs: batterRuns,
            extra_type: extraType,
            extra_runs: extraRuns,
            is_wicket: wicket,
            commentary: document.getElementById('lcCommentary').value || null,
            idempotency_token: uuid(),
        };
        if (wicket) {
            const dismissal = document.getElementById('lcDismissal').value;
            const fielderRequired = ['caught', 'run_out', 'stumped'].includes(dismissal);
            const fielderId = document.getElementById('lcFielder').value || null;
            if (fielderRequired && !fielderId) {
                updateWicketFields();
                showError(labels.chooseFielder);
                document.getElementById('lcFielder').focus();
                return;
            }
            payload.dismissal_type = dismissal;
            payload.dismissed_player_id = document.getElementById('lcDismissedPlayer').value || state.current.striker_id;
            payload.fielder_id = fielderRequired ? fielderId : null;
        }
        update(root.dataset.deliveryUrl, 'POST', payload).then(() => {
            if (!alertBox.classList.contains('visible')) {
                document.getElementById('lcCommentary').value = '';
                selectedExtra = '';
                document.querySelectorAll('.lc-mode').forEach((item) => item.classList.toggle('active', item.dataset.extra === ''));
                document.getElementById('lcWicketPanel').hidden = true;
                document.getElementById('lcWicketToggle').setAttribute('aria-expanded', 'false');
            }
        });
    }

    document.querySelectorAll('#lcRunPad [data-run]').forEach((button) => {
        button.addEventListener('click', () => submitDelivery(Number(button.dataset.run)));
    });
    document.getElementById('lcWicketToggle').addEventListener('click', () => {
        wicketOpen = !wicketOpen;
        document.getElementById('lcWicketPanel').hidden = !wicketOpen;
        document.getElementById('lcWicketToggle').setAttribute('aria-expanded', String(wicketOpen));
        if (wicketOpen) updateWicketFields();
    });
    document.getElementById('lcDismissal').addEventListener('change', updateWicketFields);
    document.getElementById('lcRecordWicket').addEventListener('click', () => {
        submitDelivery(Number(document.getElementById('lcWicketRuns').value || 0), true);
    });
    document.getElementById('lcCancelWicket').addEventListener('click', () => {
        wicketOpen = false;
        document.getElementById('lcWicketPanel').hidden = true;
        document.getElementById('lcWicketToggle').setAttribute('aria-expanded', 'false');
    });

    document.getElementById('lcUndoBtn').addEventListener('click', async () => {
        if (!window.confirm(labels.undoConfirm)) return;
        await update(root.dataset.undoUrl, 'POST');
    });
    document.getElementById('lcUndoFinalBtn').addEventListener('click', async () => {
        if (!window.confirm(labels.undoConfirm)) return;
        await update(root.dataset.undoUrl, 'POST');
    });

    document.getElementById('lcSecondForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const values = Object.fromEntries(new FormData(event.currentTarget).entries());
        await update(root.dataset.secondUrl, 'POST', values);
    });
    ['lcSecondStriker', 'lcSecondNonStriker', 'lcSecondBowler'].forEach((id) => {
        document.getElementById(id).addEventListener('change', syncSecondInningsDraft);
    });
    document.getElementById('lcNoteForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        await update(root.dataset.noteUrl, 'PUT', { note: document.getElementById('lcNote').value });
    });
    document.getElementById('lcFinishForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!window.confirm(labels.finishConfirm)) return;
        const values = Object.fromEntries(new FormData(event.currentTarget).entries());
        values.player_of_match_id = values.player_of_match_id || null;
        values.result_text = values.result_text || null;
        await update(root.dataset.finishUrl, 'POST', values);
    });
    document.getElementById('lcWinner').addEventListener('change', () => {
        playerOfMatchManuallySelected = false;
        updatePlayerOfMatchOptions();
    });
    document.getElementById('lcPlayerOfMatch').addEventListener('change', (event) => {
        const selected = event.currentTarget.value;
        playerOfMatchManuallySelected = Boolean(selected && selected !== suggestedPlayerOfMatch);
    });
    document.getElementById('lcBowler').addEventListener('change', () => updateBowlerFigures(state.current_innings || {}));
    document.getElementById('lcTossForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const values = Object.fromEntries(new FormData(event.currentTarget).entries());
        const winner = values.toss_winner_side || null;
        await update(root.dataset.tossUrl, 'PUT', {
            toss_winner_side: winner,
            toss_decision: winner ? values.toss_decision : null,
        });
    });

    document.querySelectorAll('.lc-tab').forEach((button) => {
        button.addEventListener('click', () => {
            const selected = button.dataset.lcTab;
            document.querySelectorAll('.lc-tab').forEach((tab) => {
                const active = tab === button;
                tab.classList.toggle('active', active);
                tab.setAttribute('aria-selected', String(active));
            });
            document.getElementById('lcScoreTab').hidden = selected !== 'score';
            document.getElementById('lcInfoTab').hidden = selected !== 'info';
            document.getElementById('lcScoreTab').classList.toggle('active', selected === 'score');
            document.getElementById('lcInfoTab').classList.toggle('active', selected === 'info');
        });
    });

    if (state.available) {
        render(state);
        window.setInterval(async () => {
            try {
                const latest = await send(root.dataset.stateUrl, 'GET');
                if (latest.version !== state.version) render(latest);
            } catch (error) {
                showError(error.message || labels.requestFailed);
            }
        }, 6000);
    }
})();
</script>
@endsection
