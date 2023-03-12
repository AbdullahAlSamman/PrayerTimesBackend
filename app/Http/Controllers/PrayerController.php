<?php

namespace App\Http\Controllers;

use App\Models\Prayer;
use Illuminate\Http\Response;

class PrayerController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $prayers = Prayer::all();
        if ($prayers->isEmpty())
            return array('response' => 'No data available', 'success' => false);
        return response()->json($prayers);
    }

    /**
     * Display the specified resource.php
     *
     * @param string $date
     * @return Response
     */
    public function show(string $date)
    {
        $prayer = Prayer::where('sDate', $date)->get();
        if ($prayer->isEmpty())
            return array('response' => 'No data available', 'success' => false);
        return response()->json($prayer);

    }
}
