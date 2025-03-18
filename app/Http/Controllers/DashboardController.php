<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MeterReading;
use App\Models\House;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(){
        $result_array = array();
        $meterReadingArray = array();
    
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
        ];
    
        return response()->json($result_array);
    }
    
    
}
