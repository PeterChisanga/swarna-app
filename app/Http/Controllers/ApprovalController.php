<?php

namespace App\Http\Controllers;


//Crushing section
use App\Models\CrushingMoistureSample;
use App\Models\CrushingShiftReport;
use App\Models\OreType;
use App\Models\Stream;
use App\Support\CrushingRules;

// Milling section
use App\Models\AssayElement;
use App\Models\MillingDensityReading;
use App\Models\MillingFeedAnalysis;
use App\Models\MillingHourlyReading;
use App\Models\MillingParticleSize;

use App\Support\MillingRules;
use App\Support\MillingTonnage;
use App\Support\ReadingStamp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use App\Support\ShiftHelper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Admin only: approve / reject / edit, plus the Admin-maintained dropdown lists.
 */
class ApprovalController extends Controller
{
    private const REPORTS = [
        'shift' => [
            CrushingShiftReport::class, 'Crushing', 'Shift report', 'Production',
        ],
        'moisture' => [
            CrushingMoistureSample::class, 'Crushing', 'Moisture sample', 'Lab',
        ],
        'milling-hourly' => [
            MillingHourlyReading::class, 'Milling', 'Hourly reading', 'Production',
        ],
        'milling-density' => [
            MillingDensityReading::class, 'Milling', 'Density reading', 'Production',
        ],
        'milling-feed' => [
            MillingFeedAnalysis::class, 'Milling', 'Feed analysis', 'Lab',
        ],
        'milling-psize' => [
            MillingParticleSize::class, 'Milling', 'Particle size', 'Lab',
        ],
    ];

    // public function index(Request $request)
    // {
    //     abort_unless(Auth::user()->isAdmin(), 403);

    //     try {
    //         $type   = in_array($request->query('type'), ['shift', 'moisture'], true) ? $request->query('type') : 'all';
    //         $status = in_array($request->query('status'), ['Pending', 'Approved', 'Rejected'], true) ? $request->query('status') : 'all';
    //         $date   = '';

    //         try {
    //             $date = Carbon::createFromFormat('Y-m-d', (string) $request->query('date'))->toDateString();
    //         } catch (\Throwable $e) {
    //             $date = '';
    //         }

    //         $filter = fn ($q) => $q
    //             ->when($status !== 'all', fn ($x) => $x->where('status', $status))
    //             ->when($date !== '', fn ($x) => $x->whereDate('reading_date', $date));

    //         $rows = collect();

    //         if ($type !== 'moisture') {
    //             $rows = $rows->concat($filter(CrushingShiftReport::with('enteredBy'))->get()->map(fn ($m) => [
    //                 'kind'      => 'shift',
    //                 'id'        => $m->shift_report_id,
    //                 'table'     => 'crushing_shift_reports',
    //                 'team'      => 'Production',
    //                 'canReview' => ! $m->isOpen(),
    //                 'm'         => $m,
    //             ]));
    //         }

    //         if ($type !== 'shift') {
    //             $rows = $rows->concat($filter(CrushingMoistureSample::with('enteredBy'))->get()->map(fn ($m) => [
    //                 'kind'      => 'moisture',
    //                 'id'        => $m->moisture_id,
    //                 'table'     => 'crushing_moisture_samples',
    //                 'team'      => 'Lab',
    //                 'canReview' => true,
    //                 'm'         => $m,
    //             ]));
    //         }

    //         $rows = $rows->sortByDesc(fn ($r) => $r['m']->sort_key)->take(200)->values();

    //         return view('approvals.index', [
    //             'rows'     => $rows,
    //             'type'     => $type,
    //             'status'   => $status,
    //             'dateFilter' => $date,
    //             'oreTypes' => OreType::orderBy('ore_type')->get(),
    //             'streams'  => Stream::orderBy('stream_name')->get(),
    //             'lists'    => [
    //                 'oreTypes' => OreType::active()->orderBy('ore_type')->pluck('ore_type')->all(),
    //                 'streams'  => Stream::active()->orderBy('stream_name')->pluck('stream_name')->all(),
    //             ],
    //         ]);
    //     } catch (\Throwable $e) {
    //         \Log::error('Approvals page failed: ' . $e->getMessage());

    //         abort(500, 'The approvals page could not be loaded.');
    //     }
    // }

