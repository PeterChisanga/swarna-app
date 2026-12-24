<?php

namespace App\Http\Controllers;

use App\Models\AssayElement;
use App\Models\MillingFeedAnalysis;
use App\Support\MillingRules;
use App\Support\ReadingStamp;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** PRD 6.3 / 6.4 - Lab feed analysis: the default element columns plus Admin-added element values. */
class MillingFeedAnalysisController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->canEnterMillingLab(), 403, 'Only Lab can enter feed analyses.');

        try {
            $elements = AssayElement::active()->get();

            $data  = $request->validate(MillingRules::feedAnalysis($elements), MillingRules::messages());
            $stamp = ReadingStamp::make($data['reading_date'], $data['reading_time']);

            DB::transaction(function () use ($data, $stamp, $elements) {
                $exists = MillingFeedAnalysis::where([
                    'reading_date' => $stamp['reading_date'],
                    'reading_time' => $stamp['reading_time'] . ':00',
                    'mill'         => $data['mill'],
                    'stream_name'  => $data['stream_name'],
                ])->exists();

                if ($exists) {
                    throw new \DomainException('A feed analysis for this mill and stream at this date and time already exists. Choose another time or ask Admin to edit it.');
                }

                // A blank element is NULL, never 0.
                $columns = [];
                foreach (array_keys(AssayElement::DEFAULTS) as $column) {
                    $columns[$column] = $data[$column] ?? null;
                }

                $analysis = MillingFeedAnalysis::create($stamp + $columns + [
                    'mill'        => $data['mill'],
                    'stream_name' => $data['stream_name'],
                    'notes'       => $data['notes'] ?? null,
                    'status'      => 'Pending',
                    'entered_by'  => Auth::id(),
                ]);

                // A blank added element writes no row.
                foreach ($elements as $el) {
                    $value = $data['extra_' . $el->id] ?? null;

                    if ($value !== null) {
                        $analysis->extras()->create(['element_id' => $el->id, 'value' => $value]);
                    }
                }
            });

            return response()->json([
                'message'        => 'Feed analysis saved · Pending review',
                'operating_date' => $stamp['operating_date'],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Check the highlighted fields.', 'errors' => $e->errors()], 422);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return response()->json(['message' => 'A feed analysis for this mill and stream at this date and time already exists.'], 409);
            }

            \Log::error('Feed analysis query failed: ' . $e->getMessage());

            return response()->json(['message' => 'The analysis could not be saved. Try again.'], 500);
        } catch (\Throwable $e) {
            \Log::error('Feed analysis failed: ' . $e->getMessage());

            return response()->json(['message' => 'The analysis could not be saved. Try again.'], 500);
        }
    }
}
