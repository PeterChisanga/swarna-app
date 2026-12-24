<?php

namespace App\Http\Controllers;

use App\Models\MillingParticleSize;
use App\Support\MillingRules;
use App\Support\ReadingStamp;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** PRD 6.5 - Lab particle size, once per shift. */
class MillingParticleSizeController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->canEnterMillingLab(), 403, 'Only Lab can enter particle size samples.');

        try {
            $data  = $request->validate(MillingRules::particleSize(), MillingRules::messages());
            $stamp = ReadingStamp::make($data['reading_date'], $data['reading_time']);

            $exists = MillingParticleSize::where([
                'reading_date' => $stamp['reading_date'],
                'reading_time' => $stamp['reading_time'] . ':00',
                'mill'         => $data['mill'],
                'stream_name'  => $data['stream_name'],
            ])->exists();

            if ($exists) {
                return response()->json(['message' => 'A particle size sample for this mill and stream at this date and time already exists. Choose another time or ask Admin to edit it.'], 409);
            }

            MillingParticleSize::create($stamp + [
                'mill'              => $data['mill'],
                'stream_name'       => $data['stream_name'],
                'passing_75um_pct'  => $data['passing_75um_pct'] ?? null,
                'passing_106um_pct' => $data['passing_106um_pct'] ?? null,
                'retained_pct'      => $data['retained_pct'] ?? null,
                'notes'             => $data['notes'] ?? null,
                'status'            => 'Pending',
                'entered_by'        => Auth::id(),
            ]);

            return response()->json([
                'message'        => 'Particle size saved · Pending review',
                'operating_date' => $stamp['operating_date'],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Check the highlighted fields.', 'errors' => $e->errors()], 422);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return response()->json(['message' => 'A particle size sample for this mill and stream at this date and time already exists.'], 409);
            }

            \Log::error('Particle size query failed: ' . $e->getMessage());

            return response()->json(['message' => 'The sample could not be saved. Try again.'], 500);
        } catch (\Throwable $e) {
            \Log::error('Particle size failed: ' . $e->getMessage());

            return response()->json(['message' => 'The sample could not be saved. Try again.'], 500);
        }
    }
}
