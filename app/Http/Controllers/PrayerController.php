<?php

namespace App\Http\Controllers;

use App\Models\Prayer;
use Illuminate\Http\JsonResponse;

class PrayerController extends Controller
{
    /**
     * All prayer rows, flat.
     */
    public function index(): JsonResponse
    {
        return $this->respond(Prayer::all());
    }

    /**
     * The flat row(s) whose sDate equals $date exactly.
     */
    public function show(string $date): JsonResponse
    {
        return $this->respond(Prayer::where('sDate', $date)->get());
    }

    /**
     * One row for $date, reshaped with the prayer times grouped under "prayers".
     */
    public function getPrayer(string $date): JsonResponse
    {
        $prayer = Prayer::where('sDate', $date)->first();

        if ($prayer === null) {
            return $this->notFound();
        }

        return response()->json([
            'id' => $prayer->id,
            'sDate' => $prayer->sDate,
            'mDate' => $prayer->mDate,
            'prayers' => [
                'fajer' => $prayer->fajer,
                'sunrise' => $prayer->sunrise,
                'duhr' => $prayer->duhr,
                'asr' => $prayer->asr,
                'maghrib' => $prayer->maghrib,
                'isha' => $prayer->isha,
            ],
        ]);
    }

    private function respond($rows): JsonResponse
    {
        return $rows->isEmpty() ? $this->notFound() : response()->json($rows);
    }

    /**
     * "Not found" is HTTP 200 with success=false: installed clients rely on this.
     */
    private function notFound(): JsonResponse
    {
        return response()->json(['response' => 'No data available', 'success' => false]);
    }
}
