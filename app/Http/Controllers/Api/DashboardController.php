<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FillingMaster;
use App\Models\VehicleMaster;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Get distributor_id from authenticated user
     */
    private function getDistributorId(Request $request)
    {
        $user = $request->user();

        // If user is distributor, return their ID
        if ($user->type === 'distributor') {
            return $user->id;
        }

        // If user is sales or distributor_employee, return their distributor_id
        if (in_array($user->type, ['sales', 'distributor_employee']) && $user->distributor_id) {
            return $user->distributor_id;
        }

        return null;
    }

    /**
     * Get dashboard statistics for a specific date
     * Includes: registered vehicles, total filling amount, filling count
     */
    public function dashboard(Request $request)
    {
        try {
            Log::info('Dashboard - Request initiated', [
                'user_id' => auth()->id(),
                'request_data' => $request->all()
            ]);

            // Validate request parameters
            $validated = $request->validate([
                'date' => 'nullable|date_format:d-m-Y',
            ]);

            // Get authenticated user
            $user = $request->user();
            $userId = $user->id;

            // Get distributor_id
            $distributorId = $this->getDistributorId($request);

            // Use provided date or current date
            $queryDate = $validated['date']
                ? Carbon::createFromFormat('d-m-Y', $validated['date'])->format('Y-m-d')
                : Carbon::now()->format('Y-m-d');

            Log::debug('Dashboard - Query date', [
                'query_date' => $queryDate,
                'provided_date' => $validated['date'] ?? 'Current date'
            ]);

            // 1. GET REGISTERED VEHICLES FOR THIS DATE
            $registeredVehicles = VehicleMaster::where('status', 0)
                ->where('distributor_id', $distributorId)
                ->whereDate('created_at', $queryDate)
                ->with('vehicle_type')
                ->get();

            $registeredVehiclesCount = $registeredVehicles->count();

            $registeredVehiclesList = $registeredVehicles->map(function ($vehicle) {
                return [
                    'id' => $vehicle->id,
                    'vehicle_no' => $vehicle->vehicle_no,
                    'vehicle_type' => $vehicle->vehicle_type ? $vehicle->vehicle_type->name : 'N/A',
                    'name' => $vehicle->name,
                    'mobile_number' => $vehicle->mobile_number,
                    'created_at' => Carbon::parse($vehicle->created_at)->format('d-m-Y H:i:s'),
                ];
            });

            // 2. GET FILLING STATISTICS FOR THIS DATE
            $fillingQuery = FillingMaster::where('status', 0)
                ->where('distributor_id', $distributorId)
                ->whereDate('date', $queryDate);

            $fillingCount = $fillingQuery->count();
            $totalFillingAmount = $fillingQuery->sum('amount');

            // Get detailed filling records for this date
            $fillingRecords = FillingMaster::with(['vehicle.vehicle_type', 'vehicle.qr'])
                ->where('status', 0)
                ->where('distributor_id', $distributorId)
                ->whereDate('date', $queryDate)
                ->orderBy('id', 'DESC')
                ->get();

            $fillingList = $fillingRecords->map(function ($filling) {
                return [
                    'id' => $filling->id,
                    'vehicle_no' => $filling->vehicle ? $filling->vehicle->vehicle_no : 'N/A',
                    'vehicle_type' => $filling->vehicle && $filling->vehicle->vehicle_type
                        ? $filling->vehicle->vehicle_type->name
                        : 'N/A',
                    'driver_name' => $filling->vehicle ? $filling->vehicle->name : 'N/A',
                    'qr_no' => $filling->vehicle && $filling->vehicle->qr ? $filling->vehicle->qr->qr_no : 'N/A',
                    'amount' => number_format($filling->amount, 2),
                    'fill_date' => Carbon::parse($filling->date)->format('d-m-Y'),
                    'fill_time' => Carbon::parse($filling->created_at)->format('H:i:s'),
                ];
            });

            Log::info('Dashboard - Success', [
                'user_id' => $userId,
                'query_date' => $queryDate,
                'registered_vehicles_count' => $registeredVehiclesCount,
                'filling_count' => $fillingCount,
                'total_filling_amount' => $totalFillingAmount
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Dashboard data retrieved successfully',
                'data' => [
                    'date' => Carbon::createFromFormat('Y-m-d', $queryDate)->format('d-m-Y'),
                    'summary' => [
                        'registered_vehicles_count' => $registeredVehiclesCount,
                        'filling_count' => $fillingCount,
                        'total_filling_amount' => number_format($totalFillingAmount ?? 0, 2),
                        'average_filling_amount' => $fillingCount > 0 
                            ? number_format(($totalFillingAmount / $fillingCount), 2)
                            : '0.00',
                    ],
                    'registered_vehicles' => [
                        'count' => $registeredVehiclesCount,
                        'list' => $registeredVehiclesList
                    ],
                    'fillings' => [
                        'count' => $fillingCount,
                        'total_amount' => number_format($totalFillingAmount ?? 0, 2),
                        'list' => $fillingList
                    ]
                ]
            ], 200);

        } catch (ValidationException $e) {
            Log::error('Dashboard - Validation error', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Dashboard - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve dashboard data',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
