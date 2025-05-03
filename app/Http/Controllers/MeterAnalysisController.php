<?php

namespace App\Http\Controllers;

use App\Services\GeminiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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
            $path = $image->store('meter_images', 'local');

            Log::info("Image stored at: $path");

            $analysisResult = $this->geminiService->analyzeMeterImage($path);

            if ($analysisResult) {
                Log::info("Analysis successful", $analysisResult);
                return response()->json($analysisResult);
            }

            Log::error("Analysis failed for image: $path");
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
}