    public function index(Request $request) {
        abort_unless(Auth::user()->isAdmin(), 403);

        try {
            $type = $request->query('type', 'all');
            $type = is_string($type) && isset(self::REPORTS[$type])
                ? $type
                : 'all';

            $section = in_array(
                $request->query('section'),
                ['Crushing', 'Milling'],
                true
            ) ? $request->query('section') : 'all';

            $status = in_array(
                $request->query('status'),
                ['Pending', 'Approved', 'Rejected'],
                true
            ) ? $request->query('status') : 'all';

            $date = '';

            try {
                $date = Carbon::createFromFormat(
                    '!Y-m-d',
                    (string) $request->query('date')
                )->toDateString();
            } catch (\Throwable $e) {
                $date = '';
            }

            // Reset a report filter that belongs to another section.
            if (
                $type !== 'all' &&
                $section !== 'all' &&
                self::REPORTS[$type][1] !== $section
            ) {
                $type = 'all';
            }

            $rows = collect();

            foreach (self::REPORTS as $kind => [$modelClass, $sectionName, $label, $team]) {
                if (
                    ($type !== 'all' && $type !== $kind) ||
                    ($section !== 'all' && $section !== $sectionName)
                ) {
                    continue;
                }

                $query = $modelClass::query()
                    ->with('enteredBy')
                    ->when(
                        $status !== 'all',
                        fn ($q) => $q->where('status', $status)
                    )
                    ->when(
                        $date !== '',
                        fn ($q) => $q->whereDate('reading_date', $date)
                    );

                if ($kind === 'shift') {
                    $query->with('moistureSample');
                }

                if ($kind === 'milling-feed') {
                    $query->with('extras.element');
                }

                $records = $query
                    ->orderByDesc('reading_date')
                    ->orderByDesc('reading_time')
                    ->orderByDesc($query->getModel()->getKeyName())
                    ->limit(200)
                    ->get();

                $rows = $rows->concat(
                    $records->map(fn ($m) => [
                        'kind'      => $kind,
                        'id'        => $m->getKey(),
                        'table'     => $m->getTable(),
                        'section'   => $sectionName,
                        'label'     => $label,
                        'team'      => $team,
                        'canReview' => $kind !== 'shift' || ! $m->isOpen(),
                        'm'         => $m,
                        'calc'      => null,
                    ])
                );
            }

            $rows = $rows
                ->sortByDesc(fn ($row) => $row['m']->sort_key)
                ->take(200)
                ->values()
                ->map(function ($row) {
                    if ($row['kind'] === 'milling-hourly') {
                        $m = $row['m'];

                        $previous = MillingTonnage::previousFor(
                            $m->mill,
                            $m->reading_date->toDateString(),
                            (string) $m->reading_time,
                            $m->id
                        );

                        $row['calc'] = MillingTonnage::pair($previous, $m);
                    }

                    return $row;
                });

            return view('approvals.index', [
                'rows'          => $rows,
                'type'          => $type,
                'section'       => $section,
                'status'        => $status,
                'dateFilter'    => $date,

                'reportOptions' => array_map(
                    fn ($report) => [
                        'section' => $report[1],
                        'label'   => $report[2],
                    ],
                    self::REPORTS
                ),

                'sections' => DB::table('sections')
                    ->orderBy('section_name')
                    ->get(['section_id', 'section_name', 'is_active']),

                'oreTypes' => OreType::orderBy('ore_type')->get(),
                'streams'  => Stream::orderBy('stream_name')->get(),

                'lists' => [
                    'oreTypes' => OreType::active()
                        ->orderBy('ore_type')
                        ->pluck('ore_type')
                        ->all(),

                    'streams' => Stream::active()
                        ->orderBy('stream_name')
                        ->pluck('stream_name')
                        ->all(),

                    'millingStreams' => Stream::active()
                        ->forSection('Milling')
                        ->orderBy('stream_name')
                        ->pluck('stream_name')
                        ->all(),

                    'extraElements' => AssayElement::active()
                        ->orderBy('id')
                        ->get(['id', 'label', 'unit'])
                        ->toArray(),
                ],
            ]);
        } catch (\Throwable $e) {
            \Log::error('Approvals page failed: ' . $e->getMessage());

            abort(500, 'The approvals page could not be loaded.');
        }
    }

