<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MeterReading;

class MeterReadingController extends Controller
{
    public function store(Request $request)
    {
    	// exit;
        // Validate the request
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'house_id' => 'required|exists:houses,id', // Assuming a houses table exists
            'image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer|min:2000',
        ]);

        // Handle the image upload
        $imagePath = $request->file('image')->store('meter_readings', 'public');

        // Save the meter reading
        $meterReading = MeterReading::create([
            'user_id' => $request->user_id,
            'house_id' => $request->house_id,
            'image' => $imagePath,
            'month' => $request->month,
            'year' => $request->year,
        ]);

        return response()->json([
            'message' => 'Meter reading saved successfully.',
            'data' => $meterReading,
        ], 201);
    }
}
