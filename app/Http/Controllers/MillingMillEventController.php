<?php

namespace App\Http\Controllers;

use App\Models\MillingMillEvent;
use App\Support\MillingRules;
use App\Support\ReadingStamp;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Manual switch off / switch on of a ball mill. */
class MillingMillEventController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->canEnterMillingProduction(), 403, 'Only Production can switch a mill on or off.');

        try {
            $data  = $request->validate(MillingRules::millEvent(), MillingRules::messages());
            $stamp = ReadingStamp::make($data['reading_date'], $data['reading_time']);
            $at    = Carbon::createFromFormat('Y-m-d H:i', $stamp['reading_date'] . ' ' . $stamp['reading_time']);
            $off   = $data['event'] === 'Stopped';

            DB::transaction(function () use ($data, $stamp, $at, $off) {
                $latest = MillingMillEvent::notRejected()->where('mill', $data['mill'])->latestFirst()->lockForUpdate()->first();
                $isOff  = $latest && $latest->event === 'Stopped';

                if ($off && $isOff) {
                    throw new \DomainException($data['mill'] . ' is already switched off.');
                }

                if (! $off && ! $isOff) {
                    throw new \DomainException($data['mill'] . ' is not switched off, so there is nothing to switch on.');
                }

                if ($latest) {
                    $latestAt = $latest->reading_date->copy()->setTimeFromTimeString((string) $latest->reading_time);

                    if ($at->lt($latestAt)) {
                        throw ValidationException::withMessages([
                            'reading_time' => ['The time cannot be earlier than the last ' . ($isOff ? 'switch-off' : 'switch-on') . ' at ' . $latestAt->format('d M H:i') . '.'],
                        ]);
                    }
                }

                MillingMillEvent::create($stamp + [
                    'mill'       => $data['mill'],
                    'event'      => $data['event'],
                    'reason'     => $off ? $data['reason'] : null,
                    'notes'      => $data['notes'] ?? null,
                    'status'     => 'Pending',
                    'entered_by' => Auth::id(),
                ]);
            });

            return response()->json(['message' => $data['mill'] . ($off ? ' switched off' : ' switched on') . ' · Pending review'], 201);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Check the highlighted fields.', 'errors' => $e->errors()], 422);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return response()->json(['message' => 'An event for this mill at this date and time already exists.'], 409);
            }

            \Log::error('Mill event query failed: ' . $e->getMessage());

            return response()->json(['message' => 'The event could not be saved. Try again.'], 500);
        } catch (\Throwable $e) {
            \Log::error('Mill event failed: ' . $e->getMessage());

            return response()->json(['message' => 'The event could not be saved. Try again.'], 500);
        }
    }
}
