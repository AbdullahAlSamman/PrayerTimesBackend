<?php

namespace App\Http\Controllers;

use App\Prayer;

class PrayersController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $prayers = Prayer::all();
        if ($prayers->isEmpty())
            return array('response' => 'No data available', 'success' => false);
        return response()->json($prayers);
    }

    /**
     * Display the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($date)
    {
        $prayer = Prayer::where('sDate', $date)->get();
        if ($prayer->isEmpty())
            return array('response' => 'No data available', 'success' => false);
        return response()->json($prayer);

    }
}
