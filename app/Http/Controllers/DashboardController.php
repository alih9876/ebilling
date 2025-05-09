<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MeterReading;
use App\Models\House;
use App\Models\LogEntry;
use App\Models\User;
use App\Traits\ApiStatusTrait;
use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    use ApiStatusTrait;

    public function index(Request $request)
    {
        $result_array = array();
        $meterReadingArray = array();
        $logArray = [];
        $chartData = [];

        try {
            // Get reading_type from request, default to 1 if not provided
            $readingType = $request->input('reading_type', 1);



            // Count houses based on colony
            $totalMWHouses = House::where('colony', 'HMC - I')->count();
            $totalFWHouses = House::where('colony', 'HMC - II')->count();
            $totalHousesCount = $totalMWHouses + $totalFWHouses;

            // Count meter readings based on colony and reading_type
            $meterReadingsByColony = MeterReading::select('houses.colony', DB::raw('count(meter_readings.id) as total_readings'))
                ->join('houses', 'houses.id', '=', 'meter_readings.house_id')
                ->where('meter_readings.reading_type', $readingType)
                ->groupBy('houses.colony')
                ->get();

            // Extract the counts for each colony
            $totalMWReadings = $meterReadingsByColony->where('colony', 'HMC - I')->first()->total_readings ?? 0;
            $totalFWReadings = $meterReadingsByColony->where('colony', 'HMC - II')->first()->total_readings ?? 0;
            $totalReadings = $totalMWReadings + $totalFWReadings;

            // Count readings for the current month and reading_type
            $currentMonthReadingsCount = MeterReading::where('month', Carbon::now()->month)
                ->where('year', Carbon::now()->year)
                ->where('reading_type', $readingType)
                ->count();

            // Remaining readings (not from the current month) with reading_type
            $remainingReadingsCount = MeterReading::where('reading_type', $readingType)
                ->where(function ($query) {
                    $query->where('month', '!=', Carbon::now()->month)
                        ->orWhere('year', '!=', Carbon::now()->year);
                })
                ->count();

            // Fetch latest readings with reading_type
            $readingRecords = MeterReading::where('reading_type', $readingType)
                ->orderBy('id', 'DESC')
                ->get();

            if (!$readingRecords->isEmpty()) {
                foreach ($readingRecords as $value) {
                    $syncedOn = $value->synced_on ? Carbon::parse($value->synced_on)->format('d M Y h:i A') : null;
                    $image = asset($value->image ? 'storage/' . $value->image : 'default-meter-reading.jpg');

                    $meterReadingArray[] = [
                        'id' => $value->id,
                        'house_id' => $value->house_id,
                        'image' => $image,
                        "meter_type" => $value->meter_type,
                        'month_number' => $value->month,
                        "month_year" => Carbon::createFromFormat('m', $value->month)->format('F') . ' - ' . $value->year,
                        "reading_date_time" => Carbon::parse($value->reading_date_time)->format('d M Y h:i A'),
                        'is_synced' => $value->synced,
                        "synced_on" => $syncedOn,
                        "reading_type" => $value->reading_type
                    ];
                }

                // Count meter readings based on colony with reading_type
                try {
                    $meterReadingsByColony = MeterReading::select('houses.colony', DB::raw('count(meter_readings.id) as total_readings'))
                        ->join('houses', 'houses.id', '=', 'meter_readings.house_id')
                        ->where('meter_readings.reading_type', $readingType)
                        ->groupBy('houses.colony')
                        ->get();

                    $totalMWReadings = $meterReadingsByColony->where('colony', 'HMC - I')->first()->total_readings ?? 0;
                    $totalFWReadings = $meterReadingsByColony->where('colony', 'HMC - II')->first()->total_readings ?? 0;
                    $totalReadings = $totalMWReadings + $totalFWReadings;
                } catch (\Exception $e) {
                    Log::error('Error counting meter readings: ' . $e->getMessage());
                    return $this->error([], 'Error counting meter readings' . $e->getMessage());
                }

                // Count readings for the current month with reading_type
                try {
                    $currentMonthReadingsCount = MeterReading::where('month', Carbon::now()->month)
                        ->where('year', Carbon::now()->year)
                        ->where('reading_type', $readingType)
                        ->count();
                } catch (\Exception $e) {
                    Log::error('Error fetching current month readings: ' . $e->getMessage());
                    return $this->error([], 'Error fetching current month readings:' . $e->getMessage());
                }

                // Count remaining readings with reading_type
                try {
                    $remainingReadingsCount = MeterReading::where('reading_type', $readingType)
                        ->where(function ($query) {
                            $query->where('month', '!=', Carbon::now()->month)
                                ->orWhere('year', '!=', Carbon::now()->year);
                        })->count();
                } catch (\Exception $e) {
                    Log::error('Error fetching remaining readings: ' . $e->getMessage());
                    return $this->error([], 'Error fetching remaining readings:' . $e->getMessage());
                }

                // Fetch latest readings with reading_type
                try {
                    $readingRecords = MeterReading::where('reading_type', $readingType)
                        ->orderBy('id', 'DESC')
                        ->get();

                    if (!$readingRecords->isEmpty()) {
                        foreach ($readingRecords as $value) {
                            $syncedOn = $value->synced_on ? Carbon::parse($value->synced_on)->format('d M Y h:i A') : null;
                            $image = asset($value->image ? 'storage/' . $value->image : 'default-meter-reading.jpg');

                            $meterReadingArray[] = [
                                'id' => $value->id,
                                'house_id' => $value->house_id,
                                'image' => $image,
                                'meter_type' => $value->meter_type,
                                'month_number' => $value->month,
                                'month_year' => Carbon::createFromFormat('m', $value->month)->format('F') . ' - ' . $value->year,
                                'reading_date_time' => Carbon::parse($value->reading_date_time)->format('d M Y h:i A'),
                                'is_synced' => $value->synced,
                                'synced_on' => $syncedOn,
                                'reading_type' => $value->reading_type
                            ];
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Error fetching meter readings: ' . $e->getMessage());
                    return $this->error([], 'Error fetching meter readings:' . $e->getMessage());
                }

                // Fetch latest logs with pagination (15 items per page)
                try {
                    $logs = LogEntry::orderBy('id', 'DESC')->paginate(15);
                    $logArray = [];
                    if ($logs->isNotEmpty()) {
                        foreach ($logs as $log) {
                            $logArray[] = [
                                'id' => $log->id,
                                'job_name' => $log->job_name,
                                'response' => $log->response,
                                'status' => $log->status,

                            ];
                        }
                    }

                    // Add pagination info to the result array
                    $result_array['logs'] = $logArray;
                    $result_array['logs_pagination'] = [
                        'total' => $logs->total(),
                        'per_page' => $logs->perPage(),
                        'current_page' => $logs->currentPage(),
                        'last_page' => $logs->lastPage(),
                        'next_page_url' => $logs->nextPageUrl(),
                        'prev_page_url' => $logs->previousPageUrl()
                    ];
                } catch (\Exception $e) {
                    Log::error('Error fetching logs: ' . $e->getMessage());
                    return $this->error([], 'Error fetching logs:' . $e->getMessage());
                }

                // Processing Chart Data by Colony with reading_type
                try {
                    $currentYear = date('Y');

                    // Fetch all unique colonies from the houses table
                    $colonies = House::select('colony')->distinct()->pluck('colony');

                    // Get the last 6 months (including current month) in descending order
                    $months = collect();
                    for ($i = 5; $i >= 0; $i--) {
                        $months->push(Carbon::now()->subMonths($i)->format('Y-m')); // Format: YYYY-MM
                    }

                    foreach ($colonies as $colony) {
                        $colonyKey = strtolower(str_replace([' ', '-'], '', $colony)); // Normalize key
                        $chartData[$colonyKey] = []; // Initialize array for each colony

                        foreach ($months as $month) {
                            $monthNumber = Carbon::createFromFormat('Y-m', $month)->month;
                            $yearNumber = Carbon::createFromFormat('Y-m', $month)->year;
                            $monthLabel = Carbon::createFromFormat('Y-m', $month)->format('M Y');

                            $processed = MeterReading::whereHas('house', function ($query) use ($colony) {
                                $query->where('colony', $colony);
                            })
                                ->where('month', $monthNumber)
                                ->where('year', $yearNumber)
                                ->where('status', 1)
                                ->where('reading_type', $readingType)
                                ->count();

                            $synced = MeterReading::whereHas('house', function ($query) use ($colony) {
                                $query->where('colony', $colony);
                            })
                                ->where('month', $monthNumber)
                                ->where('year', $yearNumber)
                                ->where('synced', 1)
                                ->where('reading_type', $readingType)
                                ->count();

                            $totalReadings = MeterReading::whereHas('house', function ($query) use ($colony) {
                                $query->where('colony', $colony);
                            })
                                ->where('month', $monthNumber)
                                ->where('year', $yearNumber)
                                ->where('reading_type', $readingType)
                                ->count();

                            $chartData[$colonyKey][] = [
                                'month' => $monthLabel,
                                'total_readings' => $totalReadings,
                                'processed' => $processed,
                                'synced' => $synced,
                            ];
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Error generating chart data: ' . $e->getMessage());
                    return response()->json(['error' => 'Error generating chart data']);
                }

                // Response array
                $result_array = [
                    'totalMWHouses' => $totalMWHouses,
                    'totalFWHouses' => $totalFWHouses,
                    'totalHouses' => $totalHousesCount,
                    'totalMWReadings' => $totalMWReadings,
                    'totalFWReadings' => $totalFWReadings,
                    'totalReadings' => $totalReadings,
                    'totalMeterReadingsCurrentMonth' => $currentMonthReadingsCount,
                    'totalRemainingMeterReadings' => $remainingReadingsCount,
                    'meterReadings' => $meterReadingArray,
                    'logs' => $logArray,
                    'logs_pagination' => [  // Add pagination info here
                        'total' => $logs->total(),
                        'per_page' => $logs->perPage(),
                        'current_page' => $logs->currentPage(),
                        'last_page' => $logs->lastPage(),
                        'next_page_url' => $logs->nextPageUrl(),
                        'prev_page_url' => $logs->previousPageUrl()
                    ],
                    'chartData' => $chartData,
                    'reading_type' => $readingType
                ];

                return response()->json($result_array);
            }
        } catch (\Exception $e) {
            Log::error('Unexpected error in index method: ' . $e->getMessage());
            return response()->json(['error' => 'Unexpected error occurred: ' . $e->getMessage()], 500);
        }
    }


    public function filter(Request $request)
    {
        $result_array = array();
        $meterReadingArray = array();
        $logArray = array();

        $filterType = $request->filter;

        // Ensure the filter type is for a month
        if (!str_starts_with($filterType, 'month_')) {
            return response()->json(['error' => 'Invalid filter type'], 400);
        }

        $month = intval(explode('_', $filterType)[1]); // Extract the month from the filter type
        $currentDate = Carbon::now();
        $currentYear = $currentDate->year;
        $currentMonth = $currentDate->month;

        // If the selected month is in the future, use the previous year
        $year = ($month > $currentMonth) ? $currentYear - 1 : $currentYear;

        $totalMWHouses = House::where('colony', 'HMC - I')->count();
        $totalFWHouses = House::where('colony', 'HMC - II')->count();
        $totalHousesCount = $totalMWHouses + $totalFWHouses;

        // Filter meter readings based on the selected month and year
        $meterReadings = MeterReading::where('month', $month)
            ->where('year', $year)
            ->get();

        // Get count based on colony
        $meterReadingsByColony = MeterReading::select('houses.colony', DB::raw('count(meter_readings.id) as total_readings'))
            ->join('houses', 'houses.id', '=', 'meter_readings.house_id')
            ->where('month', $month)
            ->where('year', $year)
            ->groupBy('houses.colony')
            ->get();

        $totalMWReadings = $meterReadingsByColony->where('colony', 'HMC - I')->first()->total_readings ?? 0;
        $totalFWReadings = $meterReadingsByColony->where('colony', 'HMC - II')->first()->total_readings ?? 0;
        $totalReadings = $totalMWReadings + $totalFWReadings;

        // Format the filtered readings
        foreach ($meterReadings as $value) {
            $syncedOn = $value->synced_on ? Carbon::parse($value->synced_on)->format('d M Y h:i A') : null;
            $image = asset($value->image ? 'storage/' . $value->image : 'default-meter-reading.jpg');

            $meterReadingArray[] = [
                'id' => $value->id,
                'house_id' => $value->house_id,
                'image' => $image,
                "meter_type" => $value->meter_type,
                'month_number' => $value->month,
                "month_year" => Carbon::createFromFormat('m', $value->month)->format('F') . ' - ' . $value->year,
                "reading_date_time" => Carbon::parse($value->reading_date_time)->format('d M Y h:i A'),
                'is_synced' => $value->synced,
                'Current_OCR_Reading' => round((float)$value->ocr_reading),
                "synced_on" => $syncedOn
            ];
        }

        // Filter logs based on the selected month and year from `created_at`
        $logs = LogEntry::whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->orderBy('id', 'DESC')
            ->paginate(15);

        // Format logs
        $logArray = [];
        foreach ($logs as $log) {
            $logArray[] = [
                'id' => $log->id,
                'job_name' => $log->job_name,
                'response' => $log->response,
                'status' => $log->status,
            ];
        }

        // Add to result array
        $result_array['logs'] = $logArray;
        $result_array['logs_pagination'] = [
            'total' => $logs->total(),
            'per_page' => $logs->perPage(),
            'current_page' => $logs->currentPage(),
            'last_page' => $logs->lastPage(),
            'next_page_url' => $logs->nextPageUrl(),
            'prev_page_url' => $logs->previousPageUrl()
        ];

        // Process chart data
        // Process chart data by colonies (HMC - I and HMC - II)
        $chartData = [
            'hmci' => [],
            'hmcii' => [],
        ];

        $selectedMonth = $month;  // Extracted from $filterType earlier
        $selectedYear = $year;    // Dynamically set based on month comparison

        // Loop through the last 6 months including the selected one
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->subMonths($i);
            $chartMonth = $date->month;
            $chartYear = $date->year;
            $monthLabel = $date->format('M Y'); // Example: "Nov 2024"

            // Fetch data for HMC - I
            $totalMWReadings = MeterReading::whereHas('house', function ($query) {
                $query->where('colony', 'HMC - I');
            })
                ->whereYear('created_at', $chartYear)
                ->whereMonth('created_at', $chartMonth)
                ->count();

            $processedMW = MeterReading::whereHas('house', function ($query) {
                $query->where('colony', 'HMC - I');
            })
                ->whereYear('created_at', $chartYear)
                ->whereMonth('created_at', $chartMonth)
                ->where('status', 1)
                ->count();

            $syncedMW = MeterReading::whereHas('house', function ($query) {
                $query->where('colony', 'HMC - I');
            })
                ->whereYear('created_at', $chartYear)
                ->whereMonth('created_at', $chartMonth)
                ->where('synced', 1)
                ->count();

            $chartData['hmci'][] = [
                'month' => $monthLabel,
                'total_readings' => $totalMWReadings,
                'processed' => $processedMW,
                'synced' => $syncedMW,
            ];

            // Fetch data for HMC - II
            $totalFWReadings = MeterReading::whereHas('house', function ($query) {
                $query->where('colony', 'HMC - II');
            })
                ->whereYear('created_at', $chartYear)
                ->whereMonth('created_at', $chartMonth)
                ->count();

            $processedFW = MeterReading::whereHas('house', function ($query) {
                $query->where('colony', 'HMC - II');
            })
                ->whereYear('created_at', $chartYear)
                ->whereMonth('created_at', $chartMonth)
                ->where('status', 1)
                ->count();

            $syncedFW = MeterReading::whereHas('house', function ($query) {
                $query->where('colony', 'HMC - II');
            })
                ->whereYear('created_at', $chartYear)
                ->whereMonth('created_at', $chartMonth)
                ->where('synced', 1)
                ->count();

            $chartData['hmcii'][] = [
                'month' => $monthLabel,
                'total_readings' => $totalFWReadings,
                'processed' => $processedFW,
                'synced' => $syncedFW,
            ];
        }


        $result_array = [
            'totalMWHouses' => $totalMWHouses,
            'totalFWHouses' => $totalFWHouses,
            'totalHouses' => $totalHousesCount,
            'totalMWReadings' => $totalMWReadings,
            'totalFWReadings' => $totalFWReadings,
            'totalReadings' => $totalReadings,
            'meterReadings' => $meterReadingArray,
            'logs' => $logArray,
            'logs_pagination' => [  // Add pagination info here
                'total' => $logs->total(),
                'per_page' => $logs->perPage(),
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'next_page_url' => $logs->nextPageUrl(),
                'prev_page_url' => $logs->previousPageUrl()
            ],
            'chartData' => $chartData,
        ];

        return response()->json($result_array);
    }


    public function deleteLogs(Request $request, $id)
    {

        $log = LogEntry::find($id);
        if ($log) {
            $log->delete();
            return response()->json(['message' => 'Log deleted successfully']);
        } else {
            return response()->json(['error' => 'Log not found'], 404);
        }
    }
}
