<?php

namespace App\Http\Controllers;

use App\Models\MillingDensityReading;
use App\Models\MillingHourlyReading;
use App\Support\MillingRules;
use App\Support\ReadingStamp;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * PRD 6.2 + 8.1 - the hourly screen. It always writes the hourly row, and writes a density row too
 * when the density block is filled. Both rows share an entry_group_id; both save or neither does.
 */
class MillingHourlyController extends Controller
{
    private const DENSITY_FIELDS = ['ball_mill_density', 'classifier_density', 'water_flowrate_m3h', 'water_totalizer_m3'];

    public function store(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->canEnterMillingProduction(), 403, 'Only Production can enter hourly readings.');

        try {
            $data  = $request->validate(MillingRules::hourly(), MillingRules::messages());
            $stamp = ReadingStamp::make($data['reading_date'], $data['reading_time']);

            $hasDensity = collect(self::DENSITY_FIELDS)->contains(fn ($f) => ($data[$f] ?? null) !== null);

            DB::transaction(function () use ($data, $stamp, $hasDensity) {
                $key = [
                    'reading_date' => $stamp['reading_date'],
                    'reading_time' => $stamp['reading_time'] . ':00',
                    'mill'         => $data['mill'],
                ];

                if (MillingHourlyReading::where($key)->exists()) {
                    throw new \DomainException('An hourly reading for this mill at this date and time already exists. Choose another time or ask Admin to edit it.');
                }

                if ($hasDensity && MillingDensityReading::where($key)->exists()) {
                    throw new \DomainException('A density reading for this mill at this date and time already exists. Clear the density block to save the hourly reading only.');
                }

                $common = $stamp + ['mill' => $data['mill'], 'status' => 'Pending', 'entered_by' => Auth::id()];

                $hourly = MillingHourlyReading::create($common + [
                    'feed_rate_tph'    => $data['feed_rate_tph'],
                    'feed_totalizer_t' => $data['feed_totalizer_t'],
                    'belt_speed_ms'    => $data['belt_speed_ms'] ?? null,
                    'notes'            => $data['notes'] ?? null,
                ]);

                if ($hasDensity) {
                    MillingDensityReading::create($common + [
                        'entry_group_id'     => $hourly->id,
                        'ball_mill_density'  => $data['ball_mill_density'],
                        'classifier_density' => $data['classifier_density'],
                        'water_flowrate_m3h' => $data['water_flowrate_m3h'] ?? null,
                        'water_totalizer_m3' => $data['water_totalizer_m3'] ?? null,
                    ]);

                    $hourly->entry_group_id = $hourly->id;
                    $hourly->save();
                }
            });

            return response()->json([
                'message'        => $hasDensity
                    ? 'Hourly and density readings saved · Pending review'
                    : 'Hourly reading saved · Pending review',
                'operating_date' => $stamp['operating_date'],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Check the highlighted fields.', 'errors' => $e->errors()], 422);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return response()->json(['message' => 'A reading for this mill at this date and time already exists.'], 409);
            }

            \Log::error('Hourly reading query failed: ' . $e->getMessage());

            return response()->json(['message' => 'The reading could not be saved. Try again.'], 500);
        } catch (\Throwable $e) {
            \Log::error('Hourly reading failed: ' . $e->getMessage());

            return response()->json(['message' => 'The reading could not be saved. Try again.'], 500);
        }
    }
}
