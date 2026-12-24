@extends('layouts.app')

@section('title', 'Milling')
@section('page', 'milling')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">Milling</h1>
      <p class="page-sub">Ball mills BM1 and BM2: densities, feed and ore milled.</p>
    </div>

    <div class="head-actions">
      <div class="filt">
        <label for="mill-filter">Mill</label>
        <select id="mill-filter">
        @foreach(['all' => 'All mills', 'BM1' => 'BM1', 'BM2' => 'BM2'] as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected($mill === $optValue)>{{ $optLabel }}</option>
        @endforeach
        </select>
      </div>
      <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-sm">← Plant overview</a>
    </div>
  </div>

    @include('milling._live', [
        'live' => $live,
        'canSwitch' => $canProduction,
    ])

  <div class="section-kpis">
    @foreach([
      ['Ore milled', $kpis['milled']],
      ['Latest feed rate', $kpis['feed']],
      ['Latest ball mill density', $kpis['ball']],
      ['Latest classifier density', $kpis['classifier']],
    ] as [$label, $k])
      <div class="kpi">
        <div class="label">{{ $label }}</div>
        <div class="value">{{ $k['value'] }}</div>
        <div class="sub">{{ $k['sub'] }}</div>
      </div>
    @endforeach
  </div>

    @include('milling._lab-summary', [
        'feedAnalyses' => $feedAnalyses,
        'latestParticleSize' => $latestParticleSize,
        'mill' => $mill,
    ])

  <div class="section-layout">
    {{-- ============ ENTRY PANEL ============ --}}
    <div class="panel">
      <h3>Enter a reading</h3>

        @php
            $tabs = [];
            if ($canProduction) { $tabs['hourly'] = 'Hourly reading'; $tabs['density'] = 'Density reading'; }
            if ($canLab) { $tabs['feed'] = 'Feed analysis'; $tabs['psize'] = 'Particle size'; }
            $firstTab = array_key_first($tabs);
        @endphp

        @if(!$tabs)
        <p class="panel-subtitle">Your role cannot enter Milling readings. You can view the records on this page.</p>
        @else
        <p class="panel-subtitle">Choose a report. Production and Lab submit independently.</p>

        @if(count($tabs) > 1)
            <div id="report-tabs" class="tab-strip" role="tablist">
            @foreach($tabs as $tabKey => $tabLabel)
                <button type="button" role="tab" class="report-tab {{ $tabKey === $firstTab ? 'active' : '' }}"
                        data-tab="{{ $tabKey }}" aria-selected="{{ $tabKey === $firstTab ? 'true' : 'false' }}">{{ $tabLabel }}</button>
            @endforeach
            </div>
        @endif

        @if($canProduction)
            {{-- ---------- Hourly reading ---------- --}}
            <div id="panel-hourly" class="form-wrap" @if($firstTab !== 'hourly') hidden @endif>
                <div class="report-meta">
                    <span class="team-badge production">● Production entry</span>
                    Hourly · <span class="mono">milling_hourly_readings</span>
                </div>

                <form id="form-hourly" data-form="hourly"
                        data-url="{{ route('milling.hourly.store') }}"
                        data-preview-url="{{ route('milling.hourly.preview') }}" novalidate>
                    <div class="form-card">
                    <div class="form-grid">
                        @include('crushing._field', ['form' => 'hourly', 'name' => 'mill', 'label' => 'Mill', 'kind' => 'select', 'required' => true, 'options' => $millOptions, 'placeholder' => 'Select the mill...'])
                        @include('crushing._field', ['form' => 'hourly', 'name' => 'reading_date', 'label' => 'Reading date', 'kind' => 'date', 'required' => true, 'value' => $defaultDate, 'htmlMax' => $defaultDate, 'hint' => 'Defaults to today. Earlier dates are allowed for a late entry.'])
                        @include('crushing._field', ['form' => 'hourly', 'name' => 'reading_time', 'label' => 'Reading time', 'kind' => 'time', 'required' => true, 'value' => $defaultTime, 'hint' => 'Time the reading was taken. It cannot be in the future.'])
                        @include('crushing._field', ['form' => 'hourly', 'name' => 'feed_rate_tph', 'label' => 'Feed rate', 'kind' => 'number', 'required' => true, 'unit' => 't/h', 'min' => 0])
                        @include('crushing._field', ['form' => 'hourly', 'name' => 'feed_totalizer_t', 'label' => 'Feed totalizer', 'kind' => 'number', 'required' => true, 'unit' => 't', 'min' => 0, 'hint' => 'Cumulative reading before the ball mill'])
                        @include('crushing._field', ['form' => 'hourly', 'name' => 'belt_speed_ms', 'label' => 'Belt speed', 'kind' => 'number', 'unit' => 'm/s', 'min' => 0])
                    </div>

                    <p id="derived-hourly" class="micro"></p>

                    <div class="form-actions">
                        <button type="reset" class="btn btn-ghost">Clear</button>
                        <button type="submit" class="btn btn-primary">Review &amp; submit</button>
                    </div>
                    </div>
                </form>
            </div>

            {{-- ---------- Density reading ---------- --}}
            <div id="panel-density" class="form-wrap" @if($firstTab !== 'density') hidden @endif>
                <div class="report-meta">
                    <span class="team-badge production">● Production entry</span>
                    Every 20 minutes · <span class="mono">milling_density_readings</span>
                </div>

                <form id="form-density" data-form="density" data-url="{{ route('milling.density.store') }}" novalidate>
                    <div class="form-card">
                    <div class="form-grid">
                        @include('crushing._field', ['form' => 'density', 'name' => 'mill', 'label' => 'Mill', 'kind' => 'select', 'required' => true, 'options' => $millOptions, 'placeholder' => 'Select the mill...'])
                        @include('crushing._field', ['form' => 'density', 'name' => 'reading_date', 'label' => 'Reading date', 'kind' => 'date', 'required' => true, 'value' => $defaultDate, 'htmlMax' => $defaultDate, 'hint' => 'Defaults to today. Earlier dates are allowed for a late entry.'])
                        @include('crushing._field', ['form' => 'density', 'name' => 'reading_time', 'label' => 'Reading time', 'kind' => 'time', 'required' => true, 'value' => $defaultTime, 'hint' => 'Time the reading was taken. It cannot be in the future.'])

                        <div class="divider-label">Densities and water flow</div>

                        @include('crushing._field', ['form' => 'density', 'name' => 'ball_mill_density', 'label' => 'Ball mill density', 'kind' => 'number', 'required' => true, 'unit' => 'SG', 'min' => 0])
                        @include('crushing._field', ['form' => 'density', 'name' => 'classifier_density', 'label' => 'Classifier density', 'kind' => 'number', 'required' => true, 'unit' => 'SG', 'min' => 0])
                        @include('crushing._field', ['form' => 'density', 'name' => 'water_flowrate_m3h', 'label' => 'Water flow rate', 'kind' => 'number', 'unit' => 'm³/h', 'min' => 0])
                        @include('crushing._field', ['form' => 'density', 'name' => 'water_totalizer_m3', 'label' => 'Water totalizer', 'kind' => 'number', 'unit' => 'm³', 'min' => 0])
                        @include('crushing._field', ['form' => 'density', 'name' => 'notes', 'label' => 'Notes', 'kind' => 'textarea', 'full' => true, 'placeholder' => 'Context or remarks'])
                    </div>

                    <p id="derived-density" class="micro"></p>

                    <div class="form-actions">
                        <button type="reset" class="btn btn-ghost">Clear</button>
                        <button type="submit" class="btn btn-primary">Review &amp; submit</button>
                    </div>
                    </div>
                </form>
            </div>
        @endif
        @if($canLab)
            {{-- ---------- Feed analysis ---------- --}}
            <div id="panel-feed" class="form-wrap" @if($firstTab !== 'feed') hidden @endif>
                <div class="report-meta">
                <span class="team-badge lab">● Lab entry</span>
                Every 2 hours · <span class="mono">milling_feed_analysis</span>
                </div>

                <form id="form-feed" data-form="feed" data-url="{{ route('milling.feed.store') }}" novalidate>
                <div class="form-card">
                    <div class="form-grid">
                    @include('crushing._field', ['form' => 'feed', 'name' => 'mill', 'label' => 'Mill', 'kind' => 'select', 'required' => true, 'options' => $millOptions, 'placeholder' => 'Select the mill...'])
                    @include('crushing._field', ['form' => 'feed', 'name' => 'stream_name', 'label' => 'Sampled stream', 'kind' => 'select', 'required' => true, 'options' => $streams, 'value' => 'Classifier Overflow', 'placeholder' => 'Select the stream...', 'hint' => 'Normally Classifier Overflow'])
                    @include('crushing._field', ['form' => 'feed', 'name' => 'reading_date', 'label' => 'Sample date', 'kind' => 'date', 'required' => true, 'value' => $defaultDate, 'htmlMax' => $defaultDate, 'hint' => 'Defaults to today. Earlier dates are allowed for a late entry.'])
                    @include('crushing._field', ['form' => 'feed', 'name' => 'reading_time', 'label' => 'Sample time', 'kind' => 'time', 'required' => true, 'value' => $defaultTime, 'hint' => 'Time the sample was taken, not the time it is typed in. It cannot be in the future.'])

                    <div class="divider-label">Element suite (%)</div>

                    @foreach(\App\Models\AssayElement::DEFAULTS as $column => $elementLabel)
                        @include('crushing._field', ['form' => 'feed', 'name' => $column, 'label' => $elementLabel, 'kind' => 'number', 'required' => $column === 'tcu_pct', 'unit' => '%', 'min' => 0, 'max' => 100, 'hint' => $column === 'tcu_pct' ? 'The only mandatory element' : ''])
                    @endforeach

                    @if($extraElements->isNotEmpty())
                        <div class="divider-label">Additional elements</div>

                        @foreach($extraElements as $el)
                        @include('crushing._field', ['form' => 'feed', 'name' => 'extra_' . $el->id, 'label' => $el->label, 'kind' => 'number', 'unit' => $el->unit, 'min' => 0, 'max' => $el->unit === '%' ? 100 : 999999])
                        @endforeach
                    @endif

                    @include('crushing._field', ['form' => 'feed', 'name' => 'notes', 'label' => 'Notes', 'kind' => 'textarea', 'full' => true, 'placeholder' => 'Context or remarks'])
                    </div>

                    <p id="derived-feed" class="micro"></p>
                    <p class="micro">A blank element means it was not analysed. It is saved as not reported, never as 0.</p>

                    <div class="form-actions">
                    <button type="reset" class="btn btn-ghost">Clear</button>
                    <button type="submit" class="btn btn-primary">Review &amp; submit</button>
                    </div>
                </div>
                </form>
            </div>

            {{-- ---------- Particle size ---------- --}}
            <div id="panel-psize" class="form-wrap" @if($firstTab !== 'psize') hidden @endif>
                <div class="report-meta">
                <span class="team-badge lab">● Lab entry</span>
                Once per shift · <span class="mono">milling_particle_size</span>
                </div>

                <form id="form-psize" data-form="psize" data-url="{{ route('milling.psize.store') }}" novalidate>
                <div class="form-card">
                    <div class="form-grid">
                    @include('crushing._field', ['form' => 'psize', 'name' => 'mill', 'label' => 'Mill', 'kind' => 'select', 'required' => true, 'options' => $millOptions, 'placeholder' => 'Select the mill...'])
                    @include('crushing._field', ['form' => 'psize', 'name' => 'stream_name', 'label' => 'Sampled stream', 'kind' => 'select', 'required' => true, 'options' => $streams, 'placeholder' => 'Select the stream...'])
                    @include('crushing._field', ['form' => 'psize', 'name' => 'reading_date', 'label' => 'Sample date', 'kind' => 'date', 'required' => true, 'value' => $defaultDate, 'htmlMax' => $defaultDate, 'hint' => 'Defaults to today. Earlier dates are allowed for a late entry.'])
                    @include('crushing._field', ['form' => 'psize', 'name' => 'reading_time', 'label' => 'Sample time', 'kind' => 'time', 'required' => true, 'value' => $defaultTime, 'hint' => 'Time the sample was taken. It cannot be in the future.'])

                    <div class="divider-label">Particle size (fill in at least one)</div>

                    @include('crushing._field', ['form' => 'psize', 'name' => 'passing_75um_pct', 'label' => '% passing 75 µm', 'kind' => 'number', 'unit' => '%', 'min' => 0, 'max' => 100, 'hint' => 'Operating target is about 90%'])
                    @include('crushing._field', ['form' => 'psize', 'name' => 'passing_106um_pct', 'label' => '% passing 106 µm', 'kind' => 'number', 'unit' => '%', 'min' => 0, 'max' => 100])
                    @include('crushing._field', ['form' => 'psize', 'name' => 'retained_pct', 'label' => '% retained', 'kind' => 'number', 'unit' => '%', 'min' => 0, 'max' => 100])
                    @include('crushing._field', ['form' => 'psize', 'name' => 'notes', 'label' => 'Notes', 'kind' => 'textarea', 'full' => true, 'placeholder' => 'Context or remarks'])
                    </div>

                    <p id="derived-psize" class="micro"></p>

                    <div class="form-actions">
                    <button type="reset" class="btn btn-ghost">Clear</button>
                    <button type="submit" class="btn btn-primary">Review &amp; submit</button>
                    </div>
                </div>
                </form>
            </div>
        @endif
      @endif
    </div>

    {{-- ============ RECENT READINGS ============ --}}
    <div class="panel-stack">
      <div class="panel">
        <h3>Recent readings</h3>
        <p class="panel-subtitle">The last six readings entered, newest first, whatever their date. The mill filter applies. Pending entries appear normally.</p>
        <div class="reading-table-wrap">
          <table class="reading-table">
            <thead>
              <tr>
                <th>Time</th>
                <th>Report</th>
                <th>Reading</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="recent-rows">
              @forelse($recent as $row)
                @php $m = $row['m']; $c = $row['calc']; @endphp
                <tr>
                  <td>{{ $m->time_short }}<br><span class="micro">{{ $m->reading_date->format('d M Y') }}</span></td>
                  <td>{{ $row['label'] }}<br><span class="micro">{{ $row['team'] }}</span></td>
                  <td>
                    {{ $m->summaryText() }}
                    @if($row['kind'] === 'hourly')
                      <br><span class="micro">
                        @if(!$c || !$c['previous'])
                          Tonnage: — (no earlier reading)
                        @elseif($c['flag'])
                          Check totalizer (reset or entry error)
                        @else
                          Tonnage: {{ \App\Support\ShiftHelper::num($c['tonnes'], 't') }} in {{ $c['minutes'] }} min
                        @endif
                      </span>
                    @endif
                  </td>
                  <td><span class="status-chip {{ strtolower($m->status) }}">{{ $m->status }}</span></td>
                  <td>
                    <button type="button" class="btn btn-ghost btn-sm" data-detail="{{ json_encode($m->detailPayload()) }}"
                            aria-label="View full reading details">View</button>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="empty-state">No readings for this operating date, shift and mill.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    window.PLANT_NOW = { epoch: {{ now()->timestamp }}, offset: {{ now()->utcOffset() }}, loaded: Date.now() };
  </script>
  <script src="{{ asset('js/mill-live.js') }}"></script>
  <script src="{{ asset('js/milling.js') }}"></script>
@endpush
