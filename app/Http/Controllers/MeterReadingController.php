<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MeterReading;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class MeterReadingController extends Controller
{
	public function get_readings(Request $request) {
		$meterReadings = [
			[
				"image" => asset('meter-reading.jpg'),
				"reading_date_time" => '15 Nov 2024 9:45 AM',
				"house" => 'D-04',
				"month_year" => 'Oct-24',
				"meter_type" => 'Digital',
				"reading" => '12345.6',
				'reading_by' => 'M. Umair'
			],
			[
				"image" => asset('meter-reading.jpg'),
				"reading_date_time" => '16 Nov 2024 9:45 AM',
				"house" => 'D-04',
				"month_year" => 'Oct-24',
				"meter_type" => 'Digital',
				"reading" => '12345.6',
				'reading_by' => 'M. Umair'
			],
			[
				"image" => asset('meter-reading.jpg'),
				"reading_date_time" => '17 Nov 2024 9:45 AM',
				"house" => 'D-07',
				"month_year" => 'Oct-24',
				"meter_type" => 'Digital',
				"reading" => '12345.6',
				'reading_by' => 'M. Umair'
			],
			[
				"image" => asset('meter-reading.jpg'),
				"reading_date_time" => '18 Nov 2024 9:45 AM',
				"house" => 'D-06',
				"month_year" => 'Oct-24',
				"meter_type" => 'Digital',
				"reading" => '12345.6',
				'reading_by' => 'M. Umair'
			],
			[
				"image" => asset('meter-reading.jpg'),
				"reading_date_time" => '19 Nov 2024 9:45 AM',
				"house" => 'D-05',
				"month_year" => 'Oct-24',
				"meter_type" => 'Digital',
				"reading" => '12345.6',
				'reading_by' => 'M. Umair'
			],

		];
		return response()->json([
            'data' => $meterReadings,
        ], 201);
	}
	public function call_reading_api()
{
    // Fetch readings with status 0
    $meterReadings = MeterReading::where('status', 0)->limit(1)->orderby('id')->get();

    foreach ($meterReadings as $reading) {
        try {
            // Prepare the file to send
            $filePath = storage_path('app/public/' . $reading->image); // Adjust the path as needed
            if (!file_exists($filePath)) {
                Log::warning("File not found: " . $filePath);
                continue;
            }

            // Call the external API
             $response = Http::withoutVerifying()
                ->attach('file', file_get_contents($filePath), basename($filePath))
                ->post('https://ebilling.scrollnshop.pk/upload');

            // Check if the API call was successful
            if ($response->successful()) {
                $data = $response->json();

                // Update the meter reading record
                $reading->update([
                    'ocr_reading' => $data['detected_digits'] ?? null,
                    'meter_type' => $data['meter_type'] ?? null,
                    'status' => 1, // Mark as processed
                ]);

                Log::info("Meter reading updated successfully for ID: " . $reading->id);
            } else {
                Log::error("Failed to process API for reading ID: " . $reading->id, [
                    'response' => $response->body()
                ]);
            }
        } catch (\Exception $e) {
            // Log any exceptions
            Log::error("Error processing reading ID: " . $reading->id, [
                'message' => $e->getMessage()
            ]);
        }
    }

    return response()->json([
        'message' => 'Meter readings processed successfully.',
    ]);
}

    public function store(Request $request)
    {
    	
        // Validate the request
        $validatedData = $request->validate([
        'user_id' => 'required|exists:users,id',
        'house_id' => 'required', 
        'image' => 'required|image|mimes:jpeg,png,jpg|max:50124',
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
