<?php

namespace App\Http\Controllers;

use App\Models\MillingDensityReading;
use App\Support\MillingRules;
use App\Support\ReadingStamp;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** PRD 6.1 - standalone density reading (every 20 minutes). */
class MillingDensityController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->canEnterMillingProduction(), 403, 'Only Production can enter density readings.');

        try {
            $data  = $request->validate(MillingRules::density(), MillingRules::messages());
            $stamp = ReadingStamp::make($data['reading_date'], $data['reading_time']);

            $exists = MillingDensityReading::where([
                'reading_date' => $stamp['reading_date'],
                'reading_time' => $stamp['reading_time'] . ':00',
                'mill'         => $data['mill'],
            ])->exists();

            if ($exists) {
                return response()->json(['message' => 'A density reading for this mill at this date and time already exists. Choose another time or ask Admin to edit it.'], 409);
            }

            MillingDensityReading::create($stamp + [
                'mill'               => $data['mill'],
                'ball_mill_density'  => $data['ball_mill_density'],
                'classifier_density' => $data['classifier_density'],
                'water_flowrate_m3h' => $data['water_flowrate_m3h'] ?? null,
                'water_totalizer_m3' => $data['water_totalizer_m3'] ?? null,
                'notes'              => $data['notes'] ?? null,
                'status'             => 'Pending',
                'entered_by'         => Auth::id(),
            ]);

            return response()->json([
                'message'        => 'Density reading saved · Pending review',
                'operating_date' => $stamp['operating_date'],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Check the highlighted fields.', 'errors' => $e->errors()], 422);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return response()->json(['message' => 'A density reading for this mill at this date and time already exists.'], 409);
            }

            \Log::error('Density reading query failed: ' . $e->getMessage());

            return response()->json(['message' => 'The reading could not be saved. Try again.'], 500);
        } catch (\Throwable $e) {
            \Log::error('Density reading failed: ' . $e->getMessage());

            return response()->json(['message' => 'The reading could not be saved. Try again.'], 500);
        }
    }
}
