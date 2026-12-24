<?php

namespace App\Http\Controllers;

use App\Support\MillStatus;
use App\Models\MillingDensityReading;
use App\Models\MillingHourlyReading;
use App\Support\MillingTonnage;
use App\Models\MillingFeedAnalysis;
use App\Models\MillingParticleSize;
use App\Models\Stream;
use App\Models\AssayElement;
use App\Support\ShiftHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MillingController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = Auth::user();

            // This is not a bug but a reuse of the filters in the crushing controller, which are the same for milling.
            [$date, $shift] = CrushingController::filters($request);

            $mill  = in_array($request->query('mill'), ['BM1', 'BM2'], true) ? $request->query('mill') : 'all';
            $mills = $mill === 'all' ? ['BM1', 'BM2'] : [$mill];

            $hourly  = MillingHourlyReading::with('enteredBy')->notRejected()->inView($date, $shift, $mill)->latestFirst()->get();
            $density = MillingDensityReading::with('enteredBy')->notRejected()->inView($date, $shift, $mill)->latestFirst()->get();

            // Recent readings: the last six entered, whatever their date. The date and shift filters do not apply, the mill filter does.
            $byMill = fn ($q) => $q
                ->when($mill !== 'all', fn ($w) => $w->where('mill', $mill))
                ->notRejected()->latestFirst()->limit(6);

            $recent = $byMill(MillingHourlyReading::with('enteredBy'))->get()
                ->map(function ($m) {
                    // Hourly tonnage is calculated here from the previous reading of the same mill, never stored.
                    $previous = MillingTonnage::previousFor($m->mill, $m->reading_date->toDateString(), (string) $m->reading_time, $m->id);

                    return ['kind' => 'hourly', 'label' => 'Hourly reading', 'team' => 'Production', 'm' => $m, 'calc' => MillingTonnage::pair($previous, $m)];
                })
                ->concat($byMill(MillingDensityReading::with('enteredBy'))->get()
                    ->map(fn ($m) => ['kind' => 'density', 'label' => 'Density reading', 'team' => 'Production', 'm' => $m, 'calc' => null]))
                ->concat($byMill(MillingFeedAnalysis::with(['enteredBy', 'extras.element']))->get()
                    ->map(fn ($m) => ['kind' => 'feed', 'label' => 'Feed analysis', 'team' => 'Lab', 'm' => $m, 'calc' => null]))
                ->concat($byMill(MillingParticleSize::with('enteredBy'))->get()
                    ->map(fn ($m) => ['kind' => 'psize', 'label' => 'Particle size', 'team' => 'Lab', 'm' => $m, 'calc' => null]))
                ->sortByDesc(fn ($r) => $r['m']->sort_key)
                ->take(6)->values();

            $totals = MillingTonnage::total($mills, $date, $date, $shift);

            // Latest value per mill (the collections are newest first).
            $latest = [];
            foreach ($mills as $m) {
                $h = $hourly->firstWhere('mill', $m);
                $d = $density->firstWhere('mill', $m);

                $latest[$m] = [
                    'feed_rate'  => $h ? ShiftHelper::num($h->feed_rate_tph, 't/h') : null,
                    'ball'       => $d ? ShiftHelper::num($d->ball_mill_density) : null,
                    'classifier' => $d ? ShiftHelper::num($d->classifier_density) : null,
                ];
            }

            $show = function (string $key) use ($latest, $mills) {
                $parts = [];
                foreach ($mills as $m) {
                    $v = $latest[$m][$key];
                    $parts[] = count($mills) > 1 ? $m . ' ' . ($v ?? '—') : ($v ?? 'No reading');
                }

                return implode(' · ', $parts);
            };

            $kpis = [
                'milled' => [
                    'value' => $totals['all'] !== null ? ShiftHelper::num($totals['all'], 't') : 'No reading',
                    'sub'   => count($mills) > 1
                        ? implode(' · ', array_map(fn ($m) => $m . ' ' . ($totals[$m] !== null ? ShiftHelper::num($totals[$m], 't') : '—'), $mills))
                        : $mill . ' · ' . Carbon::parse($date)->format('d M Y'),
                ],
                'feed'       => ['value' => $show('feed_rate'), 'sub' => 'Latest hourly reading'],
                'ball'       => ['value' => $show('ball'), 'sub' => 'Latest density reading'],
                'classifier' => ['value' => $show('classifier'), 'sub' => 'Latest density reading'],
            ];

            $feedAnalyses = $byMill(MillingFeedAnalysis::query())
                ->orderByDesc('id')
                ->limit(3)
                ->get();

            $latestParticleSize = $byMill(MillingParticleSize::query())
                ->orderByDesc('id')
                ->first();

            return view('milling.index', [
                'live' => MillStatus::current(),
                'date'          => $date,
                'shift'         => $shift,
                'mill'          => $mill,
                'kpis'          => $kpis,
                'recent'        => $recent,
                'feedAnalyses'       => $feedAnalyses,
                'latestParticleSize' => $latestParticleSize,
                'canProduction' => $user->canEnterMillingProduction(),
                'canLab'        => $user->canEnterMillingLab(),
                'millOptions'   => ['BM1' => 'BM1', 'BM2' => 'BM2'],
                'streams'       => Stream::active()->forSection('Milling')->orderBy('stream_name')->pluck('stream_name', 'stream_name')->all(),
                'extraElements' => AssayElement::active()->orderBy('id')->get(),
                'defaultDate'   => now()->toDateString(),
                'defaultTime'   => now()->format('H:i'),
            ]);
        } catch (\Throwable $e) {
            \Log::error('Milling page failed: ' . $e->getMessage());

            abort(500, 'The Milling page could not be loaded.');
        }
    }

    /** Shown in the hourly preview: the previous totalizer of the same mill and the tonnage this value implies. */
    public function hourlyPreview(Request $request): JsonResponse {
        abort_unless(Auth::user()->canEnterMillingProduction(), 403);

        $v = Validator::make($request->query(), [
            'mill'             => ['required', Rule::in(['BM1', 'BM2'])],
            'reading_date'     => ['required', 'date_format:Y-m-d'],
            'reading_time'     => ['required', 'date_format:H:i'],
            'feed_totalizer_t' => ['required', 'numeric', 'min:0'],
        ]);

        if ($v->fails()) {
            return response()->json(['message' => 'Invalid preview request.'], 422);
        }

        $q = $v->validated();

        $previous = MillingTonnage::previousFor($q['mill'], $q['reading_date'], $q['reading_time']);
        $current  = new MillingHourlyReading([
            'reading_date'     => $q['reading_date'],
            'reading_time'     => $q['reading_time'],
            'feed_totalizer_t' => $q['feed_totalizer_t'],
        ]);

        $pair = MillingTonnage::pair($previous, $current);

        return response()->json([
            'previous' => $previous ? [
                'date'      => $previous->reading_date->toDateString(),
                'time'      => $previous->time_short,
                'totalizer' => ShiftHelper::num($previous->feed_totalizer_t),
            ] : null,
            'tonnes'  => $pair['tonnes'],
            'minutes' => $pair['minutes'],
            'flag'    => $pair['flag'],
        ]);
    }


    /** Polled every 30 s by the live banner. */
    public function status(): JsonResponse
    {
        return response()->json(MillStatus::current());
    }
}
