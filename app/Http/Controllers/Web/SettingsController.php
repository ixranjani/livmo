<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Models\VehicleTypeMaster;
use Illuminate\Support\Facades\Log;

class SettingsController extends BaseController
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function vehicle_type_master()
    {
        Log::info('SettingsController: Vehicle type master page accessed', [
            'user_id' => auth()->id()
        ]);

        try {
            $page_data['page_title'] = "Vehicle Type";
            $page_data['page_main_title'] = "Settings";

            $page_data['vehicle_types'] = VehicleTypeMaster::whereIn('status', [0, 1])
                ->orderBy('id', 'asc')
                ->get();

            Log::debug('SettingsController: Vehicle types loaded', [
                'count' => $page_data['vehicle_types']->count()
            ]);

            return view('settings.vehicle_type', $page_data);
        } catch (\Exception $e) {
            Log::error('SettingsController: Vehicle type master page load failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            throw $e;
        }
    }

    public function vehicle_type_store(Request $request)
    {
        Log::info('SettingsController: Vehicle type store request', [
            'user_id' => auth()->id(),
            'name' => $request->name
        ]);

        try {
            $vehicle_type = new VehicleTypeMaster();
            $vehicle_type->name = $request->name;
            $vehicle_type->created_by = auth()->user()->id;
            $vehicle_type->created_at = now();
            $vehicle_type->status = 0;

            if ($vehicle_type->save()) {
                Log::info('SettingsController: Vehicle type created successfully', [
                    'vehicle_type_id' => $vehicle_type->id,
                    'name' => $vehicle_type->name,
                    'created_by' => auth()->id()
                ]);

                return response()->json(['success' => true]);
            }

            Log::warning('SettingsController: Vehicle type save failed', [
                'name' => $request->name,
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        } catch (\Exception $e) {
            Log::error('SettingsController: Vehicle type store failed', [
                'error' => $e->getMessage(),
                'name' => $request->name,
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        }
    }

    public function vehicle_type_update(Request $request)
    {
        Log::info('SettingsController: Vehicle type update request', [
            'vehicle_type_id' => $request->vehicle_type_id,
            'name' => $request->name,
            'user_id' => auth()->id()
        ]);

        try {
            $vehicle_type = VehicleTypeMaster::find($request->vehicle_type_id);

            if ($vehicle_type) {
                $oldName = $vehicle_type->name;
                $vehicle_type->name = $request->name;

                if ($vehicle_type->save()) {
                    Log::info('SettingsController: Vehicle type updated successfully', [
                        'vehicle_type_id' => $vehicle_type->id,
                        'old_name' => $oldName,
                        'new_name' => $request->name,
                        'updated_by' => auth()->id()
                    ]);

                    return response()->json(['success' => true]);
                }
            }

            Log::warning('SettingsController: Vehicle type not found for update', [
                'vehicle_type_id' => $request->vehicle_type_id,
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        } catch (\Exception $e) {
            Log::error('SettingsController: Vehicle type update failed', [
                'vehicle_type_id' => $request->vehicle_type_id,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        }
    }

    public function vehicle_type_update_status(Request $request)
    {
        Log::info('SettingsController: Vehicle type status update request', [
            'vehicle_type_id' => $request->id,
            'new_status' => $request->status,
            'user_id' => auth()->id()
        ]);

        try {
            $vehicle_type = VehicleTypeMaster::find($request->id);

            if ($vehicle_type) {
                $oldStatus = $vehicle_type->status;
                $vehicle_type->status = $request->status;

                if ($vehicle_type->save()) {
                    Log::info('SettingsController: Vehicle type status updated', [
                        'vehicle_type_id' => $request->id,
                        'old_status' => $oldStatus,
                        'new_status' => $request->status,
                        'updated_by' => auth()->id()
                    ]);

                    return response()->json(['success' => true]);
                }
            }

            Log::warning('SettingsController: Vehicle type not found for status update', [
                'vehicle_type_id' => $request->id,
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        } catch (\Exception $e) {
            Log::error('SettingsController: Vehicle type status update failed', [
                'vehicle_type_id' => $request->id,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        }
    }

    public function vehicle_type_delete(Request $request)
    {
        Log::info('SettingsController: Vehicle type delete request', [
            'vehicle_type_id' => $request->id,
            'user_id' => auth()->id()
        ]);

        try {
            $vehicle_type = VehicleTypeMaster::find($request->id);

            if ($vehicle_type) {
                $vehicle_type->status = 2;

                if ($vehicle_type->save()) {
                    Log::info('SettingsController: Vehicle type deleted successfully', [
                        'vehicle_type_id' => $request->id,
                        'name' => $vehicle_type->name,
                        'deleted_by' => auth()->id()
                    ]);

                    return response()->json(['success' => true]);
                }
            }

            Log::warning('SettingsController: Vehicle type not found for deletion', [
                'vehicle_type_id' => $request->id,
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        } catch (\Exception $e) {
            Log::error('SettingsController: Vehicle type delete failed', [
                'vehicle_type_id' => $request->id,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        }
    }
}
