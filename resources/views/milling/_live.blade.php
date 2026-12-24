<div id="mill-live" class="mill-live-grid"
     data-server-now="{{ $live['serverNow'] }}"
     data-down-after="{{ $live['downAfterMinutes'] }}"
     data-shift="{{ $live['shift'] }}"
     data-status-url="{{ route('milling.status') }}"
     data-event-url="{{ route('milling.event.store') }}">

  @foreach($live['mills'] as $millName => $s)
    @php
      $isRunning = $s['state'] === 'running';
      $isStopped = $s['state'] === 'stopped';
    @endphp

    <div class="live-banner {{ $isRunning ? 'crusher-running' : '' }} {{ $isStopped ? 'crusher-stopped' : '' }}"
         data-mill="{{ $millName }}"
         data-live-state="{{ $s['state'] }}"
         data-live-last="{{ $s['since'] }}"
         data-down-at="{{ $s['downAt'] }}">

      <div class="live-main">
        <div class="crusher-icon {{ $isRunning ? 'is-running' : '' }} {{ $isStopped ? 'is-closed' : '' }}">
          <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true">
            <path fill="currentColor" d="M19.14 12.94a7.49 7.49 0 0 0 .05-.94 7.49 7.49 0 0 0-.05-.94l2.03-1.58a.5.5 0 0 0 .12-.64l-1.92-3.32a.5.5 0 0 0-.61-.22l-2.39.96a7.28 7.28 0 0 0-1.62-.94L14.4 2.77A.5.5 0 0 0 13.91 2h-3.82a.5.5 0 0 0-.49.41l-.36 2.55c-.57.24-1.11.55-1.62.94l-2.39-.96a.5.5 0 0 0-.61.22L2.7 8.48a.5.5 0 0 0 .12.64l2.03 1.58a7.49 7.49 0 0 0-.05.94c0 .32.02.63.05.94L2.82 14.16a.5.5 0 0 0-.12.64l1.92 3.32a.5.5 0 0 0 .61.22l2.39-.96c.5.39 1.05.7 1.62.94l.36 2.55a.5.5 0 0 0 .49.41h3.82a.5.5 0 0 0 .49-.41l.36-2.55c.57-.24 1.11-.55 1.62-.94l2.39.96a.5.5 0 0 0 .61-.22l1.92-3.32a.5.5 0 0 0-.12-.64l-2.03-1.58ZM12 15.5A3.5 3.5 0 1 1 12 8a3.5 3.5 0 0 1 0 7.5Z"/>
          </svg>
        </div>

        <div>
          <div class="sc-name">{{ $millName }}</div>
          <div class="crusher-state">
            <span class="state-dot {{ $isRunning ? 'running' : ($isStopped ? 'stopped' : 'idle') }}"></span>
            <span data-status-text>{{ $s['status'] }}</span>
          </div>

            <div class="live-chips" data-chips>
                @if($s['reason'])<span class="live-chip bad">{{ $s['reason'] }}</span>@endif
                @if($s['offBy'])<span class="live-chip">{{ $s['offBy'] }}</span>@endif
                @if($s['hint'])<span class="live-chip wait">{{ $s['hint'] }}</span>@endif
                @if($s['feed'])<span class="live-chip" data-chip-feed>Feed {{ $s['feed'] }}</span>@endif
                @if($s['state'] !== 'none')
                    <span class="live-chip {{ $s['milled'] ? 'ok' : '' }}">{{ $live['shift'] }} shift milled {{ $s['milled'] ?? '—' }}</span>
                @endif
                @if($s['last'])<span class="live-chip">Last: {{ $s['last'] }}</span>@endif
            </div>
        </div>
      </div>

      @if($s['since'])
        <div class="crusher-live">
          <span class="live-label" data-since-label>{{ $s['sinceLabel'] }}</span>
          <span class="live-timer" data-since="{{ $s['since'] }}">--:--:--</span>
        </div>
      @endif

        @if($canSwitch)
        <div class="mill-actions">
            @if($s['manualOff'])
            <button type="button" class="btn btn-primary btn-sm" data-mill-action="on" data-mill-name="{{ $millName }}">Switch on</button>
            @else
            <button type="button" class="btn btn-ghost btn-sm" data-mill-action="off" data-mill-name="{{ $millName }}">Switch off</button>
            @endif
        </div>
        @endif
    </div>
  @endforeach

  <div id="live-refresh" class="live-refresh" hidden>
    <span>New readings were entered. Reload to update the cards and the table.</span>
    <button type="button" id="live-reload" class="btn btn-ghost btn-sm">Reload</button>
  </div>
</div>
