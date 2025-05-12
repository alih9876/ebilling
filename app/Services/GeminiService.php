<?php

namespace App\Services;

use App\Models\LogEntry;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected $apiKey;
    protected $modelName = 'gemini-1.5-flash'; // Updated model name
    protected $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public function __construct()
    {
        $this->apiKey = config('services.google.gemini_api_key');
    }

    public function analyzeMeterImage(string $imagePath): ?array
    {
        if (!Storage::disk('public')->exists($imagePath)) {
            Log::error("Image file not found: $imagePath");
            LogEntry::create([
                'job_name' => 'meter_reading_gpt_sync',
                'response' => "Image file not found: $imagePath",
                'status' => 0,
            ]);
            return null;
        }

        try {
            $imageContent = Storage::disk('public')->get($imagePath);
            $mimeType = Storage::disk('public')->mimeType($imagePath);

            $base64Image = base64_encode($imageContent);

            $prompt = "Analyze this meter image carefully and return ONLY a JSON object with meter_reading, meter_type, and reading_type.

                        Definitions:
                        - 'meter_type' should be:
                           - 'analog' if the meter has ANY visible rotating disk (a metallic or black disk visible through a window or under the display) OR if the meter uses mechanical rolling number counters (physical number drums behind a window).
                           - 'digital' ONLY if the display is purely numeric and electronic (LCD or LED screen), with NO rotating disk and NO mechanical number counters.
                           - 'unknown' if none of these features are clearly visible.
                                
                        - 'reading_type' should be either 'electricity', 'gas', or 'unknown'.
                                
                        IMPORTANT:
                        - Prioritize detecting a **rotating disk** or **mechanical rolling number counters** over the presence of numeric digits.
                        - Do NOT classify as 'digital' just because numbers are visible; classify as 'analog' if a rotating disk or mechanical rolling counters are present.
                        - If the image is unclear, or features cannot be confidently identified, use 'unknown' for the respective field.
                                
                        Output must be ONLY a valid JSON object.

                        Example outputs:
                        {'meter_reading': '12174.23', 'meter_type': 'digital', 'reading_type': 'electricity'}
                        {'meter_reading': '03736', 'meter_type': 'analog', 'reading_type': 'electricity'}
                        ";



            $response = Http::timeout(30)->post($this->apiUrl . $this->modelName . ':generateContent?key=' . $this->apiKey, [
                'contents' => [
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inlineData' => [
                                'mimeType' => $mimeType,
                                'data' => $base64Image
                            ]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json'
                ]
            ]);

            Log::debug('Gemini API Response:', $response->json());

            if ($response->successful()) {
                $content = $response->json();
                if (isset($content['candidates'][0]['content']['parts'][0]['text'])) {
                    $textResponse = $content['candidates'][0]['content']['parts'][0]['text'];
                    $result = json_decode($textResponse, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        return $result;
                    }
                    if (preg_match('/\{.*\}/s', $textResponse, $matches)) {
                        $result = json_decode($matches[0], true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            return $result;
                        }
                    }
                    return ['raw_response' => $textResponse];
                }
            }

            Log::error('Gemini API Error', [
                'status' => $response->status(),
                'response' => $response->body()
            ]);
        } catch (\Exception $e) {
            Log::error('Gemini Service Exception: ' . $e->getMessage());
        }

        return null;
    }
}
