<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\VehicleMaster;
use App\Models\User;
//use App\Models\FillingMaster;

class DashboardController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    protected $isSuperAdmin;

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        try {
            $user = auth()->id();

            Log::info('DashboardController: Dashboard accessed', [
                'user_id' => $user,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'timestamp' => now()->toDateTimeString()
            ]);

            // Get dashboard statistics
          //  $statistics = $this->getDashboardStatistics();

            Log::debug('DashboardController: Statistics loaded', [
                'user_id' => $user
              //  'statistics' => $statistics
            ]);

            //return view('dashboard.index', compact('statistics'));
            return view('dashboard.index');

        } catch (\Exception $e) {
            Log::error('DashboardController: Dashboard load failed', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id() ?? null,
                'ip_address' => request()->ip()
            ]);

            // Return error view or redirect
            return redirect()->back()->with('error', 'Unable to load dashboard. Please try again.');
        }
    }

    /**
     * Get dashboard statistics -old
     */
    private function getDashboardStatistics()
    {
        $today = now()->format('Y-m-d');

        // Total registered vehicles
        $totalVehicles = VehicleMaster::where('status', 0)->count();

   

        
    
        return [
            'total_vehicles' => $totalVehicles
        ];
    }

    /**
     * Get monthly chart data for current year
     */
    public function getMonthlyChartData(Request $request)
    {
        try {
            $year = $request->get('year', now()->year);

            Log::info('DashboardController: Monthly chart data requested', [
                'year' => $year,
                'user_id' => auth()->id()
            ]);

            $monthlyData = VehicleMaster::select(
                DB::raw('MONTH(date) as month'),
                DB::raw('SUM(amount) as total_amount')
            )
                ->whereYear('date', $year)
                ->where('status', 0)
                ->groupBy(DB::raw('MONTH(date)'))
                ->orderBy(DB::raw('MONTH(date)'))
                ->get();

            // Initialize all months with zero
            $chartData = [];
            for ($i = 1; $i <= 12; $i++) {
                $chartData[$i] = 0;
            }

            // Fill in actual data
            foreach ($monthlyData as $data) {
                $chartData[$data->month] = (float) $data->total_amount;
            }

            // Convert to array format for chart
            $result = [
                'months' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                'amounts' => array_values($chartData)
            ];

            Log::debug('DashboardController: Monthly chart data generated', [
                'year' => $year,
                'data' => $result
            ]);

            return response()->json([
                'success' => true,
                'data' => $result
            ]);
        } catch (\Exception $e) {
            Log::error('DashboardController: Chart data generation failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load chart data'
            ], 500);
        }
    }

    public function getDailyChartData(Request $request)
    {
        try {
            $year = $request->get('year', now()->year);
            $month = $request->get('month', now()->month);

            Log::info('DashboardController: Daily chart data requested', [
                'year' => $year,
                'month' => $month,
                'user_id' => auth()->id()
            ]);

            // Get number of days in month
            $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);

            // Initialize all days with zero
            $chartData = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $chartData[$d] = 0;
            }

            // Query data grouped by day
            $dailyData = FillingMaster::select(
                DB::raw('DAY(date) as day'),
                DB::raw('SUM(amount) as total_amount')
            )
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->where('status', 0)
                ->groupBy(DB::raw('DAY(date)'))
                ->orderBy(DB::raw('DAY(date)'))
                ->get();

            foreach ($dailyData as $data) {
                $chartData[$data->day] = (float) $data->total_amount;
            }

            // Format labels like '1', '2', …, '31'
            $result = [
                'days' => array_map('strval', array_keys($chartData)),
                'amounts' => array_values($chartData),
            ];

            Log::debug('DashboardController: Daily chart data generated', [
                'year' => $year,
                'month' => $month,
                'data' => $result
            ]);

            return response()->json([
                'success' => true,
                'data' => $result
            ]);
        } catch (\Exception $e) {
            Log::error('DashboardController: Daily chart data generation failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to load daily chart data'
            ], 500);
        }
    }
}
