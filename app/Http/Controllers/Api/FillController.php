<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FillingMaster;
use App\Models\VehicleMaster;
use App\Models\QrMaster;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class FillController extends Controller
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
     * Get vehicle details by QR code with last filling information
     */
    public function get_vehicle_by_qr(Request $request)
    {
        try {
            Log::info('Get Vehicle By QR - Request initiated', [
                'qr_no' => $request->qr_no,
                'user_id' => auth()->id()
            ]);

            $validated = $request->validate([
                'qr_no' => 'required|string'
            ]);

            // First check if QR exists in qr_master
            $qrMaster = QrMaster::where('qr_no', $validated['qr_no'])->first();

            if (!$qrMaster) {
                Log::warning('Get Vehicle By QR - QR code not found', [
                    'qr_no' => $validated['qr_no']
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'QR code not found in the system'
                ], 404);
            }

            // Check if QR is assigned to any vehicle
            if ($qrMaster->status == 0) {
                Log::warning('Get Vehicle By QR - QR code not assigned', [
                    'qr_no' => $validated['qr_no'],
                    'qr_id' => $qrMaster->id
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'QR code is not assigned to any vehicle'
                ], 404);
            }

            // Get vehicle by qr_id
            $vehicle = VehicleMaster::with(['vehicle_type', 'user'])
                ->where('qr_id', $qrMaster->id)
                ->where('status', 0)
                ->first();

            if (!$vehicle) {
                Log::warning('Get Vehicle By QR - Vehicle not found or inactive', [
                    'qr_no' => $validated['qr_no'],
                    'qr_id' => $qrMaster->id
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Vehicle not found or inactive'
                ], 404);
            }

            // Get last filling record for this vehicle
            $lastFilling = FillingMaster::where('vehicle_id', $vehicle->id)
                ->where('status', 0)
                ->orderBy('date', 'DESC')
                ->orderBy('id', 'DESC')
                ->first();

            $vehicleData = [
                'id' => $vehicle->id,
                'vehicle_type_id' => $vehicle->vehicle_type_id,
                'vehicle_type' => $vehicle->vehicle_type ? $vehicle->vehicle_type->name : 'N/A',
                'vehicle_no' => $vehicle->vehicle_no,
                'qr_id' => $vehicle->qr_id,
                'qr_no' => $qrMaster->qr_no,
                'user_id' => $vehicle->user_id,
                'name' => $vehicle->user ? $vehicle->user->name : 'N/A',
                'mobile_number' => $vehicle->user ? $vehicle->user->mobile_number : 'N/A',
                'last_filling_date' => $lastFilling ? Carbon::parse($lastFilling->date)->format('d-m-Y') : null,
                'last_filling_amount' => $lastFilling ? number_format($lastFilling->amount, 2) : null,
                'last_filling_id' => $lastFilling ? $lastFilling->id : null,
            ];

            Log::info('Get Vehicle By QR - Success', [
                'qr_no' => $validated['qr_no'],
                'vehicle_id' => $vehicle->id,
                'vehicle_no' => $vehicle->vehicle_no,
                'has_last_filling' => !is_null($lastFilling)
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Vehicle retrieved successfully',
                'data' => $vehicleData
            ], 200);
        } catch (ValidationException $e) {
            Log::error('Get Vehicle By QR - Validation error', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Get Vehicle By QR - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve vehicle',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function index(Request $request)
    {
        try {
            Log::info('Filling Index - Request initiated', [
                'user_id' => auth()->id(),
                'filters' => $request->only(['from_date', 'to_date', 'vehicle_type_id', 'vehicle_no']),
                'pagination' => $request->only(['page', 'per_page'])
            ]);

            // Validate request parameters
            $request->validate([
                'from_date' => 'nullable|date_format:d-m-Y',
                'to_date' => 'nullable|date_format:d-m-Y',
                'page' => 'nullable|integer|min:1',
                'per_page' => 'nullable|integer|min:1|max:100',
                'vehicle_type_id' => 'nullable|integer|exists:vehicle_type_master,id',
                'vehicle_no' => 'nullable|string'
            ]);

            // Get authenticated user
            $user = $request->user();
            $distributorId = $user->id;
            $perPage = $request->per_page ?? 15;

            // Build query
            $query = FillingMaster::with(['distributor', 'vehicle.vehicle_type', 'vehicle.user', 'vehicle.qr'])
                ->where('status', 0)
                ->where('distributor_id', $distributorId);

            // Filter by date range
            if ($request->from_date && $request->to_date) {
                $fromDate = Carbon::createFromFormat('d-m-Y', $request->from_date)->format('Y-m-d');
                $toDate = Carbon::createFromFormat('d-m-Y', $request->to_date)->format('Y-m-d');

                $query->whereDate('date', '>=', $fromDate)
                    ->whereDate('date', '<=', $toDate);

                Log::debug('Filling Index - Date filter applied', [
                    'from_date' => $fromDate,
                    'to_date' => $toDate
                ]);
            }

            // Filter by vehicle number (optional)
            if ($request->vehicle_no) {
                $query->whereHas('vehicle', function ($q) use ($request) {
                    $q->where('vehicle_no', 'LIKE', '%' . strtoupper($request->vehicle_no) . '%');
                });
                Log::debug('Filling Index - Vehicle number filter applied', [
                    'vehicle_no' => $request->vehicle_no
                ]);
            }

            // Filter by vehicle type (optional)
            if ($request->vehicle_type_id) {
                $query->whereHas('vehicle', function ($q) use ($request) {
                    $q->where('vehicle_type_id', $request->vehicle_type_id);
                });
                Log::debug('Filling Index - Vehicle type filter applied', [
                    'vehicle_type_id' => $request->vehicle_type_id
                ]);
            }

            // Order and paginate
            $fillings = $query->orderBy('date', 'DESC')
                ->orderBy('id', 'DESC')
                ->paginate($perPage);

            // Format the response data
            $fillingList = $fillings->getCollection()->map(function ($filling) {
                return [
                    'id' => $filling->id,
                    'fill_date' => Carbon::parse($filling->date)->format('d-m-Y'),
                    'vehicle_id' => $filling->vehicle_id,
                    'vehicle_no' => $filling->vehicle ? $filling->vehicle->vehicle_no : 'N/A',
                    'vehicle_type_id' => $filling->vehicle ? $filling->vehicle->vehicle_type_id : null,
                    'vehicle_type' => $filling->vehicle && $filling->vehicle->vehicle_type
                        ? $filling->vehicle->vehicle_type->name
                        : 'N/A',
                    'name' => $filling->vehicle && $filling->vehicle->user ? $filling->vehicle->user->name : 'N/A',
                    'mobile_number' => $filling->vehicle && $filling->vehicle->user ? $filling->vehicle->user->mobile_number : 'N/A',
                    'qr_no' => $filling->vehicle && $filling->vehicle->qr ? $filling->vehicle->qr->qr_no : 'N/A',
                    'amount' => number_format($filling->amount, 2),
                    'distributor_name' => $filling->distributor ? $filling->distributor->name : 'N/A',
                ];
            });

            Log::info('Filling Index - Success', [
                'total_records' => $fillings->total(),
                'current_page' => $fillings->currentPage(),
                'per_page' => $fillings->perPage()
            ]);

            return response()->json([
                'success' => true,
                'data' => $fillingList,
                'pagination' => [
                    'current_page' => $fillings->currentPage(),
                    'per_page' => $fillings->perPage(),
                    'total' => $fillings->total(),
                    'last_page' => $fillings->lastPage()
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Filling Index - Validation error', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Filling Index - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve filling records',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created filling record
     */
    public function store(Request $request)
    {
        try {
            Log::info('Filling Store - Request initiated', [
                'user_id' => auth()->id(),
                'request_data' => $request->all()
            ]);

            $validated = $request->validate([
                'qr_no' => 'required|string|exists:qr_master,qr_no',
                'amount' => 'required|numeric|min:0',
            ], [
                'qr_no.exists' => 'Invalid QR code. QR not found in system',
            ]);

            // Get QR master
            $qrMaster = QrMaster::where('qr_no', $validated['qr_no'])->first();

            if (!$qrMaster || $qrMaster->status == 0) {
                Log::warning('Filling Store - QR code not assigned', [
                    'qr_no' => $validated['qr_no']
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'QR code is not assigned to any vehicle'
                ], 404);
            }

            // Get vehicle by qr_id
            $vehicle = VehicleMaster::where('qr_id', $qrMaster->id)
                ->where('status', 0)
                ->first();

            if (!$vehicle) {
                Log::warning('Filling Store - Vehicle not found', [
                    'qr_no' => $validated['qr_no'],
                    'qr_id' => $qrMaster->id
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Vehicle not found or inactive'
                ], 404);
            }

            // Check if user is authenticated
            if (!auth()->check()) {
                Log::error('Filling Store - User not authenticated');
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Get distributor_id
            $distributorId = $this->getDistributorId($request);

            // Use current date
            $currentDate = Carbon::now()->format('Y-m-d');

            $filling = FillingMaster::create([
                'distributor_id' => $distributorId,
                'user_id' => $vehicle->user_id,
                'vehicle_id' => $vehicle->id,
                'date' => $currentDate,
                'amount' => $validated['amount'],
                'created_by' => auth()->id(),
                'created_at' => now(),
                'status' => 0,
            ]);

            $filling->load(['distributor', 'vehicle.vehicle_type', 'vehicle.user', 'vehicle.qr']);

            Log::info('Filling Store - Success', [
                'filling_id' => $filling->id,
                'vehicle_id' => $vehicle->id,
                'vehicle_no' => $vehicle->vehicle_no,
                'amount' => $validated['amount'],
                'date' => $currentDate,
                'distributor_id' => $distributorId,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Filling record created successfully',
                'data' => [
                    'id' => $filling->id,
                    'fill_date' => Carbon::parse($filling->date)->format('d-m-Y'),
                    'vehicle_id' => $filling->vehicle_id,
                    'vehicle_no' => $filling->vehicle ? $filling->vehicle->vehicle_no : 'N/A',
                    'vehicle_type' => $filling->vehicle && $filling->vehicle->vehicle_type
                        ? $filling->vehicle->vehicle_type->name
                        : 'N/A',
                    'name' => $filling->vehicle && $filling->vehicle->user ? $filling->vehicle->user->name : 'N/A',
                    'mobile_number' => $filling->vehicle && $filling->vehicle->user ? $filling->vehicle->user->mobile_number : 'N/A',
                    'qr_no' => $filling->vehicle && $filling->vehicle->qr ? $filling->vehicle->qr->qr_no : 'N/A',
                    'amount' => number_format($filling->amount, 2),
                    'distributor_name' => $filling->distributor ? $filling->distributor->name : 'N/A',
                ]
            ], 201);
        } catch (ValidationException $e) {
            Log::error('Filling Store - Validation error', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Filling Store - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all(),
                'user_id' => auth()->id()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create filling record',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified filling record
     */
    public function details($id)
    {
        try {
            Log::info('Filling Details - Request initiated', [
                'filling_id' => $id,
                'user_id' => auth()->id()
            ]);

            $filling = FillingMaster::with(['distributor', 'vehicle.vehicle_type', 'vehicle.user', 'vehicle.qr'])->find($id);

            if (!$filling) {
                Log::warning('Filling Details - Record not found', [
                    'filling_id' => $id
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Filling record not found'
                ], 404);
            }

            Log::info('Filling Details - Success', [
                'filling_id' => $id,
                'vehicle_id' => $filling->vehicle_id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Filling record retrieved successfully',
                'data' => [
                    'id' => $filling->id,
                    'fill_date' => Carbon::parse($filling->date)->format('d-m-Y'),
                    'vehicle_id' => $filling->vehicle_id,
                    'vehicle_no' => $filling->vehicle ? $filling->vehicle->vehicle_no : 'N/A',
                    'vehicle_type' => $filling->vehicle && $filling->vehicle->vehicle_type
                        ? $filling->vehicle->vehicle_type->name
                        : 'N/A',
                    'name' => $filling->vehicle && $filling->vehicle->user ? $filling->vehicle->user->name : 'N/A',
                    'mobile_number' => $filling->vehicle && $filling->vehicle->user ? $filling->vehicle->user->mobile_number : 'N/A',
                    'qr_no' => $filling->vehicle && $filling->vehicle->qr ? $filling->vehicle->qr->qr_no : 'N/A',
                    'amount' => number_format($filling->amount, 2),
                    'distributor_name' => $filling->distributor ? $filling->distributor->name : 'N/A',
                ]
            ], 200);
        } catch (\Exception $e) {
            Log::error('Filling Details - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'filling_id' => $id
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve filling record',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified filling record
     */
    public function update(Request $request)
    {
        try {
            Log::info('Filling Update - Request initiated', [
                'user_id' => auth()->id(),
                'request_data' => $request->all()
            ]);

            $validated = $request->validate([
                'id' => 'required|integer|exists:filling_master,id',
                'amount' => 'required|numeric|min:0',
            ], [
                'id.exists' => 'Filling record not found',
            ]);

            $filling = FillingMaster::find($validated['id']);

            if (!$filling) {
                Log::warning('Filling Update - Record not found', [
                    'filling_id' => $validated['id']
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Filling record not found'
                ], 404);
            }

            $oldAmount = $filling->amount;
            $oldDate = $filling->date;

            // Use current date for update
            $currentDate = Carbon::now()->format('Y-m-d');

            $filling->update([
                'date' => $currentDate,
                'amount' => $validated['amount'],
            ]);

            $filling->load(['distributor', 'vehicle.vehicle_type', 'vehicle.user', 'vehicle.qr']);

            Log::info('Filling Update - Success', [
                'filling_id' => $filling->id,
                'vehicle_id' => $filling->vehicle_id,
                'old_amount' => $oldAmount,
                'new_amount' => $validated['amount'],
                'old_date' => $oldDate,
                'new_date' => $currentDate,
                'updated_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Filling record updated successfully',
                'data' => [
                    'id' => $filling->id,
                    'fill_date' => Carbon::parse($filling->date)->format('d-m-Y'),
                    'vehicle_id' => $filling->vehicle_id,
                    'vehicle_no' => $filling->vehicle ? $filling->vehicle->vehicle_no : 'N/A',
                    'vehicle_type' => $filling->vehicle && $filling->vehicle->vehicle_type
                        ? $filling->vehicle->vehicle_type->name
                        : 'N/A',
                    'name' => $filling->vehicle && $filling->vehicle->user ? $filling->vehicle->user->name : 'N/A',
                    'mobile_number' => $filling->vehicle && $filling->vehicle->user ? $filling->vehicle->user->mobile_number : 'N/A',
                    'qr_no' => $filling->vehicle && $filling->vehicle->qr ? $filling->vehicle->qr->qr_no : 'N/A',
                    'amount' => number_format($filling->amount, 2),
                    'distributor_name' => $filling->distributor ? $filling->distributor->name : 'N/A',
                ]
            ], 200);
        } catch (ValidationException $e) {
            Log::error('Filling Update - Validation error', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Filling Update - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update filling record',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified filling record
     */
    public function delete(Request $request)
    {
        try {
            Log::info('Filling Delete - Request initiated', [
                'user_id' => auth()->id(),
                'request_data' => $request->all()
            ]);

            $validated = $request->validate([
                'id' => 'required|integer|exists:filling_master,id'
            ]);

            $filling = FillingMaster::find($validated['id']);

            if (!$filling) {
                Log::warning('Filling Delete - Record not found', [
                    'filling_id' => $validated['id']
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Filling record not found'
                ], 404);
            }

            $fillingData = [
                'id' => $filling->id,
                'vehicle_id' => $filling->vehicle_id,
                'amount' => $filling->amount,
                'date' => $filling->date
            ];

            $filling->delete();

            Log::info('Filling Delete - Success', [
                'deleted_filling' => $fillingData,
                'deleted_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Filling record deleted successfully'
            ], 200);
        } catch (ValidationException $e) {
            Log::error('Filling Delete - Validation error', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Filling Delete - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete filling record',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get filling history for a specific vehicle (customer endpoint)
     */
    public function customer_vehicle_history(Request $request)
    {
        try {
            Log::info('Customer Vehicle History - Request initiated', [
                'user_id' => auth()->id(),
                'vehicle_id' => $request->vehicle_id,
                'filters' => $request->only(['from_date', 'to_date']),
                'pagination' => $request->only(['page', 'per_page'])
            ]);

            // Validate request
            $request->validate([
                'vehicle_id' => 'required|integer|exists:vehicle_master,id',
                'from_date' => 'nullable|date_format:d-m-Y',
                'to_date' => 'nullable|date_format:d-m-Y',
                'page' => 'nullable|integer|min:1',
                'per_page' => 'nullable|integer|min:1|max:100',
            ]);

            // Get authenticated customer
            $user = $request->user();

            // Verify user is a customer
            if ($user->type !== 'customer') {
                Log::warning('Customer Vehicle History - Non-customer access attempt', [
                    'user_id' => $user->id,
                    'user_type' => $user->type
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'This endpoint is only for customers'
                ], 403);
            }

            // Get vehicle and verify ownership
            $vehicle = VehicleMaster::find($request->vehicle_id);

            if (!$vehicle || $vehicle->user_id != $user->id) {
                Log::warning('Customer Vehicle History - Unauthorized vehicle access', [
                    'user_id' => $user->id,
                    'vehicle_id' => $request->vehicle_id,
                    'vehicle_user_id' => $vehicle ? $vehicle->user_id : null
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Vehicle not found or you do not have access to this vehicle'
                ], 403);
            }

            $perPage = $request->per_page ?? 15;

            // Build query
            $query = FillingMaster::with(['distributor', 'vehicle.vehicle_type'])
                ->where('vehicle_id', $request->vehicle_id)
                ->where('status', 0);

            // Filter by date range if provided
            if ($request->from_date && $request->to_date) {
                $fromDate = \Carbon\Carbon::createFromFormat('d-m-Y', $request->from_date)->format('Y-m-d');
                $toDate = \Carbon\Carbon::createFromFormat('d-m-Y', $request->to_date)->format('Y-m-d');

                $query->whereDate('date', '>=', $fromDate)
                    ->whereDate('date', '<=', $toDate);

                Log::debug('Customer Vehicle History - Date filter applied', [
                    'from_date' => $fromDate,
                    'to_date' => $toDate
                ]);
            }

            // Order and paginate
            $fillings = $query->orderBy('date', 'DESC')
                ->orderBy('id', 'DESC')
                ->paginate($perPage);

            // Format response
            $fillingList = $fillings->getCollection()->map(function ($filling) {
                return [
                    'id' => $filling->id,
                    'fill_date' => \Carbon\Carbon::parse($filling->date)->format('d-m-Y'),
                    'amount' => number_format($filling->amount, 2),
                    'distributor_name' => $filling->distributor ? $filling->distributor->name : 'N/A',
                    'vehicle_no' => $filling->vehicle ? $filling->vehicle->vehicle_no : 'N/A',
                    'vehicle_type' => $filling->vehicle && $filling->vehicle->vehicle_type
                        ? $filling->vehicle->vehicle_type->name
                        : 'N/A',
                ];
            });

            Log::info('Customer Vehicle History - Success', [
                'user_id' => $user->id,
                'vehicle_id' => $request->vehicle_id,
                'total_records' => $fillings->total(),
                'current_page' => $fillings->currentPage()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Filling history retrieved successfully',
                'vehicle' => [
                    'id' => $vehicle->id,
                    'vehicle_no' => $vehicle->vehicle_no,
                    'vehicle_type' => $vehicle->vehicle_type ? $vehicle->vehicle_type->name : 'N/A',
                ],
                'data' => $fillingList,
                'pagination' => [
                    'current_page' => $fillings->currentPage(),
                    'per_page' => $fillings->perPage(),
                    'total' => $fillings->total(),
                    'last_page' => $fillings->lastPage()
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Customer Vehicle History - Validation error', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Customer Vehicle History - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
                'vehicle_id' => $request->vehicle_id
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve filling history',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
