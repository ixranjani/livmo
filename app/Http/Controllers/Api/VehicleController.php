<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VehicleMaster;
use App\Models\VehicleTypeMaster;
use App\Models\QrMaster;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class VehicleController extends Controller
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
     * Display a listing of vehicles with pagination only
     */
    public function index(Request $request)
    {
        try {
            Log::info('Vehicle Index - Request initiated', [
                'user_id' => auth()->id(),
                'user_type' => $request->user()->type,
                'pagination' => $request->only(['page', 'per_page'])
            ]);

            // Validate pagination parameters
            $request->validate([
                'page' => 'nullable|integer|min:1',
                'per_page' => 'nullable|integer|min:1|max:100',
            ]);

            // Get authenticated user
            $user = $request->user();
            $perPage = $request->per_page ?? 15;

            // Get distributor_id
            $distributorId = $this->getDistributorId($request);

            if (!$distributorId) {
                Log::error('Vehicle Index - No distributor ID found', [
                    'user_id' => $user->id,
                    'user_type' => $user->type
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Distributor information not found'
                ], 403);
            }

            // Get vehicles with pagination filtered by distributor_id
            $vehicles = VehicleMaster::with(['vehicle_type', 'qr', 'user'])
                ->where('status', 0)
                ->where('distributor_id', $distributorId)
                ->orderBy('id', 'DESC')
                ->paginate($perPage);

            // Format the response data
            $vehicleList = $vehicles->getCollection()->map(function ($vehicle) {
                return [
                    'id' => $vehicle->id,
                    'distributor_id' => $vehicle->distributor_id,
                    'vehicle_type_id' => $vehicle->vehicle_type_id,
                    'vehicle_type' => $vehicle->vehicle_type ? $vehicle->vehicle_type->name : 'N/A',
                    'vehicle_no' => $vehicle->vehicle_no,
                    'qr_id' => $vehicle->qr_id,
                    'qr_no' => $vehicle->qr ? $vehicle->qr->qr_no : 'N/A',
                    'user_id' => $vehicle->user_id,
                    'name' => $vehicle->user ? $vehicle->user->name : 'N/A',
                    'mobile_number' => $vehicle->user ? $vehicle->user->mobile_number : 'N/A',
                ];
            });

            Log::info('Vehicle Index - Success', [
                'distributor_id' => $distributorId,
                'total_records' => $vehicles->total(),
                'current_page' => $vehicles->currentPage(),
                'per_page' => $vehicles->perPage()
            ]);

            return response()->json([
                'success' => true,
                'data' => $vehicleList,
                'pagination' => [
                    'current_page' => $vehicles->currentPage(),
                    'per_page' => $vehicles->perPage(),
                    'total' => $vehicles->total(),
                    'last_page' => $vehicles->lastPage()
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Vehicle Index - Validation error', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Vehicle Index - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve vehicles',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created vehicle
     */
    public function store(Request $request)
    {
        try {
            Log::info('Vehicle Store - Request initiated', [
                'user_id' => auth()->id(),
                'user_type' => $request->user()->type,
                'request_data' => $request->all()
            ]);

            // Get distributor_id
            $distributorId = $this->getDistributorId($request);

            if (!$distributorId) {
                Log::error('Vehicle Store - No distributor ID found', [
                    'user_id' => auth()->id(),
                    'user_type' => $request->user()->type
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Distributor information not found'
                ], 403);
            }

            $validated = $request->validate([
                'vehicle_type_id' => 'required|exists:vehicle_type_master,id',
                'vehicle_no' => 'required|unique:vehicle_master,vehicle_no',
                'qr_no' => 'required|exists:qr_master,qr_no',
                'name' => 'required|string',
                'mobile_number' => 'required|digits:10',
            ], [
                'vehicle_no.unique' => 'This vehicle number is already registered',
                'qr_no.exists' => 'This QR code does not exist in the system',
                'vehicle_type_id.exists' => 'Invalid vehicle type selected',
                'mobile_number.digits' => 'Mobile number must be 10 digits',
            ]);

            // Check if QR code is available (status = 0)
            $qrMaster = QrMaster::where('qr_no', trim($validated['qr_no']))->first();

            if (!$qrMaster) {
                Log::warning('Vehicle Store - QR code not found', [
                    'qr_no' => $validated['qr_no']
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => ['qr_no' => ['QR code not found in the system']]
                ], 422);
            }

            if ($qrMaster->status != 0) {
                Log::warning('Vehicle Store - QR code already in use', [
                    'qr_no' => $validated['qr_no'],
                    'qr_id' => $qrMaster->id,
                    'qr_status' => $qrMaster->status
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => ['qr_no' => ['This QR code is already used for another vehicle']]
                ], 422);
            }

            DB::beginTransaction();

            // Check if user with mobile number already exists
            $customer = User::where('mobile_number', trim($validated['mobile_number']))
                ->where('type', 'customer')
                ->first();

            if ($customer) {
                Log::info('Vehicle Store - Existing customer found', [
                    'user_id' => $customer->id,
                    'mobile_number' => $customer->mobile_number
                ]);
            } else {
                // Create new customer user
                $customer = User::create([
                    'name' => trim($validated['name']),
                    'mobile_number' => trim($validated['mobile_number']),
                    'type' => 'customer',
                    'status' => 0,
                    'username' => null,
                    'email' => null,
                    'password' => null,
                    'plain_password' => null,
                    'address' => null,
                    'email_verified_at' => null,
                ]);

                Log::info('Vehicle Store - New customer created', [
                    'user_id' => $customer->id,
                    'name' => $customer->name,
                    'mobile_number' => $customer->mobile_number
                ]);
            }

            // Create vehicle with distributor_id
            $vehicle = VehicleMaster::create([
                'distributor_id' => $distributorId,
                'user_id' => $customer->id,
                'qr_id' => $qrMaster->id,
                'vehicle_type_id' => $validated['vehicle_type_id'],
                'vehicle_no' => strtoupper(trim($validated['vehicle_no'])),
                'created_by' => auth()->id(),
                'created_at' => now(),
                'status' => 0,
            ]);

            // Update QR master status to used (1)
            $qrMaster->update(['status' => 1]);

            DB::commit();

            $vehicle->load(['vehicle_type', 'qr', 'user']);

            Log::info('Vehicle Store - Success', [
                'vehicle_id' => $vehicle->id,
                'vehicle_no' => $vehicle->vehicle_no,
                'distributor_id' => $distributorId,
                'user_id' => $customer->id,
                'qr_id' => $qrMaster->id,
                'qr_no' => $qrMaster->qr_no,
                'created_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Vehicle registered successfully',
                'data' => [
                    'id' => $vehicle->id,
                    'distributor_id' => $vehicle->distributor_id,
                    'vehicle_type_id' => $vehicle->vehicle_type_id,
                    'vehicle_type' => $vehicle->vehicle_type->name ?? 'N/A',
                    'vehicle_no' => $vehicle->vehicle_no,
                    'qr_id' => $vehicle->qr_id,
                    'qr_no' => $vehicle->qr->qr_no ?? 'N/A',
                    'user_id' => $vehicle->user_id,
                    'name' => $vehicle->user->name ?? 'N/A',
                    'mobile_number' => $vehicle->user->mobile_number ?? 'N/A',
                ]
            ], 201);
        } catch (ValidationException $e) {
            DB::rollBack();
            Log::error('Vehicle Store - Validation error', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Vehicle Store - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to register vehicle',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified vehicle
     */
    public function details($id)
    {
        try {
            Log::info('Vehicle Details - Request initiated', [
                'vehicle_id' => $id,
                'user_id' => auth()->id()
            ]);

            $vehicle = VehicleMaster::with(['vehicle_type', 'qr', 'user'])->find($id);

            if (!$vehicle) {
                Log::warning('Vehicle Details - Vehicle not found', [
                    'vehicle_id' => $id
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Vehicle not found'
                ], 404);
            }

            Log::info('Vehicle Details - Success', [
                'vehicle_id' => $id,
                'vehicle_no' => $vehicle->vehicle_no
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Vehicle retrieved successfully',
                'data' => [
                    'id' => $vehicle->id,
                    'distributor_id' => $vehicle->distributor_id,
                    'vehicle_type_id' => $vehicle->vehicle_type_id,
                    'vehicle_type' => $vehicle->vehicle_type ? $vehicle->vehicle_type->name : 'N/A',
                    'vehicle_no' => $vehicle->vehicle_no,
                    'qr_id' => $vehicle->qr_id,
                    'qr_no' => $vehicle->qr ? $vehicle->qr->qr_no : 'N/A',
                    'user_id' => $vehicle->user_id,
                    'name' => $vehicle->user ? $vehicle->user->name : 'N/A',
                    'mobile_number' => $vehicle->user ? $vehicle->user->mobile_number : 'N/A',
                ]
            ], 200);
        } catch (\Exception $e) {
            Log::error('Vehicle Details - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'vehicle_id' => $id
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve vehicle',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified vehicle (POST method)
     */
    public function update(Request $request)
    {
        try {
            Log::info('Vehicle Update - Request initiated', [
                'user_id' => auth()->id(),
                'user_type' => $request->user()->type,
                'request_data' => $request->all()
            ]);

            // // Get distributor_id
            // $distributorId = $this->getDistributorId($request);

            // if (!$distributorId) {
            //     Log::error('Vehicle Update - No distributor ID found', [
            //         'user_id' => auth()->id(),
            //         'user_type' => $request->user()->type
            //     ]);
            //     return response()->json([
            //         'success' => false,
            //         'message' => 'Distributor information not found'
            //     ], 403);
            // }

            $validated = $request->validate([
                'id' => 'required|integer|exists:vehicle_master,id',
                'vehicle_type_id' => 'required|exists:vehicle_type_master,id',
                'vehicle_no' => 'required',
                'qr_no' => 'required|exists:qr_master,qr_no',
                'name' => 'required|string',
                'mobile_number' => 'required|digits:10',
            ], [
                'id.exists' => 'Vehicle not found',
                'vehicle_type_id.exists' => 'Invalid vehicle type selected',
                'qr_no.exists' => 'This QR code does not exist in the system',
                'mobile_number.digits' => 'Mobile number must be 10 digits',
            ]);

            $vehicle = VehicleMaster::find($validated['id']);

            if (!$vehicle) {
                Log::warning('Vehicle Update - Vehicle not found', [
                    'vehicle_id' => $validated['id']
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Vehicle not found'
                ], 404);
            }

            // // Check if vehicle belongs to this distributor
            // if ($vehicle->distributor_id != $distributorId) {
            //     Log::warning('Vehicle Update - Unauthorized access attempt', [
            //         'vehicle_id' => $validated['id'],
            //         'vehicle_distributor_id' => $vehicle->distributor_id,
            //         'user_distributor_id' => $distributorId
            //     ]);
            //     return response()->json([
            //         'success' => false,
            //         'message' => 'Unauthorized to update this vehicle'
            //     ], 403);
            // }

            // Check unique vehicle_no (excluding current vehicle)
            $vehicleNoExists = VehicleMaster::where('vehicle_no', strtoupper(trim($validated['vehicle_no'])))
                ->where('id', '!=', $validated['id'])
                ->exists();

            if ($vehicleNoExists) {
                Log::warning('Vehicle Update - Duplicate vehicle number', [
                    'vehicle_id' => $validated['id'],
                    'vehicle_no' => $validated['vehicle_no']
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => ['vehicle_no' => ['This vehicle number is already registered']]
                ], 422);
            }

            // Check if QR code is changing
            $newQrMaster = QrMaster::where('qr_no', trim($validated['qr_no']))->first();

            if (!$newQrMaster) {
                Log::warning('Vehicle Update - QR code not found', [
                    'qr_no' => $validated['qr_no']
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => ['qr_no' => ['QR code not found in the system']]
                ], 422);
            }

            DB::beginTransaction();

            $oldQrId = $vehicle->qr_id;
            $oldVehicleNo = $vehicle->vehicle_no;
            $oldUserId = $vehicle->user_id;

            // Check if mobile number is changing
            $currentCustomer = User::find($vehicle->user_id);

            if (!$currentCustomer || $currentCustomer->mobile_number != trim($validated['mobile_number'])) {
                // Mobile number changed or customer not found, check for existing customer
                $customer = User::where('mobile_number', trim($validated['mobile_number']))
                    ->where('type', 'customer')
                    ->first();

                if ($customer) {
                    Log::info('Vehicle Update - Existing customer found', [
                        'user_id' => $customer->id,
                        'mobile_number' => $customer->mobile_number
                    ]);
                } else {
                    // Create new customer user
                    $customer = User::create([
                        'name' => trim($validated['name']),
                        'mobile_number' => trim($validated['mobile_number']),
                        'type' => 'customer',
                        'status' => 0,
                        'username' => null,
                        'email' => null,
                        'password' => null,
                        'plain_password' => null,
                        'address' => null,
                        'email_verified_at' => null,
                    ]);

                    Log::info('Vehicle Update - New customer created', [
                        'user_id' => $customer->id,
                        'name' => $customer->name,
                        'mobile_number' => $customer->mobile_number
                    ]);
                }
            } else {
                // Same mobile number, just update the name
                $customer = $currentCustomer;
                $customer->update([
                    'name' => trim($validated['name'])
                ]);

                Log::info('Vehicle Update - Customer name updated', [
                    'user_id' => $customer->id,
                    'name' => $customer->name
                ]);
            }

            // If QR code is changing
            if ($vehicle->qr_id != $newQrMaster->id) {
                Log::debug('Vehicle Update - QR code is changing', [
                    'vehicle_id' => $vehicle->id,
                    'old_qr_id' => $oldQrId,
                    'new_qr_id' => $newQrMaster->id
                ]);

                // Check if new QR code is available (status = 0)
                if ($newQrMaster->status != 0) {
                    DB::rollBack();
                    Log::warning('Vehicle Update - New QR code already in use', [
                        'qr_no' => $validated['qr_no'],
                        'qr_id' => $newQrMaster->id,
                        'qr_status' => $newQrMaster->status
                    ]);
                    return response()->json([
                        'success' => false,
                        'message' => 'Validation failed',
                        'errors' => ['qr_no' => ['This QR code is already used for another vehicle']]
                    ], 422);
                }

                // Release old QR code (set status to 0)
                if ($vehicle->qr_id) {
                    QrMaster::where('id', $vehicle->qr_id)->update(['status' => 0]);
                    Log::debug('Vehicle Update - Old QR code released', [
                        'old_qr_id' => $vehicle->qr_id
                    ]);
                }

                // Mark new QR code as used (set status to 1)
                $newQrMaster->update(['status' => 1]);
                Log::debug('Vehicle Update - New QR code marked as used', [
                    'new_qr_id' => $newQrMaster->id
                ]);
            }

            // Update vehicle
            $vehicle->update([
                'user_id' => $customer->id,
                'qr_id' => $newQrMaster->id,
                'vehicle_type_id' => $validated['vehicle_type_id'],
                'vehicle_no' => strtoupper(trim($validated['vehicle_no'])),
            ]);

            DB::commit();

            $vehicle->load(['vehicle_type', 'qr', 'user']);

            Log::info('Vehicle Update - Success', [
                'vehicle_id' => $vehicle->id,
                'distributor_id' => $vehicle->distributor_id,
                'old_vehicle_no' => $oldVehicleNo,
                'new_vehicle_no' => $vehicle->vehicle_no,
                'old_user_id' => $oldUserId,
                'new_user_id' => $customer->id,
                'old_qr_id' => $oldQrId,
                'new_qr_id' => $newQrMaster->id,
                'updated_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Vehicle updated successfully',
                'data' => [
                    'id' => $vehicle->id,
                    'distributor_id' => $vehicle->distributor_id,
                    'vehicle_type_id' => $vehicle->vehicle_type_id,
                    'vehicle_type' => $vehicle->vehicle_type->name ?? 'N/A',
                    'vehicle_no' => $vehicle->vehicle_no,
                    'qr_id' => $vehicle->qr_id,
                    'qr_no' => $vehicle->qr->qr_no ?? 'N/A',
                    'user_id' => $vehicle->user_id,
                    'name' => $vehicle->user->name ?? 'N/A',
                    'mobile_number' => $vehicle->user->mobile_number ?? 'N/A',
                ]
            ], 200);
        } catch (ValidationException $e) {
            DB::rollBack();
            Log::error('Vehicle Update - Validation error', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Vehicle Update - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update vehicle',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified vehicle (POST method)
     */
    public function delete(Request $request)
    {
        try {
            Log::info('Vehicle Delete - Request initiated', [
                'user_id' => auth()->id(),
                'user_type' => $request->user()->type,
                'request_data' => $request->all()
            ]);

            // // Get distributor_id
            // $distributorId = $this->getDistributorId($request);

            // if (!$distributorId) {
            //     Log::error('Vehicle Delete - No distributor ID found', [
            //         'user_id' => auth()->id(),
            //         'user_type' => $request->user()->type
            //     ]);
            //     return response()->json([
            //         'success' => false,
            //         'message' => 'Distributor information not found'
            //     ], 403);
            // }

            $validated = $request->validate([
                'id' => 'required|integer|exists:vehicle_master,id'
            ]);

            $vehicle = VehicleMaster::find($validated['id']);

            if (!$vehicle) {
                Log::warning('Vehicle Delete - Vehicle not found', [
                    'vehicle_id' => $validated['id']
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Vehicle not found'
                ], 404);
            }

            // // Check if vehicle belongs to this distributor
            // if ($vehicle->distributor_id != $distributorId) {
            //     Log::warning('Vehicle Delete - Unauthorized access attempt', [
            //         'vehicle_id' => $validated['id'],
            //         'vehicle_distributor_id' => $vehicle->distributor_id,
            //         'user_distributor_id' => $distributorId
            //     ]);
            //     return response()->json([
            //         'success' => false,
            //         'message' => 'Unauthorized to delete this vehicle'
            //     ], 403);
            // }

            $vehicleData = [
                'id' => $vehicle->id,
                'vehicle_no' => $vehicle->vehicle_no,
                'distributor_id' => $vehicle->distributor_id,
                'qr_id' => $vehicle->qr_id,
                'user_id' => $vehicle->user_id
            ];

            DB::beginTransaction();

            // Release QR code (set status back to 0) before deleting vehicle
            if ($vehicle->qr_id) {
                QrMaster::where('id', $vehicle->qr_id)->update(['status' => 0]);
                Log::debug('Vehicle Delete - QR code released', [
                    'qr_id' => $vehicle->qr_id
                ]);
            }

            $vehicle->delete();

            DB::commit();

            Log::info('Vehicle Delete - Success', [
                'deleted_vehicle' => $vehicleData,
                'deleted_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Vehicle deleted successfully'
            ], 200);
        } catch (ValidationException $e) {
            DB::rollBack();
            Log::error('Vehicle Delete - Validation error', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Vehicle Delete - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete vehicle',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if QR code exists and is available
     */
    public function check_qr_code(Request $request)
    {
        try {
            Log::info('Check QR Code - Request initiated', [
                'qr_no' => $request->qr_no,
                'vehicle_id' => $request->id,
                'user_id' => auth()->id()
            ]);

            $request->validate([
                'qr_no' => 'required|string',
                'id' => 'nullable|integer'
            ]);

            $qrMaster = QrMaster::where('qr_no', $request->qr_no)->first();

            if (!$qrMaster) {
                Log::debug('Check QR Code - QR not found', [
                    'qr_no' => $request->qr_no
                ]);
                return response()->json([
                    'success' => true,
                    'exists' => false,
                    'available' => false,
                    'message' => 'QR code does not exist in the system'
                ], 200);
            }

            // If updating, check if the QR belongs to the current vehicle
            if ($request->has('id')) {
                $vehicle = VehicleMaster::find($request->id);
                if ($vehicle && $vehicle->qr_id == $qrMaster->id) {
                    Log::debug('Check QR Code - QR belongs to current vehicle', [
                        'qr_no' => $request->qr_no,
                        'vehicle_id' => $request->id
                    ]);
                    return response()->json([
                        'success' => true,
                        'exists' => true,
                        'available' => true,
                        'message' => 'QR code is assigned to this vehicle'
                    ], 200);
                }
            }

            $isAvailable = $qrMaster->status == 0;

            Log::info('Check QR Code - Success', [
                'qr_no' => $request->qr_no,
                'exists' => true,
                'available' => $isAvailable,
                'qr_status' => $qrMaster->status
            ]);

            return response()->json([
                'success' => true,
                'exists' => true,
                'available' => $isAvailable,
                'message' => $isAvailable ? 'QR code is available' : 'QR code is already used for another vehicle'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Check QR Code - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to check QR code',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if vehicle number exists
     */
    public function check_vehicle_no(Request $request)
    {
        try {
            Log::info('Check Vehicle Number - Request initiated', [
                'vehicle_no' => $request->vehicle_no,
                'vehicle_id' => $request->id,
                'user_id' => auth()->id()
            ]);

            $request->validate([
                'vehicle_no' => 'required|string',
                'id' => 'nullable|integer'
            ]);

            $query = VehicleMaster::where('vehicle_no', strtoupper($request->vehicle_no));

            // Exclude current vehicle ID if provided (for update)
            if ($request->has('id')) {
                $query->where('id', '!=', $request->id);
            }

            $exists = $query->exists();

            Log::info('Check Vehicle Number - Success', [
                'vehicle_no' => $request->vehicle_no,
                'exists' => $exists
            ]);

            return response()->json([
                'success' => true,
                'exists' => $exists,
                'message' => $exists ? 'Vehicle number already registered' : 'Vehicle number available'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Check Vehicle Number - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to check vehicle number',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get vehicle details by vehicle number
     */
    public function get_vehicle_by_number(Request $request)
    {
        try {
            Log::info('Get Vehicle By Number - Request initiated', [
                'vehicle_no' => $request->vehicle_no,
                'user_id' => auth()->id()
            ]);

            $request->validate([
                'vehicle_no' => 'required|string'
            ]);

            $vehicle = VehicleMaster::with(['vehicle_type', 'qr', 'user'])
                ->where('vehicle_no', strtoupper($request->vehicle_no))
                ->where('status', 0)
                ->first();

            if (!$vehicle) {
                Log::warning('Get Vehicle By Number - Vehicle not found', [
                    'vehicle_no' => $request->vehicle_no
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Vehicle not found'
                ], 404);
            }

            Log::info('Get Vehicle By Number - Success', [
                'vehicle_no' => $request->vehicle_no,
                'vehicle_id' => $vehicle->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Vehicle retrieved successfully',
                'data' => [
                    'id' => $vehicle->id,
                    'distributor_id' => $vehicle->distributor_id,
                    'vehicle_type_id' => $vehicle->vehicle_type_id,
                    'vehicle_type' => $vehicle->vehicle_type ? $vehicle->vehicle_type->name : 'N/A',
                    'vehicle_no' => $vehicle->vehicle_no,
                    'qr_id' => $vehicle->qr_id,
                    'qr_no' => $vehicle->qr ? $vehicle->qr->qr_no : 'N/A',
                    'user_id' => $vehicle->user_id,
                    'name' => $vehicle->user ? $vehicle->user->name : 'N/A',
                    'mobile_number' => $vehicle->user ? $vehicle->user->mobile_number : 'N/A',
                ]
            ], 200);
        } catch (\Exception $e) {
            Log::error('Get Vehicle By Number - Error', [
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

    /**
     * Get all vehicle types for dropdown
     */
    public function vehicle_types()
    {
        try {
            Log::info('Vehicle Types - Request initiated', [
                'user_id' => auth()->id()
            ]);

            $vehicleTypes = VehicleTypeMaster::where('status', 0)
                ->select('id', 'name')
                ->orderBy('name', 'ASC')
                ->get();

            Log::info('Vehicle Types - Success', [
                'count' => $vehicleTypes->count()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Vehicle types retrieved successfully',
                'data' => $vehicleTypes
            ], 200);
        } catch (\Exception $e) {
            Log::error('Vehicle Types - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve vehicle types',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available QR codes for dropdown
     */
    public function available_qr_codes()
    {
        try {
            Log::info('Available QR Codes - Request initiated', [
                'user_id' => auth()->id()
            ]);

            $qrCodes = QrMaster::where('status', 0)
                ->select('id', 'qr_no')
                ->orderBy('qr_no', 'ASC')
                ->get();

            Log::info('Available QR Codes - Success', [
                'count' => $qrCodes->count()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Available QR codes retrieved successfully',
                'data' => $qrCodes
            ], 200);
        } catch (\Exception $e) {
            Log::error('Available QR Codes - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve available QR codes',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all vehicles for authenticated customer by mobile number
     */
    public function customer_vehicles(Request $request)
    {
        try {
            Log::info('Customer Vehicles - Request initiated', [
                'user_id' => auth()->id(),
                'pagination' => $request->only(['page', 'per_page'])
            ]);

            // Validate pagination parameters
            $request->validate([
                'page' => 'nullable|integer|min:1',
                'per_page' => 'nullable|integer|min:1|max:100',
            ]);

            // Get authenticated customer
            $user = $request->user();

            // Verify user is a customer
            if ($user->type !== 'customer') {
                Log::warning('Customer Vehicles - Non-customer access attempt', [
                    'user_id' => $user->id,
                    'user_type' => $user->type
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'This endpoint is only for customers'
                ], 403);
            }

            $perPage = $request->per_page ?? 15;

            // Get vehicles for this customer
            $vehicles = VehicleMaster::with(['vehicle_type', 'qr'])
                ->where('user_id', $user->id)
                ->where('status', 0)
                ->orderBy('id', 'DESC')
                ->paginate($perPage);

            // Format the response data
            $vehicleList = $vehicles->getCollection()->map(function ($vehicle) {
                return [
                    'id' => $vehicle->id,
                    'distributor_id' => $vehicle->distributor_id,
                    'vehicle_type_id' => $vehicle->vehicle_type_id,
                    'vehicle_type' => $vehicle->vehicle_type ? $vehicle->vehicle_type->name : 'N/A',
                    'vehicle_no' => $vehicle->vehicle_no,
                    'qr_id' => $vehicle->qr_id,
                    'qr_no' => $vehicle->qr ? $vehicle->qr->qr_no : 'N/A',
                ];
            });

            Log::info('Customer Vehicles - Success', [
                'user_id' => $user->id,
                'total_vehicles' => $vehicles->total(),
                'current_page' => $vehicles->currentPage()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Vehicles retrieved successfully',
                'data' => $vehicleList,
                'pagination' => [
                    'current_page' => $vehicles->currentPage(),
                    'per_page' => $vehicles->perPage(),
                    'total' => $vehicles->total(),
                    'last_page' => $vehicles->lastPage()
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Customer Vehicles - Validation error', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Customer Vehicles - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve vehicles',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
