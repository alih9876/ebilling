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
        $totalHousesCount = House::count();
    
        $currentMonthReadingsCount = MeterReading::where('month', Carbon::now()->month)
            ->where('year', Carbon::now()->year)
            ->count();
    
        $remainingReadingsCount = MeterReading::where(function ($query) {
                $query->where('month', '!=', Carbon::now()->month)
                      ->orWhere('year', '!=', Carbon::now()->year);
            })
            ->count();
    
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
                    'Current_OCR_Reading' => round($value->ocr_reading),
                    "synced_on" => $syncedOn
                ];
            }
        }
    
        $result_array = [
            'totalHouses' => $totalHousesCount,
            'totalMeterReadingsCurrentMonth' => $currentMonthReadingsCount,
            'totalRemainingMeterReadings' => $remainingReadingsCount,
            'meterReadings' => $meterReadingArray,
        ];
    
        return response()->json($result_array);
    }
    
}
