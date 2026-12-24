@php
  $elements = [
      'tcu_pct'  => 'TCu',
      'ascu_pct' => 'ASCu',
      'scu_pct'  => 'SCu',
      'ca_pct'   => 'Ca',
      'zn_pct'   => 'Zn',
      's_pct'    => 'S',
  ];

  $num = fn ($value) => $value === null
      ? '—'
      : rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');
@endphp

<div class="lab-mini">
  <div class="lab-mini-head">
    <strong>Feed analysis (%)</strong>
    <span>Latest 3 · {{ $mill === 'all' ? 'All mills' : $mill }}</span>
  </div>

  <div class="lab-mini-scroll">
    <table class="lab-mini-table">
      <thead>
        <tr>
          <th scope="col">Reading</th>

          @foreach($elements as $symbol)
            <th scope="col">{{ $symbol }}</th>
          @endforeach
        </tr>
      </thead>

      <tbody>
        @forelse($feedAnalyses as $analysis)
          <tr>
            <td title="Stream: {{ $analysis->stream_name }}">
              <b>{{ $analysis->mill }}</b>
              <span class="lab-mini-date">
                · {{ $analysis->reading_date->format('d/m/y') }}
                {{ substr((string) $analysis->reading_time, 0, 5) }}
              </span>
            </td>

            @foreach($elements as $column => $symbol)
              <td>{{ $num($analysis->{$column}) }}</td>
            @endforeach
          </tr>
        @empty
          <tr>
            <td colspan="7">No feed analysis readings yet.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="lab-mini-particle">
    <strong>Particle size (%)</strong>

    @if($latestParticleSize)
      <span class="lab-mini-date"
            title="Stream: {{ $latestParticleSize->stream_name }}">
        {{ $latestParticleSize->mill }}
        · {{ $latestParticleSize->reading_date->format('d/m/y') }}
        {{ substr((string) $latestParticleSize->reading_time, 0, 5) }}
      </span>

      <span>Passing 75 µm <b>{{ $num($latestParticleSize->passing_75um_pct) }}</b></span>
      <span>Passing 106 µm <b>{{ $num($latestParticleSize->passing_106um_pct) }}</b></span>
      <span>Retained <b>{{ $num($latestParticleSize->retained_pct) }}</b></span>
    @else
      <span>No reading yet.</span>
    @endif
  </div>
</div>
