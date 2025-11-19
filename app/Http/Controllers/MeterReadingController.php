<?php

namespace App\Http\Controllers;

use App\Models\LogEntry;
use Illuminate\Http\Request;
use App\Models\MeterReading;
use App\Traits\ApiStatusTrait;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\File;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MeterReadingController extends Controller
{
    use ApiStatusTrait;

    public function get_readings(Request $request)
    {
       
        $electricityPage = $request->input('electricity_page', 1);
        $gasPage = $request->input('gas_page', 1);
      
        $query = MeterReading::latest();

        // Apply filters if provided
        if ($request->has('monthYear')) {
            [$monthName, $year] = explode(' ', $request->monthYear);
            $monthNumber = Carbon::parse($monthName)->month;
            
            $query->where('month', $monthNumber)->where('year', $year);
        }

        if ($request->has('date')) {
            $query->whereDate('reading_date_time', $request->date);
        }

        if ($request->has('reading_type')) {
            $query->where('reading_type', $request->reading_type);
        }

        if ($request->has('colony')) {
            $query->whereHas('house', function ($q) use ($request) {
                $q->where('colony', $request->colony);
            });
        }

        if ($request->has('meterType')) {
            $query->where('meter_type', $request->meterType);
        }
        if ($request->has('status')) {
            $query->where('status', filter_var($request->status, FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->has('synced')) {
            $query->where('synced', filter_var($request->synced, FILTER_VALIDATE_BOOLEAN));
        }
    
        $query->where('reading_type', 1);
        // $meterReadings = $query->paginate(20);
        $meterReadings = $query->paginate(20, ['*'], 'electricity_page', $electricityPage);
        // $meterReadings = $query->get();
    
        // Format data as per your requirements
        $formattedReadings = $meterReadings->map(function ($reading) {
        
            if($reading->reading_type == 1){
                $reading_type_in_words  = 'Electricty';
            } else if ($reading->reading_type == 2) {
                $reading_type_in_words  = 'Gas';
            }
            return [
                "id" => $reading->id,
                "image" => asset($reading->image ? 'storage/' . $reading->image : 'default-meter-reading.jpg'),
                "reading_date_time" => Carbon::parse($reading->reading_date_time)->format('d M Y h:i A'),
                "house" => $reading->house->house_number ?? 'NA',
                "colony" => $reading->house->colony ?? 'NA',
                "month_year" => $reading->month . ' - ' . $reading->year,
                "meter_type" => $reading->meter_type,
                "reading_type" => $reading->reading_type,
                "reading_type_in_words" => $reading_type_in_words,
                "reading" => $reading->ocr_reading,
                "gpt_reading" => $reading->gpt_reading,
                'gpt_sync' => $reading->gpt_sync,
                'status' => $reading->status,
                'synced' => $reading->synced,
                'created_at' => Carbon::parse($reading->created_at)->format('d M Y h:i A'),
            ];
        });



        $query2 = MeterReading::latest();
        if ($request->has('monthYear')) {
            [$month, $year] = explode(' ', $request->monthYear);
            $query2->where('month', $month)->where('year', $year);
        }
    
        if ($request->has('date')) {
            $query2->whereDate('reading_date_time', $request->date);
        }
    
        if ($request->has('colony')) {
            $query2->whereHas('house', function ($q) use ($request) {
                $q->where('colony', $request->colony);
            });
        }
    
        if ($request->has('meterType')) {
            $query2->where('meter_type', $request->meterType);
        }
        if ($request->has('status')) {
            $query2->where('status', filter_var($request->status, FILTER_VALIDATE_BOOLEAN));
        }
    
        if ($request->has('synced')) {
            $query2->where('synced', filter_var($request->synced, FILTER_VALIDATE_BOOLEAN));
        }
        $query2->where('reading_type', 2);
        // $meterReadings2 = $query2->paginate(20);
        $meterReadings2 = $query2->paginate(20, ['*'], 'gas_page', $gasPage);
        $formattedReadings2 = $meterReadings2->map(function ($reading2) {
        
            if($reading2->reading_type == 1){
                $reading_type_in_words2  = 'Electricty';
            }
            else if($reading2->reading_type == 2){
                $reading_type_in_words2  = 'Gas';
            }
            return [
                "id" => $reading2->id,
                "image" => asset($reading2->image ? 'storage/' . $reading2->image : 'default-meter-reading.jpg'),
                "reading_date_time" => Carbon::parse($reading2->reading_date_time)->format('d M Y h:i A'),
                "house" => $reading2->house->house_number ?? 'NA',
                "colony" => $reading2->house->colony ?? 'NA',
                "month_year" => $reading2->month . ' - ' . $reading2->year,
                "meter_type" => $reading2->meter_type,
                "reading_type" => $reading2->reading_type,
                "reading_type_in_words" => $reading_type_in_words2,
                "reading" => $reading2->ocr_reading,
                "gpt_reading" => $reading2->gpt_reading,
                'gpt_sync' => $reading2->gpt_sync,
                'status' => $reading2->status,
                'synced' => $reading2->synced,
                'created_at' => Carbon::parse($reading2->created_at)->format('d M Y h:i A'),

            ];
        });

        return response()->json([
            'electricity_data' => $formattedReadings,
            'electricity_data_pagination' => [
                'total' => $meterReadings->total(),
                'per_page' => $meterReadings->perPage(),
                'current_page' => $meterReadings->currentPage(),
                'last_page' => $meterReadings->lastPage(),
                'from' => $meterReadings->firstItem(),
                'to' => $meterReadings->lastItem(),
                'links' => [
                    'first' => $meterReadings->url(1),
                    'last' => $meterReadings->url($meterReadings->lastPage()),
                    'prev' => $meterReadings->previousPageUrl(),
                    'next' => $meterReadings->nextPageUrl(),
                ],
            ],
            'gas_data' => $formattedReadings2,
            'gas_data_pagination' => [
                'total' => $meterReadings2->total(),
                'per_page' => $meterReadings2->perPage(),
                'current_page' => $meterReadings2->currentPage(),
                'last_page' => $meterReadings2->lastPage(),
                'from' => $meterReadings2->firstItem(),
                'to' => $meterReadings2->lastItem(),
                'links' => [
                    'first' => $meterReadings2->url(1),
                    'last' => $meterReadings2->url($meterReadings2->lastPage()),
                    'prev' => $meterReadings2->previousPageUrl(),
                    'next' => $meterReadings2->nextPageUrl(),
                ],
            ],
        ]);

        // return response()->json([
        //     'data' => $formattedReadings,
        //     'pagination' => [
        //         'total' => $meterReadings->total(),
        //         'per_page' => $meterReadings->perPage(),
        //         'current_page' => $meterReadings->currentPage(),
        //         'last_page' => $meterReadings->lastPage(),
        //         'from' => $meterReadings->firstItem(),
        //         'to' => $meterReadings->lastItem(),
        //         'links' => [
        //             'first' => $meterReadings->url(1),
        //             'last' => $meterReadings->url($meterReadings->lastPage()),
        //             'prev' => $meterReadings->previousPageUrl(),
        //             'next' => $meterReadings->nextPageUrl(),
        //         ],
        //     ],
        // ]);
    }





    // public function get_readings_app(Request $request)
    // {
       
    //     $electricityPage = $request->input('electricity_page', 1);
    //     $gasPage = $request->input('gas_page', 1);
      
    //     $query = MeterReading::latest();

    //     // Apply filters if provided
    //     if ($request->has('monthYear')) {
    //         [$month, $year] = explode(' ', $request->monthYear);
    //         $query->where('month', $month)->where('year', $year);
    //     }

    //     if ($request->has('date')) {
    //         $query->whereDate('reading_date_time', $request->date);
    //     }
     
    //     if ($request->has('reading_type')) {
    //         $query->where('reading_type', $request->reading_type);
    //     }

    //     if ($request->has('colony')) {
    //         $query->whereHas('house', function ($q) use ($request) {
    //             $q->where('colony', $request->colony);
    //         });
    //     }

    //     if ($request->has('meterType')) {
    //         $query->where('meter_type', $request->meterType);
    //     }
    //     if ($request->has('status')) {
    //         $query->where('status', filter_var($request->status, FILTER_VALIDATE_BOOLEAN));
    //     }

    //     if ($request->has('synced')) {
    //         $query->where('synced', filter_var($request->synced, FILTER_VALIDATE_BOOLEAN));
    //     }
    
    //     $query->where('reading_type', 1);
    //     // $meterReadings = $query->paginate(20);
    //     // $meterReadings = $query->paginate(20, ['*'], 'electricity_page', $electricityPage);
    //     $meterReadings = $query->get();
    
    //     // Format data as per your requirements
    //     $formattedReadings = $meterReadings->map(function ($reading) {
        
    //         if($reading->reading_type == 1){
    //             $reading_type_in_words  = 'Electricty';
    //         } else if ($reading->reading_type == 2) {
    //             $reading_type_in_words  = 'Gas';
    //         }
    //         return [
    //             "id" => $reading->id,
    //             "image" => asset($reading->image ? 'storage/' . $reading->image : 'default-meter-reading.jpg'),
    //             "reading_date_time" => Carbon::parse($reading->reading_date_time)->format('d M Y h:i A'),
    //             "house" => $reading->house->house_number ?? 'NA',
    //             "month_year" => $reading->month . ' - ' . $reading->year,
    //             "meter_type" => $reading->meter_type,
    //             "reading_type" => $reading->reading_type,
    //             "reading_type_in_words" => $reading_type_in_words,
    //             "reading" => $reading->ocr_reading,
    //             "gpt_reading" => $reading->gpt_reading,
    //             'gpt_sync' => $reading->gpt_sync,
    //             'status' => $reading->status,
    //             'synced' => $reading->synced,
    //         ];
    //     });



    //     $query2 = MeterReading::latest();
    //     if ($request->has('monthYear')) {
    //         [$month, $year] = explode(' ', $request->monthYear);
    //         $query2->where('month', $month)->where('year', $year);
    //     }
    
    //     if ($request->has('date')) {
    //         $query2->whereDate('reading_date_time', $request->date);
    //     }
    
    //     if ($request->has('colony')) {
    //         $query2->whereHas('house', function ($q) use ($request) {
    //             $q->where('colony', $request->colony);
    //         });
    //     }
    
    //     if ($request->has('meterType')) {
    //         $query2->where('meter_type', $request->meterType);
    //     }
    //     if ($request->has('status')) {
    //         $query2->where('status', filter_var($request->status, FILTER_VALIDATE_BOOLEAN));
    //     }
    
    //     if ($request->has('synced')) {
    //         $query2->where('synced', filter_var($request->synced, FILTER_VALIDATE_BOOLEAN));
    //     }
    //     $query2->where('reading_type', 2);
    //     // $meterReadings2 = $query2->paginate(20);
    //     // $meterReadings2 = $query2->paginate(20, ['*'], 'gas_page', $gasPage);
    //     $meterReadings2 = $query2->get();
    //     $formattedReadings2 = $meterReadings2->map(function ($reading2) {
        
    //         if($reading2->reading_type == 1){
    //             $reading_type_in_words2  = 'Electricty';
    //         }
    //         else if($reading2->reading_type == 2){
    //             $reading_type_in_words2  = 'Gas';
    //         }
    //         return [
    //             "id" => $reading2->id,
    //             "image" => asset($reading2->image ? 'storage/' . $reading2->image : 'default-meter-reading.jpg'),
    //             "reading_date_time" => Carbon::parse($reading2->reading_date_time)->format('d M Y h:i A'),
    //             "house" => $reading2->house->house_number ?? 'NA',
    //             "month_year" => $reading2->month . ' - ' . $reading2->year,
    //             "meter_type" => $reading2->meter_type,
    //             "reading_type" => $reading2->reading_type,
    //             "reading_type_in_words" => $reading_type_in_words2,
    //             "reading" => $reading2->ocr_reading,
    //             "gpt_reading" => $reading2->gpt_reading,
    //             'gpt_sync' => $reading2->gpt_sync,
    //             'status' => $reading2->status,
    //             'synced' => $reading2->synced,
    //         ];
    //     });

    //     return response()->json([
    //         'electricity_data' => $formattedReadings,
    //         'gas_data' => $formattedReadings2,
           
    //     ]);

    //     // return response()->json([
    //     //     'data' => $formattedReadings,
    //     //     'pagination' => [
    //     //         'total' => $meterReadings->total(),
    //     //         'per_page' => $meterReadings->perPage(),
    //     //         'current_page' => $meterReadings->currentPage(),
    //     //         'last_page' => $meterReadings->lastPage(),
    //     //         'from' => $meterReadings->firstItem(),
    //     //         'to' => $meterReadings->lastItem(),
    //     //         'links' => [
    //     //             'first' => $meterReadings->url(1),
    //     //             'last' => $meterReadings->url($meterReadings->lastPage()),
    //     //             'prev' => $meterReadings->previousPageUrl(),
    //     //             'next' => $meterReadings->nextPageUrl(),
    //     //         ],
    //     //     ],
    //     // ]);
    // }



    public function get_readings_app(Request $request)
    {
    $readingType = $request->input('reading_type'); // null / 1 / 2

    // Common filter closure
    $applyFilters = function ($query) use ($request) {
     
        if ($request->has('monthYear')) {
            [$month, $year] = explode(' ', $request->monthYear);
            $query->where('month', $month)->where('year', $year);
        }

        if ($request->has('date')) {
            $query->whereDate('reading_date_time', $request->date);
        }

        if ($request->has('colony')) {
            $query->whereHas('house', function ($q) use ($request) {
                $q->where('colony', $request->colony);
            });
        }

        if ($request->has('meterType')) {
            $query->where('meter_type', $request->meterType);
        }

        if ($request->has('status')) {
            $query->where('status', filter_var($request->status, FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->has('synced')) {
            $query->where('synced', filter_var($request->synced, FILTER_VALIDATE_BOOLEAN));
        }
    };

    // Formatter
    $format = function ($collection) {
        return $collection->map(function ($reading) {
            return [
                "id" => $reading->id,
                "image" => asset($reading->image ? 'storage/' . $reading->image : 'default-meter-reading.jpg'),
                "reading_date_time" => Carbon::parse($reading->reading_date_time)->format('d M Y h:i A'),
                "house" => $reading->house->house_number ?? 'NA',
                "month_year" => $reading->month . ' - ' . $reading->year,
                "meter_type" => $reading->meter_type,
                "reading_type" => $reading->reading_type,
                "reading_type_in_words" => $reading->reading_type == 1 ? 'Electricity' : 'Gas',
                "reading" => $reading->ocr_reading,
                "gpt_reading" => $reading->gpt_reading,
                'gpt_sync' => $reading->gpt_sync,
                'status' => $reading->status,
                'synced' => $reading->synced,
            ];
        });
    };

    $response = [];

    // ----------------------------
    // ELECTRICITY DATA (type 1)
    // ----------------------------
    if ($readingType === null || $readingType == 1) {
        $q1 = MeterReading::latest();
        $applyFilters($q1);

        if ($readingType == 1) {
            $q1->where('reading_type', 1);
        }

        if ($readingType === null) {
            $q1->where('reading_type', 1);
        }

        $response['electricity_data'] = $format($q1->get());
    }

    // ----------------------------
    // GAS DATA (type 2)
    // ----------------------------
    if ($readingType === null || $readingType == 2) {
        $q2 = MeterReading::latest();
        $applyFilters($q2);

        if ($readingType == 2) {
            $q2->where('reading_type', 2);
        }

        if ($readingType === null) {
            $q2->where('reading_type', 2);
        }

        $response['gas_data'] = $format($q2->get());
    }

    return response()->json($response);
    }



    public function getReadingsJson(Request $request)
    {
        try {
            // Fetch data using the MeterReading model
            $recordsToSync = MeterReading::where('status', 1)
                ->where('synced', 0)
                ->whereNotNull('ocr_reading')
                ->get();

            $formattedReadings = [];

            foreach ($recordsToSync as $record) {
                $image = asset('storage/' . $record->image);
                $r = [
                    'HouseID' => $record->house_id,
                    'Month' => $record->month,
                    'Year' => $record->year,
                    'CurrReading' => round((float)$record->ocr_reading),
                    'Image' => $record->image ? asset('storage/' . $record->image) : null,
                ];
                $formattedReadings[] = $r;
            }

            // Return JSON response
            return response()->json($formattedReadings, 200);
        } catch (\Exception $e) {
            // Handle exceptions and return error response
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function update_reading_to_sql_server(Request $request)
    {
        $recordsToSync = MeterReading::where('status', 1)
            ->where('synced', 0)
            ->whereNotNull('ocr_reading')
            ->get();

        foreach ($recordsToSync as $record) {
            // Check if the record already exists in the SQL Server MonthlyReading table
            $yearID = 15;
            if ($record->year == 2024) {
                $yearID = 15;
            } else if ($record->year == 2025) {
                $yearID = 16;
            }

            $image = asset('storage/' . $record->image);


            $existingRecord = DB::connection('sqlsrv')->table('MonthlyReading')
                ->where('MonthID', $record->month)
                ->where('YearID', $yearID)
                ->where('HouseID', $record->house_id)
                ->first();

            if ($existingRecord) {
                // Update the existing record
                DB::connection('sqlsrv')->table('MonthlyReading')
                    ->where('MonthlyReadingID', $existingRecord->MonthlyReadingID)
                    ->update([
                        'CurrReading' => round($record->ocr_reading),
                        'IsCommitted' => 0,
                        'auto_reading' => 1,
                        'image' => $image
                    ]);
                LogEntry::create([
                    'job_name' => 'update_reading_to_sql_server',
                    'response' => "Reading ID " . $record->id . " updated successfully.",
                    'status' => 1
                ]);
            } else {
                // Check the most recent entry for the same HouseID
                $latestEntry = DB::connection('sqlsrv')->table('MonthlyReading')
                    ->where('HouseID', $record->house_id)
                    ->orderBy('MonthlyReadingID', 'desc')
                    ->first();

                $prevReading = $latestEntry ? $latestEntry->CurrReading : 0;

                // Get ResID from House table
                $resID = DB::connection('sqlsrv')->table('House')
                    ->where('HouseID', $record->house_id)
                    ->value('AllottedTo');

                $resID = $resID ?? 0;

                // Insert a new record
                DB::connection('sqlsrv')->table('MonthlyReading')
                    ->insert([
                        'MonthID' => $record->month,
                        'YearID' => $yearID,
                        'ResID' => $resID,
                        'HouseID' => $record->house_id,
                        'CurrReading' => round($record->ocr_reading),
                        'PrevReading' => round($prevReading),
                        'IsCommitted' => 0,
                        'auto_reading' => 1,
                        'image' => $image
                    ]);

                LogEntry::create([
                    'job_name' => 'update_reading_to_sql_server',
                    'response' => "Reading ID " . $record->id . " inserted successfully.",
                    'status' => 1
                ]);
            }
            $record->synced = 1;
            $record->synced_on = Carbon::now();
            $record->save();
        }

        return response()->json(['message' => 'Reading updated to SQL Server']);
    }
    public function call_reading_api()
    {
        // Fetch readings with status 0
        $meterReadings = MeterReading::where('status', 0)->limit(1)->orderby('id')->get();

        if ($meterReadings->isEmpty()) {
            Log::warning("No meter readings found with status 0.");
            LogEntry::create([
                'job_name' => 'call_reading_api',
                'response' => "No meter readings found to process.",
                'status' => 0
            ]);
            return response()->json([
                'message' => 'No meter readings found.',
            ]);
        }



        foreach ($meterReadings as $reading) {
            try {
                // Prepare the file to send
                $filePath = storage_path('app/public/' . $reading->image); // Adjust the path as needed
                if (!file_exists($filePath)) {
                    Log::warning("File not found: " . $filePath);
                    $fileName = basename($filePath);
                    LogEntry::create([
                        'job_name' => 'call_reading_api',
                        'response' => "File not found: " . $fileName,
                        'status' => 0
                    ]);
                    continue;
                }
                // Call the external API
                $response = Http::withoutVerifying()
                    ->timeout(120)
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

                    // Log success in the database
                    LogEntry::create([
                        'job_name' => 'call_reading_api',
                        'response' => ("Data Processed Successfully: " . $response->body()),
                        'status' => 1
                    ]);
                } else {
                    Log::error("Failed to process API for reading ID: " . $reading->id, [
                        'response' => $response->body()
                    ]);

                    // Log failure in the database
                    LogEntry::create([
                        'job_name' => 'call_reading_api',
                        'response' => "API call failed for reading ID: " . $reading->id . " - " . $response->body(),
                        'status' => 0
                    ]);
                }
            } catch (\Exception $e) {
                // Log any exceptions
                Log::error("Error processing reading ID: " . $reading->id, [
                    'message' => $e->getMessage()
                ]);
                $reading->update([
                    'status' => 2, // Mark as unprocessed
                ]);

                // Log exception in the database
                LogEntry::create([
                    'job_name' => 'call_reading_api',
                    'response' => "Exception for reading ID: " . $reading->id . " - " . $e->getMessage(),
                    'status' => 0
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
            'reading_date_time' => 'required',
            'image' => 'required|image|mimes:jpeg,png,jpg',
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer|min:2000',
        ]);

        // Get the uploaded file
        $image = $request->file('image');
        
        // Generate a unique filename
        $imageName = time() . '_' . $image->getClientOriginalName();
          // Set the path
        $destinationPath = public_path('storage/meter_readings');
          // Ensure the directory exists
        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }
        // Move the image to the destination path
        $image->move($destinationPath, $imageName);

        // Optional: Save the image path in the database
        $imagePath = 'meter_readings/' . $imageName;

       
       
        // $imagePath = $request->file('image')->store('meter_readings', 'public');

        $reading_type = $request->reading_type;
        if ($reading_type == null || $reading_type == 0) {
            $reading_type = 1;
        }
        // Save the meter reading
        $meterReading = MeterReading::create([
            'user_id' => $request->user_id,
            'house_id' => $request->house_id,
            'image' => $imagePath ? $imagePath : 'default-meter-reading.jpg',
            'month' => $request->month,
            'reading_type' => $reading_type,
            'reading_date_time' => $request->reading_date_time,
            'year' => $request->year,
        ]);


        $resultArray = [
            'user_id' => $meterReading->user_id,
            'house_id' => $meterReading->house_id,
            'image' => asset('storage/' . $meterReading->image),
            'month' => $meterReading->month,
            'reading_type' => $meterReading->reading_type,
            'reading_date_time' => $meterReading->reading_date_time,
            'year' => $meterReading->year,
            'created_at' => $meterReading->created_at,
            'updated_at' => $meterReading->updated_at,
            'id' => $meterReading->id,
        ];
        return response()->json([
            'message' => 'Meter reading saved successfully.',
            'data' => $resultArray,
        ], 201);
    }





    /**
     * Delete a meter reading
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */

    public function delete_reading($id)
    {
        $reading = MeterReading::find($id);
        if ($reading) {
            $reading->delete();
            return $this->success('Reading deleted successfully.');
        } else {
            return $this->error('Reading not found.', 404);
        }
    }


    public function getElectricityReadings(Request $request)
    {
        $query = MeterReading::latest()->where('reading_type', 1);
        
        // Apply filters
        if ($request->has('monthYear')) {
            [$month, $year] = explode(' ', $request->monthYear);
            $query->where('month', $month)->where('year', $year);
        }

        if ($request->has('date')) {
            $query->whereDate('reading_date_time', $request->date);
        }

        if ($request->has('colony')) {
            $query->whereHas('house', function ($q) use ($request) {
                $q->where('colony', $request->colony);
            });
        }

        if ($request->has('meterType')) {
            $query->where('meter_type', $request->meterType);
        }

        if ($request->has('status')) {
            $query->where('status', filter_var($request->status, FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->has('synced')) {
            $query->where('synced', filter_var($request->synced, FILTER_VALIDATE_BOOLEAN));
        }

        // Paginate results
        $readings = $query->paginate(
            $request->input('per_page', 20),
            ['*'],
            'page',
            $request->input('page', 1)
        );

        // Format data
        $formattedReadings = $readings->map(function ($reading) {
            return $this->formatReadingData($reading, 'Electricity');
        });

        return response()->json([
            'electricity_data' => $formattedReadings,
            'pagination' => [
                'total' => $readings->total(),
                'per_page' => $readings->perPage(),
                'current_page' => $readings->currentPage(),
                'last_page' => $readings->lastPage(),
            ]
        ]);
    }

    public function getGasReadings(Request $request)
    {
        $query = MeterReading::latest()->where('reading_type', 2);

        // Apply filters
        if ($request->has('monthYear')) {
            [$month, $year] = explode(' ', $request->monthYear);
            $query->where('month', $month)->where('year', $year);
        }

        if ($request->has('date')) {
            $query->whereDate('reading_date_time', $request->date);
        }

        if ($request->has('colony')) {
            $query->whereHas('house', function ($q) use ($request) {
                $q->where('colony', $request->colony);
            });
        }

        if ($request->has('meterType')) {
            $query->where('meter_type', $request->meterType);
        }

        if ($request->has('status')) {
            $query->where('status', filter_var($request->status, FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->has('synced')) {
            $query->where('synced', filter_var($request->synced, FILTER_VALIDATE_BOOLEAN));
        }

        // Paginate results
        $readings = $query->paginate(
            $request->input('per_page', 20),
            ['*'],
            'page',
            $request->input('page', 1)
        );

        // Format data
        $formattedReadings = $readings->map(function ($reading) {
            return $this->formatReadingData($reading, 'Gas');
        });

        return response()->json([
            'gas_data' => $formattedReadings,
            'pagination' => [
                'total' => $readings->total(),
                'per_page' => $readings->perPage(),
                'current_page' => $readings->currentPage(),
                'last_page' => $readings->lastPage(),
            ]
        ]);
    }

    // Helper function to format each reading data
    private function formatReadingData($reading, $readingTypeInWords)
    {
        return [
            "id" => $reading->id,
            "image" => asset($reading->image ? 'storage/' . $reading->image : 'default-meter-reading.jpg'),
            "reading_date_time" => Carbon::parse($reading->reading_date_time)->format('d M Y h:i A'),
            "house" => $reading->house->house_number ?? 'NA',
            "month_year" => $reading->month . ' - ' . $reading->year,
            "meter_type" => $reading->meter_type,
            "reading_type" => $reading->reading_type,
            "reading_type_in_words" => $readingTypeInWords,
            "reading" => $reading->ocr_reading,
            'status' => $reading->status,
            'synced' => $reading->synced,
        ];
    }
}
