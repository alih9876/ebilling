<?php

namespace App\Http\Controllers;

use App\Models\LogEntry;
use App\Models\MeterReading;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class MeterAnalysisController extends Controller
{
    protected $geminiService;

    public function __construct(GeminiService $geminiService)
    {
        $this->geminiService = $geminiService;
    }

    public function uploadImage(Request $request)
    {
        $request->validate([
            'meter_image' => 'required|image|max:5000' // 5MB max
        ]);

        try {
            $image = $request->file('meter_image');
            $imageName = time() . '_' . $image->getClientOriginalName();
            $destinationPath = public_path('storage/meter_images');

            // Ensure directory exists
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            $image->move($destinationPath, $imageName);

            $imagePath = '/meter_images/' . $imageName;

            Log::info("Image stored at: $imagePath");

            $analysisResult = $this->geminiService->analyzeMeterImage($imagePath);

            if ($analysisResult) {
                Log::info("Analysis successful", $analysisResult);
                return response()->json($analysisResult);
            }

            Log::error("Analysis failed for image: $imagePath");
            return response()->json([
                'error' => 'Failed to analyze the meter image.',
                'details' => 'Check server logs for more information'
            ], 500);
        } catch (\Exception $e) {
            Log::error("Upload error: " . $e->getMessage());
            return response()->json([
                'error' => 'Processing error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function processPendingMeterReadings(GeminiService $geminiService)
    {
        $pendingReadings = MeterReading::where('gpt_sync', 0)->get();

        if ($pendingReadings->isEmpty()) {
            Log::info('No pending meter readings to process.');
            return response()->json(['message' => 'No pending meter readings to process.'], 200);
        }

        $processedCount = 0;
        $failedCount = 0;

        foreach ($pendingReadings as $reading) {
            try {
                // Call the service directly instead of making an HTTP request
                $analysisResult = $geminiService->analyzeMeterImage($reading->image);
                if ($analysisResult && isset($analysisResult['meter_reading'])) {
                    $reading->gpt_reading = $analysisResult['meter_reading'];
                    $reading->gpt_sync = 1;
                    $reading->save();

                    LogEntry::create([
                        'job_name' => 'meter_reading_gpt_sync',
                        'response' => "Meter reading updated for ID {$reading->id}: {$reading->gpt_reading}",
                        'status' => 1
                    ]);

                    $processedCount++;
                } else {
                    // LogEntry::create([
                    //     'job_name' => 'meter_reading_gpt_sync',
                    //     'response' => "Analysis failed for ID {$reading->id}: " . json_encode($analysisResult),
                    //     'status' => 0
                    // ]);

                    $failedCount++;
                }
            } catch (\Exception $e) {
                LogEntry::create([
                    'job_name' => 'meter_reading_gpt_sync',
                    'response' => "Exception for ID {$reading->id}: " . $e->getMessage(),
                    'status' => 0
                ]);

                $failedCount++;
            }
        }

        Log::info('Pending meter readings processed.', [
            'processed' => $processedCount,
            'failed' => $failedCount,
            'total' => $pendingReadings->count()
        ]);
    }
}
