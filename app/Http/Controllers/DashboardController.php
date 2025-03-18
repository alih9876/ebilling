<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MeterReading;
use App\Models\House;
use App\Models\LogEntry;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $result_array = array();
        $meterReadingArray = array();
        $logArray = [];
        // Count houses based on colony
        $totalMWHouses = House::where('colony', 'HMC - I')->count();
        $totalFWHouses = House::where('colony', 'HMC - II')->count();
        $totalHousesCount = $totalMWHouses + $totalFWHouses;

        // Count meter readings based on colony
        $meterReadingsByColony = MeterReading::select('houses.colony', DB::raw('count(meter_readings.id) as total_readings'))
            ->join('houses', 'houses.id', '=', 'meter_readings.house_id')
            ->groupBy('houses.colony')
            ->get();

        // Extract the counts for each colony
        $totalMWReadings = $meterReadingsByColony->where('colony', 'HMC - I')->first()->total_readings ?? 0;
        $totalFWReadings = $meterReadingsByColony->where('colony', 'HMC - II')->first()->total_readings ?? 0;
        $totalReadings = $totalMWReadings + $totalFWReadings;

        // Count readings for the current month
        $currentMonthReadingsCount = MeterReading::where('month', Carbon::now()->month)
            ->where('year', Carbon::now()->year)
            ->count();

        // Remaining readings (not from the current month)
        $remainingReadingsCount = MeterReading::where(function ($query) {
            $query->where('month', '!=', Carbon::now()->month)
                ->orWhere('year', '!=', Carbon::now()->year);
        })
            ->count();

        // Fetch latest readings
        $readingRecords = MeterReading::orderBy('id', 'DESC')->get();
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
                    'Current_OCR_Reading' => round((double)$value->ocr_reading),
                    "synced_on" => $syncedOn
                ];
            }
        }

        // Fetch latest logs
        $logs = LogEntry::orderBy('id', 'DESC')->get();
        if (!$logs->isEmpty()) {
            foreach ($logs as $log) {
                $logArray[] = [
                    'id' => $log->id,
                    'job_name' => $log->job_name,
                    'response' => $log->response,
                    'status' => $log->status,
                ];
            }
        }

        // ProcessingChart Data

        $monthPairs = ['Jan-Feb', 'Mar-Apr', 'May-Jun', 'Jul-Aug', 'Sep-Oct', 'Nov-Dec'];
        $chartData = [];

        foreach ($monthPairs as $pair) {
            [$month1, $month2] = explode('-', $pair);

            // Count records where status = 1
            $processed = MeterReading::whereIn(DB::raw('MONTH(created_at)'), [date('m', strtotime($month1)), date('m', strtotime($month2))])
                ->where('status', 1)
                ->count();

            // Count records where status = 0
            $pending = MeterReading::whereIn(DB::raw('MONTH(created_at)'), [date('m', strtotime($month1)), date('m', strtotime($month2))])
                ->where('status', 0)
                ->count();

            // Count records where synced = 1
            $synced = MeterReading::whereIn(DB::raw('MONTH(created_at)'), [date('m', strtotime($month1)), date('m', strtotime($month2))])
                ->where('synced', 1)
                ->count();

            $chartData[] = [
                'month_pair' => $pair,
                'processed' => $processed,
                'pending' => $pending,
                'synced' => $synced,
            ];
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
            'chartData' => $chartData,
        ];

        return response()->json($result_array);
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
                'Current_OCR_Reading' => round($value->ocr_reading),
                "synced_on" => $syncedOn
            ];
        }

        // Filter logs based on the selected month and year from `created_at`
        $logs = LogEntry::whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->orderBy('id', 'DESC')
            ->get();

        // Format logs
        foreach ($logs as $log) {
            $logArray[] = [
                'id' => $log->id,
                'job_name' => $log->job_name,
                'response' => $log->response,
                'status' => $log->status,
            ];
        }

        // Process chart data
        $monthPairs = ['Jan-Feb', 'Mar-Apr', 'May-Jun', 'Jul-Aug', 'Sep-Oct', 'Nov-Dec'];
        $chartData = [];
        
        foreach ($monthPairs as $pair) {
            [$month1, $month2] = explode('-', $pair);

            // Count records where status = 1
            $processed = MeterReading::whereIn(DB::raw('MONTH(created_at)'), [date('m', strtotime($month1)), date('m', strtotime($month2))])
                ->where('status', 1)
                ->count();

            // Count records where status = 0
            $pending = MeterReading::whereIn(DB::raw('MONTH(created_at)'), [date('m', strtotime($month1)), date('m', strtotime($month2))])
                ->where('status', 0)
                ->count();

            // Count records where synced = 1
            $synced = MeterReading::whereIn(DB::raw('MONTH(created_at)'), [date('m', strtotime($month1)), date('m', strtotime($month2))])
                ->where('synced', 1)
                ->count();

            $chartData[] = [
                'month_pair' => $pair,
                'processed' => $processed,
                'pending' => $pending,
                'synced' => $synced,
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
            'chartData' => $chartData,
        ];

        return response()->json($result_array);
    }


public function deleteLogs(Request $request , $id)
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
