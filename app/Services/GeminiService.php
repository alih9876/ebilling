<?php

namespace App\Services;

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
        if (!Storage::exists($imagePath)) {
            Log::error("Image file not found: $imagePath");
            return null;
        }

        try {
            $imageContent = Storage::get($imagePath);
            $base64Image = base64_encode($imageContent);
            $mimeType = Storage::mimeType($imagePath);

            $prompt = "Analyze this meter image and return ONLY a JSON object with meter_reading and meter_type. Example: {'meter_reading': '12345', 'meter_type': 'electricity'}. If uncertain, use 'unknown'.";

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
                    'responseMimeType' => 'application/json' // Request JSON response
                ]
            ]);

            Log::debug('Gemini API Response:', $response->json());

            if ($response->successful()) {
                $content = $response->json();
                
                if (isset($content['candidates'][0]['content']['parts'][0]['text'])) {
                    $textResponse = $content['candidates'][0]['content']['parts'][0]['text'];
                    
                    // First try to parse as JSON
                    $result = json_decode($textResponse, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        return $result;
                    }
                    
                    // If not JSON, try to extract relevant information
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