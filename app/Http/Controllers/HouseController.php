<?php

namespace App\Http\Controllers;

use App\Models\House;
use Illuminate\Http\Request;
use DB;
use Illuminate\Support\Facades\Log;
use App\Models\HouseSqlServer;

class HouseController extends Controller
{
	public function index()
	{
        // Fetch all houses from the SQL Server database
		// DB::enableQueryLog();
		$houses = HouseSqlServer::all();
		// Log::info(DB::getQueryLog());

		return response()->json([
			'data' => $houses,
		]);
	}
}
