@php
  $m = $row['m'];

  $num = fn ($value, $unit = '', $places = 4) => $value === null
      ? '—'
      : rtrim(rtrim(number_format((float) $value, $places, '.', ','), '0'), '.')
          . ($unit !== '' ? ' ' . $unit : '');
@endphp

@switch($row['kind'])
  @case('shift')
    @if($m->isOpen())
      <div class="operation-primary">Shift in progress</div>
      <div class="micro">{{ $m->ore_type }}</div>

      @if($m->crushing_start_time)
        <div class="micro">
          Started {{ substr((string) $m->crushing_start_time, 0, 5) }}
        </div>
      @endif
    @else
      <div class="operation-primary">
        {{ $m->trucks_crushed ?? '—' }}
        <span class="micro">trucks crushed</span>
      </div>

      <div class="operation-details">
        <span>Run: <b>{{ $num($m->running_hours, 'h') }}</b></span>
        <span>Down: <b>{{ $num($m->downtime_hours, 'h') }}</b></span>
        <span>Moisture: <b>{{ $num($m->moistureSample?->moisture_pct, '%') }}</b></span>
      </div>
    @endif
    @break

  @case('moisture')
    <div class="operation-primary">
      {{ $num($m->moisture_pct, '%') }}
      <span class="micro">moisture</span>
    </div>
    <div class="micro">{{ $m->stream_name }}</div>
    @break

  @case('milling-hourly')
    <div class="operation-primary">
      {{ $num($m->feed_rate_tph, 't/h') }}
      <span class="micro">feed</span>
    </div>

    <div class="operation-details">
      <span>Milled: <b>{{ $num($row['calc']['tonnes'] ?? null, 't') }}</b></span>
      <span>Totalizer: <b>{{ $num($m->feed_totalizer_t, 't', 6) }}</b></span>
    </div>

    @if(($row['calc']['minutes'] ?? null) !== null)
      <div class="micro">{{ $row['calc']['minutes'] }} min between readings</div>
    @endif

    @if(($row['calc']['flag'] ?? null) === 'check')
      <span class="status-chip pending">Check totalizer decrease</span>
    @endif
    @break

  @case('milling-density')
    <div class="operation-primary">
      {{ $num($m->ball_mill_density) }}
      <span class="micro">ball mill density</span>
    </div>

    <div class="operation-details">
      <span>Classifier: <b>{{ $num($m->classifier_density) }}</b></span>
      <span>Water: <b>{{ $num($m->water_flowrate_m3h, 'm³/h') }}</b></span>
      <span>Water totalizer: <b>{{ $num($m->water_totalizer_m3, 'm³', 6) }}</b></span>
    </div>
    @break

  @case('milling-feed')
    <div class="operation-details assay-values">
      @foreach([
          'tcu_pct'  => 'TCu',
          'ascu_pct' => 'ASCu',
          'scu_pct'  => 'SCu',
          'ca_pct'   => 'Ca',
          'zn_pct'   => 'Zn',
          's_pct'    => 'S',
      ] as $column => $label)
        <span>{{ $label }}: <b>{{ $num($m->{$column}, '%') }}</b></span>
      @endforeach
    </div>
    @break

  @case('milling-psize')
    <div class="operation-details">
      <span>Passing 75 µm: <b>{{ $num($m->passing_75um_pct, '%') }}</b></span>
      <span>Passing 106 µm: <b>{{ $num($m->passing_106um_pct, '%') }}</b></span>
      <span>Retained: <b>{{ $num($m->retained_pct, '%') }}</b></span>
    </div>
    @break
@endswitch