    public function approve(string $kind, int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        try {
            $model = $this->resolve($kind, $id);

            if ($blocked = $this->reviewBlocked($kind, $model)) {
                return response()->json(['message' => $blocked], 409);
            }

            $model->update([
                'status'      => 'Approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'review_note' => null,
            ]);

            return response()->json(['message' => 'Record marked Approved']);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'That record no longer exists.'], 404);
        } catch (\Throwable $e) {
            \Log::error('Approve failed: ' . $e->getMessage());

            return response()->json(['message' => 'Could not approve the record. Try again.'], 500);
        }
    }

    public function reject(Request $request, string $kind, int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        try {
            $data = $request->validate(
                ['review_note' => ['required', 'string', 'max:255']],
                ['review_note.required' => 'Enter a reason for rejecting this record.']
            );

            $model = $this->resolve($kind, $id);

            if ($blocked = $this->reviewBlocked($kind, $model)) {
                return response()->json(['message' => $blocked], 409);
            }

            $model->update([
                'status'      => 'Rejected',
                'review_note' => $data['review_note'],
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            return response()->json(['message' => 'Record rejected with a reason']);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->validator->errors()->first(), 'errors' => $e->errors()], 422);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'That record no longer exists.'], 404);
        } catch (\Throwable $e) {
            \Log::error('Reject failed: ' . $e->getMessage());

            return response()->json(['message' => 'Could not reject the record. Try again.'], 500);
        }
    }

    /** Admin edit: status stays as it is; last_edited_by / last_edited_at are recorded. */
    public function update(Request $request, string $kind, int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        try {
            $model = $this->resolve($kind, $id);

            if (str_starts_with($kind, 'milling-')) {
                return $this->updateMilling($request, $kind, $model);
            }

            if ($kind === 'moisture') {
                $data = $request->validate(CrushingRules::moistureEdit(), CrushingRules::messages());
                $cols = CrushingRules::map($data, CrushingRules::MOISTURE_MAP);   // date, time, moisture_pct, notes

                $duplicate = CrushingMoistureSample::whereDate('reading_date', $cols['reading_date'])
                    ->where('reading_time', $cols['reading_time'] . ':00')
                    ->where('stream_name', $model->stream_name)
                    ->where('moisture_id', '!=', $id)
                    ->exists();

                if ($duplicate) {
                    return response()->json([ 'message' => 'Another record already uses those reading details.'], 409);
                }
            } else {
                // End-of-shift fields are only editable once the report is Closed.
                $rules = CrushingRules::start();
                if (! $model->isOpen()) {
                    $rules += CrushingRules::end();
                }

                $data = $request->validate($rules, CrushingRules::messages());
                $cols = CrushingRules::map($data, CrushingRules::SHIFT_MAP);
                $cols['shift'] = ShiftHelper::shiftFor($cols['reading_time']);
                $opDate = ShiftHelper::operatingDate($cols['reading_date'], $cols['reading_time']);

                $clash = CrushingShiftReport::onOperatingDate($opDate)
                    ->where('shift', $cols['shift'])
                    ->where('shift_report_id', '!=', $id)
                    ->exists();

                // if ($clash) {
                //     return response()->json(['message' => 'Another report already exists for that date and shift.'], 409);
                // }
            }

            $cols['last_edited_by'] = Auth::id();
            $cols['last_edited_at'] = now();

            $model->update($cols);

            return response()->json(['message' => 'Edit saved; status unchanged']);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->validator->errors()->first(), 'errors' => $e->errors()], 422);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'That record no longer exists.'], 404);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return response()->json(['message' => 'Another record already uses that date and shift.'], 409);
            }

            \Log::error('Admin edit query failed: ' . $e->getMessage());

            return response()->json(['message' => 'Could not save the edit. Try again.'], 500);
        } catch (\Throwable $e) {
            \Log::error('Admin edit failed: ' . $e->getMessage());

            return response()->json(['message' => 'Could not save the edit. Try again.'], 500);
        }
    }

    /** Admin-maintained dropdown lists: ore types (shift report) and streams (moisture sample). */
    public function storeMaster(Request $request, string $type): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        try {
            [$modelClass, $table, $column] = $this->masterTarget($type);
            $sectionId = null;

            if ($type === 'streams') {
                $sectionData = $request->validate([
                    'section_id' => [
                        'required',
                        'integer',
                        \Illuminate\Validation\Rule::exists(
                            'sections',
                            'section_id'
                        )->where('is_active', true),
                    ],
                ], [
                    'section_id.required' => 'Select the section for this stream.',
                    'section_id.exists' => 'Choose an active plant section.',
                ]);

                $sectionId = $sectionData['section_id'];
            }

            $unique = \Illuminate\Validation\Rule::unique($table, $column);

            if ($type === 'streams') {
                $unique->where('section_id', $sectionId);
            }

            $data = $request->validate([
                'name' => ['required', 'string', 'max:100', $unique],
            ], [
                'name.required' => 'Enter a name.',
                'name.unique' => 'That name already exists in this list.',
            ]);

            $row = new $modelClass();
            $row->{$column} = trim($data['name']);

            if ($type === 'streams') {
                $row->section_id = $sectionId;
            }

            $row->save();

            return response()->json([
                'message' => 'Added to the dropdown list',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            \Log::error('Add dropdown value failed: ' . $e->getMessage());

            return response()->json([
                'message' => 'Could not add the value. Try again.',
            ], 500);
        }
    }

    public function toggleMaster(string $type, int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        try {
            [$modelClass] = $this->masterTarget($type);

            $row = $modelClass::findOrFail($id);
            $row->is_active = ! $row->is_active;
            $row->save();

            return response()->json(['message' => 'Dropdown name status updated']);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'That list item no longer exists.'], 404);
        } catch (\Throwable $e) {
            \Log::error('Toggle dropdown value failed: ' . $e->getMessage());

            return response()->json(['message' => 'Could not update the list. Try again.'], 500);
        }
    }

    private function resolve(string $kind, int $id): Model
    {
        if (! isset(self::REPORTS[$kind])) {
            throw new ModelNotFoundException();
        }

        $modelClass = self::REPORTS[$kind][0];

        return $modelClass::findOrFail($id);
    }

    /** Approve / Reject are offered once a shift report is Closed, and only while Pending. */
    private function reviewBlocked(string $kind, $model): ?string
    {
        if ($kind === 'shift' && $model->isOpen()) {
            return 'This shift report is still Open (shift in progress). Approve or reject it once it is Closed.';
        }

        if ($model->status !== 'Pending') {
            return 'This record has already been reviewed.';
        }

        return null;
    }

    private function masterTarget(string $type): array
    {
        return match ($type) {
            'ore-types' => [OreType::class, 'crushing_ore_types', 'ore_type'],
            'streams'   => [Stream::class, 'streams', 'stream_name'],
            default     => abort(404),
        };
    }

    private function updateMilling(
        Request $request,
        string $kind,
        Model $model
    ): JsonResponse {
        $extras = $kind === 'milling-feed'
            ? AssayElement::active()->orderBy('id')->get()
            : collect();

        $rules = match ($kind) {
            'milling-hourly'  => MillingRules::hourly(),
            'milling-density' => MillingRules::density(),
            'milling-feed'    => MillingRules::feedAnalysis($extras),
            'milling-psize'   => MillingRules::particleSize(),
        };

        // Allow an existing record to retain a stream now marked inactive.
        if (
            in_array($kind, ['milling-feed', 'milling-psize'], true) &&
            $request->input('stream_name') === $model->stream_name
        ) {
            $rules['stream_name'] = ['required', 'string', 'max:100'];
        }

        $data = $request->validate($rules, MillingRules::messages());

        $stamp = ReadingStamp::make(
            $data['reading_date'],
            $data['reading_time'],
            $kind === 'milling-hourly'
        );

        $fields = match ($kind) {
            'milling-hourly' => [
                'feed_rate_tph',
                'feed_totalizer_t',
                'belt_speed_ms',
            ],

            'milling-density' => [
                'ball_mill_density',
                'classifier_density',
                'water_flowrate_m3h',
                'water_totalizer_m3',
            ],

            'milling-feed' => array_merge(
                ['stream_name'],
                array_keys(AssayElement::DEFAULTS)
            ),

            'milling-psize' => [
                'stream_name',
                'passing_75um_pct',
                'passing_106um_pct',
                'retained_pct',
            ],
        };

        $cols = array_merge(
            Arr::only($data, array_merge(['mill', 'notes'], $fields)),
            $stamp,
            [
                'last_edited_by' => Auth::id(),
                'last_edited_at' => now(),
            ]
        );

        DB::transaction(function () use ($model, $cols, $kind, $extras, $data) {
            $model->update($cols);

            if ($kind === 'milling-feed') {
                foreach ($extras as $element) {
                    $key = 'extra_' . $element->id;

                    // Preserve values omitted from the edit form.
                    if (! array_key_exists($key, $data)) {
                        continue;
                    }

                    if ($data[$key] === null || $data[$key] === '') {
                        $model->extras()
                            ->where('element_id', $element->id)
                            ->delete();
                    } else {
                        $model->extras()->updateOrCreate(
                            ['element_id' => $element->id],
                            ['value' => $data[$key]]
                        );
                    }
                }
            }
        });

        return response()->json([
            'message' => 'Edit saved; status unchanged',
        ]);
    }
}
