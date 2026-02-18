<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Models\VehicleMaster;
use App\Models\VehicleTypeMaster;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class VehicleController extends BaseController
{
    protected $isSuperAdmin;

    public function __construct()
    {
        parent::__construct();
        $this->middleware('auth');
        $this->isSuperAdmin = request()->attributes->get('isSuperAdmin', false);

        if (!$this->isSuperAdmin) {
        }
    }

    public function master()
    {
        Log::info('VehicleController: Master page accessed', [
            'user_id' => auth()->id(),
            'is_super_admin' => $this->isSuperAdmin
        ]);

        $page_data['page_title'] = "Master";
        $page_data['page_main_title'] = "Vehicle";
        $page_data['isSuperAdmin'] = $this->isSuperAdmin;

        return view('vehicle.master', $page_data);
    }

    public function table(Request $request)
    {
        Log::debug('VehicleController: DataTable request received', [
            'user_id' => auth()->id(),
            'filters' => $request->all()
        ]);

        try {
            $query = VehicleMaster::with('user', 'vehicle_type')
                ->whereIn('status', [0, 1])
                ->orderBy('id', 'asc');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('vehicle_no', function ($row) {
                    return $row->vehicle_no ?? 'N/A';
                })
                ->addColumn('vehicle_type', function ($row) {
                    return $row->vehicle_type->name ?? 'N/A';
                })
                ->addColumn('name', function ($row) {
                    return $row->name ?? 'N/A';
                })
                ->addColumn('actions', function ($row) {
                    $viewBtn = '<li><a class="dropdown-item edit-vehicle" data-id="' . $row->id . '" href="javascript:void(0);"><i class="fe fe-edit me-2"></i>Edit</a></li>';
                    $deleteBtn = '<li><a class="dropdown-item delete-vehicle" data-id="' . $row->id . '" href="javascript:void(0);"><i class="fe fe-trash me-2"></i>Delete</a></li>';

                    return '<div class="dropdown">
                    <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Action
                    </button>
                    <ul class="dropdown-menu">
                        ' . $viewBtn . $deleteBtn . '
                    </ul>
                </div>';
                })
                ->addColumn('status', function ($row) {
                    $checked = $row->status == 0 ? 'checked' : '';
                    $hasPermission = $this->isSuperAdmin ? 'true' : 'false';

                    return '<div class="form-check form-switch">
                    <input class="form-check-input status-switch" type="checkbox"
                        data-id="' . $row->id . '"
                        data-has-permission="' . $hasPermission . '"
                        ' . $checked . '>
                </div>';
                })
                ->rawColumns(['actions', 'status'])
                ->make(true);
        } catch (\Exception $e) {
            Log::error('VehicleController: DataTable generation failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            throw $e;
        }
    }

    public function details(Request $request)
    {
        Log::info('VehicleController: Details request', [
            'vehicle_id' => $request->input('id'),
            'user_id' => auth()->id()
        ]);

        try {
            $id = $request->input('id');
            $vehicle = VehicleMaster::findOrFail($id);
            $vehicleTypes = VehicleTypeMaster::all();


            return view('vehicle.details', compact('vehicle','vehicleTypes'));
        } catch (\Exception $e) {
            Log::error('VehicleController: Details fetch failed', [
                'vehicle_id' => $request->input('id'),
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            throw $e;
        }
    }

    public function delete(Request $request)
    {
        Log::info('VehicleController: Delete request initiated', [
            'vehicle_id' => $request->id,
            'user_id' => auth()->id()
        ]);

        try {
            $vehicle = VehicleMaster::find($request->id);

            if ($vehicle) {
                $vehicle->status = 2;

                if ($vehicle->save()) {
                    Log::info('VehicleController: Vehicle deleted successfully', [
                        'vehicle_id' => $request->id,
                        'vehicle_no' => $vehicle->vehicle_no,
                        'deleted_by' => auth()->id()
                    ]);

                    return response()->json(['success' => true]);
                }
            }

            Log::warning('VehicleController: Vehicle not found for deletion', [
                'vehicle_id' => $request->id,
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        } catch (\Exception $e) {
            Log::error('VehicleController: Delete operation failed', [
                'vehicle_id' => $request->id,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        }
    }
            
          

public function update(Request $request)
{
    Log::info('VehicleController: Update request received', [
        'vehicle_id' => $request->id,
        'user_id' => auth()->id()
    ]);

    try {

        $vehicle = VehicleMaster::findOrFail($request->id);

        $validator = Validator::make($request->all(), [
            'vehicle_no' => [
                'required',
                Rule::unique('vehicle_master', 'vehicle_no')
            ->where(function ($query) {
                return $query->where('status', 0);
            })
            ->ignore($vehicle->id)
            ],
            'driver_name' => 'required|min:3',
            'mobile_number' => 'required|digits:10'
        ], [
            'vehicle_no.unique' => 'Vehicle number already exists.'
        ]);

        // ✅ THIS WAS MISSING
        if ($validator->fails()) {

            Log::warning('VehicleController: Validation failed', [
                'vehicle_id' => $request->id,
                'errors' => $validator->errors(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $oldData = $vehicle->toArray();

        $vehicle->vehicle_no      = $request->vehicle_no;
        $vehicle->vehicle_type_id = $request->vehicle_type_id;
        $vehicle->name            = $request->driver_name;
        $vehicle->mobileno        = $request->mobile_number;

        $vehicle->save();

        Log::info('VehicleController: Vehicle updated successfully', [
            'vehicle_id' => $vehicle->id,
            'old_data'   => $oldData,
            'updated_by' => auth()->id()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Vehicle updated successfully'
        ]);

    } catch (\Exception $e) {

        Log::error('VehicleController: Vehicle update failed', [
            'vehicle_id' => $request->id,
            'error' => $e->getMessage(),
            'user_id' => auth()->id()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong. Please try again.'
        ]);
    }
}


    public function update_status(Request $request)
    {
        Log::info('VehicleController: Status update request', [
            'vehicle_id' => $request->id,
            'new_status' => $request->status,
            'user_id' => auth()->id()
        ]);

        try {
            $vehicle = VehicleMaster::find($request->id);

            if ($vehicle) {
                $oldStatus = $vehicle->status;
                $vehicle->status = $request->status;

                if ($vehicle->save()) {
                    Log::info('VehicleController: Status updated successfully', [
                        'vehicle_id' => $request->id,
                        'old_status' => $oldStatus,
                        'new_status' => $request->status,
                        'updated_by' => auth()->id()
                    ]);

                    return response()->json(['success' => true]);
                }
            }

            Log::warning('VehicleController: Vehicle not found for status update', [
                'vehicle_id' => $request->id,
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        } catch (\Exception $e) {
            Log::error('VehicleController: Status update failed', [
                'vehicle_id' => $request->id,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        }
    }
}
