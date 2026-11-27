<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncWearableRequest;
use App\Services\HealthScoringService;
use Illuminate\Http\JsonResponse;

class WearableSyncController extends Controller
{
    public function __invoke(SyncWearableRequest $request, HealthScoringService $scoring): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $date = $data['date'];
        unset($data['date']);

        $record = $user->wearableRecords()->whereDate('record_date', $date)->first()
            ?? $user->wearableRecords()->make(['record_date' => $date]);

        // Nilai yang tidak dikirim tidak menimpa data lama.
        $record->fill(array_filter($data, fn ($v) => $v !== null));
        $record->source = 'android';
        $created = ! $record->exists;
        $record->save();

        $scoring->recalculate($user, [$date]);

        return response()->json(['message' => 'Data tersimpan.', 'date' => $date], $created ? 201 : 200);
    }
}
