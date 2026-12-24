@extends('layouts.app')

@section('title', 'Approvals')
@section('page', 'approvals')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">Approvals</h1>
      <p class="page-sub"> Review submitted plant readings · latest 200 matching records.</p>
    </div>
  </div>

  <div class="subnav" id="admin-tabs">
    <button type="button" class="active" data-admin="review">Review</button>
    <button type="button" data-admin="lists">Dropdown lists</button>
  </div>

  {{-- ============ REVIEW ============ --}}
  <div id="admin-review">
    <div class="info-note">
      A shift report that is still <b>Open</b> is a shift in progress. Approve and Reject are offered once it is Closed.
    </div>

    <form method="GET"
            action="{{ route('approvals.index') }}"
            class="filter-bar"
            id="filter-form">

        <select name="section" aria-label="Section">
            <option value="all" @selected($section === 'all')>All sections</option>

            @foreach(collect($reportOptions)->pluck('section')->unique() as $sectionName)
            <option value="{{ $sectionName }}" @selected($section === $sectionName)>
                {{ $sectionName }}
            </option>
            @endforeach
        </select>

        <select name="type" aria-label="Report">
            <option value="all" @selected($type === 'all')>All reports</option>

            @foreach($reportOptions as $kind => $option)
            @if($section === 'all' || $option['section'] === $section)
                <option value="{{ $kind }}" @selected($type === $kind)>
                {{ $option['section'] }} · {{ $option['label'] }}
                </option>
            @endif
            @endforeach
        </select>

        <select name="status" aria-label="Status">
            <option value="all" @selected($status === 'all')>All statuses</option>

            @foreach(['Pending', 'Approved', 'Rejected'] as $statusOption)
            <option value="{{ $statusOption }}" @selected($status === $statusOption)>
                {{ $statusOption }}
            </option>
            @endforeach
        </select>

        <input type="date"
                name="date"
                value="{{ $dateFilter }}"
                aria-label="Reading date" />

        @if($section !== 'all' || $type !== 'all' || $status !== 'all' || $dateFilter !== '')
            <a href="{{ route('approvals.index') }}" class="btn btn-ghost btn-sm">
            Clear filters
            </a>
        @endif
    </form>

    <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Date / time</th>
                        <th>Section</th>
                        <th>Report</th>
                        <th>Operational data</th>
                        <th>Entered by</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="admin-rows" data-base="{{ url('approvals') }}">
                    @forelse($rows as $row)
                        @php
                        $m = $row['m'];
                        $isMilling = str_starts_with($row['kind'], 'milling-');

                        if ($isMilling) {
                            $columns = array_merge([
                                'mill', 'stream_name', 'notes',
                                'feed_rate_tph', 'feed_totalizer_t', 'belt_speed_ms',
                                'ball_mill_density', 'classifier_density',
                                'water_flowrate_m3h', 'water_totalizer_m3',
                                'passing_75um_pct', 'passing_106um_pct', 'retained_pct',
                            ], array_keys(\App\Models\AssayElement::DEFAULTS));

                            $values = \Illuminate\Support\Arr::only(
                                $m->getAttributes(),
                                $columns
                            );

                            $values['reading_date'] = $m->reading_date->toDateString();
                            $values['reading_time'] = substr((string) $m->reading_time, 0, 5);

                            if ($row['kind'] === 'milling-feed') {
                                foreach ($lists['extraElements'] as $element) {
                                    $values['extra_' . $element['id']] = $m->extras
                                        ->firstWhere('element_id', $element['id'])?->value ?? '';
                                }
                            }

                            $editData = ['stage' => null, 'values' => $values];
                        } else {
                            $editData = $m->editPayload();
                        }
                        @endphp

                        <tr>
                        <td>
                            {{ $m->reading_date->format('d M Y') }}<br>
                            <span class="micro">
                            {{ substr((string) $m->reading_time, 0, 5) }}
                            </span>
                        </td>

                        <td>{{ $row['section'] }}</td>

                        <td>
                            <strong>{{ $row['label'] }}</strong>

                            <div class="micro">
                            {{ $m->shift }} shift
                            @if($isMilling) · {{ $m->mill }} @endif
                            </div>

                            @if($isMilling && $m->getRawOriginal('operating_date') !== $m->reading_date->toDateString())
                            <div class="micro">
                                Operating date:
                                {{ \Carbon\Carbon::parse($m->getRawOriginal('operating_date'))->format('d M Y') }}
                            </div>
                            @endif

                            @if($row['kind'] === 'shift')
                            <div class="micro">{{ $m->ore_name_id }}</div>
                            @elseif(in_array($row['kind'], ['milling-feed', 'milling-psize'], true))
                            <div class="micro">{{ $m->stream_name }}</div>
                            @endif

                            @if($m->review_note)
                            <div class="micro">Reason: {{ $m->review_note }}</div>
                            @endif

                            @if($m->last_edited_at)
                            <div class="micro">
                                Edited {{ \Carbon\Carbon::parse($m->last_edited_at)->format('d M Y H:i') }}
                            </div>
                            @endif
                        </td>

                        <td class="operations-cell">
                            @include('approvals._operations', ['row' => $row])
                        </td>

                        <td>
                            {{ $m->enteredBy?->name ?? '—' }}<br>
                            <span class="micro">{{ $row['team'] }}</span>
                        </td>

                        <td>
                            <span class="status-chip {{ strtolower($m->status) }}">
                            {{ $m->status }}
                            </span>

                            @if($row['kind'] === 'shift')
                            <br>
                            <span class="status-chip stage {{ strtolower($m->report_stage) }}">
                                {{ $m->report_stage }}
                            </span>
                            @endif
                        </td>

                        <td>
                            <span class="row-actions">
                            @if($m->status === 'Pending' && $row['canReview'])
                                <button type="button"
                                        class="icon-btn approve"
                                        data-action="approve"
                                        data-kind="{{ $row['kind'] }}"
                                        data-id="{{ $row['id'] }}">
                                Approve
                                </button>

                                <button type="button"
                                        class="icon-btn reject"
                                        data-action="reject"
                                        data-kind="{{ $row['kind'] }}"
                                        data-id="{{ $row['id'] }}">
                                Reject
                                </button>
                            @elseif($m->status === 'Pending')
                                <span class="micro">In progress</span>
                            @endif

                            <button type="button"
                                    class="icon-btn edit"
                                    data-action="edit"
                                    data-kind="{{ $row['kind'] }}"
                                    data-id="{{ $row['id'] }}"
                                    data-edit="{{ json_encode($editData) }}">
                                Edit
                            </button>
                            </span>
                        </td>
                        </tr>
                    @empty
                        <tr>
                        <td colspan="7" class="empty-state">No matching records.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

  {{-- ============ DROPDOWN LISTS ============ --}}
  <div id="admin-lists" hidden>
    <div class="settings-grid">
      <div class="panel">
        <h3>Crushing ore types</h3>
        @foreach($oreTypes as $o)
          <div class="setting-row">
            <span>{{ $o->ore_type }}</span>
            <button type="button" data-master-toggle="ore-types" data-id="{{ $o->ore_type_id }}" aria-pressed="{{ $o->is_active ? 'true' : 'false' }}">{{ $o->is_active ? 'Active' : 'Inactive' }}</button>
          </div>
        @endforeach
        <form class="master-add" data-master-add="ore-types">
          <input type="text" name="name" maxlength="100" placeholder="Add an ore type" aria-label="New ore type" />
          <button type="submit" class="btn btn-ghost btn-sm">Add</button>
        </form>
      </div>

      <div class="panel">
        <h3>Sample streams</h3>
        @foreach($streams as $s)
          <div class="setting-row">
            <span>
                {{ $s->stream_name }}
                <small class="micro">
                    · {{ $sections->firstWhere('section_id', $s->section_id)?->section_name }}
                </small>
            </span>
            <button type="button" data-master-toggle="streams" data-id="{{ $s->stream_id }}" aria-pressed="{{ $s->is_active ? 'true' : 'false' }}">{{ $s->is_active ? 'Active' : 'Inactive' }}</button>
          </div>
        @endforeach
        <form class="master-add" data-master-add="streams">
            <select name="section_id" required aria-label="Stream section">
                <option value="">Select section...</option>

                @foreach($sections as $plantSection)
                @if($plantSection->is_active)
                    <option value="{{ $plantSection->section_id }}">
                    {{ $plantSection->section_name }}
                    </option>
                @endif
                @endforeach
            </select>

            <input type="text"
                    name="name"
                    maxlength="100"
                    required
                    placeholder="Add a stream"
                    aria-label="New stream" />

            <button type="submit" class="btn btn-ghost btn-sm">Add</button>
        </form>
      </div>
    </div>
    <p class="micro">Inactive names are no longer offered on the entry pages. Existing records keep their value.</p>
  </div>
@endsection

@push('scripts')
  <script>
    window.LISTS = {{ \Illuminate\Support\Js::from($lists) }};
    window.APPROVAL_REPORTS = {{ \Illuminate\Support\Js::from($reportOptions) }};
    window.APPROVAL_TODAY = @json(now()->toDateString());
  </script>

  <script src="{{ asset('js/approvals.js') }}?v={{ filemtime(public_path('js/approvals.js')) }}"></script>
@endpush
