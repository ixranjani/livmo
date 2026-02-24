<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Models\ServiceMaster;
use Illuminate\Support\Facades\Log;

class SettingsController extends BaseController
{
    public function __construct()
    {
        $this->middleware('auth');
    }
    public function services_master()
    {
        Log::info('SettingsController: Service master page accessed', [
            'user_id' => auth()->id()
        ]);

        try {
            $page_data['page_title'] = "Service Master";
            $page_data['page_main_title'] = "Settings";

            $page_data['services'] = ServiceMaster::whereIn('status', [0, 1])
            ->orderBy('id', 'asc')
            ->get();

            Log::debug('SettingsController: Service loaded', [
                'count' => $page_data['services']->count()
            ]);

            return view('settings.services', $page_data);
        } catch (\Exception $e) {
            Log::error('SettingsController: Service master page load failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            throw $e;
        }
    }
    public function services_store(Request $request)
    {
    Log::info('SettingsController: Service store request', [
        'user_id' => auth()->id(),
        'name' => $request->name
    ]);

    try {

        $service = new ServiceMaster();
        $service->service_name = $request->name; // ✅ corrected
        $service->description = $request->description; // ✅ corrected
        $service->created_by = auth()->id();
        $service->created_at = now();
        $service->status = 0;

        if ($service->save()) {

            Log::info('SettingsController: Service created successfully', [
                'service_id' => $service->id,
                'service_name' => $service->service_name,
                'created_by' => auth()->id()
            ]);

            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false]);

    } catch (\Exception $e) {

        Log::error('SettingsController: Service store failed', [
            'error' => $e->getMessage(),
            'name' => $request->name,
            'user_id' => auth()->id()
        ]);

        return response()->json(['success' => false]);
    }
    }
    public function services_update(Request $request)
    {
    Log::info('SettingsController: Service update request', [
        'service_id' => $request->service_id,
        'name' => $request->name,
        'mode' => $request->mode,
        'user_id' => auth()->id()
    ]);

    try {

        $service = ServiceMaster::find($request->service_id);

        if (!$service) {
            return response()->json([
                'success' => false,
                'message' => 'Service not found'
            ]);
        }

        // 🔥 Check if same name already exists (except current record)
        $exists = ServiceMaster::where('service_name', $request->name)
                    ->where('id', '!=', $request->service_id)
                    ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Service name already exists'
            ]);
        }

        // ✅ Update values
        $service->service_name = $request->name;
        $service->description = $request->description;

        $service->save();

        return response()->json([
            'success' => true,
            'message' => 'Service updated successfully'
        ]);

    } catch (\Exception $e) {

        Log::error('SettingsController: Service update failed', [
            'error' => $e->getMessage(),
            'user_id' => auth()->id()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ]);
    }
    }
    
    public function services_update_status(Request $request)
    {
        Log::info('SettingsController: Service status update request', [
            'service_id' => $request->id,
            'new_status' => $request->status,
            'user_id' => auth()->id()
        ]);

        try {
            $service = ServiceMaster::find($request->id);

            if ($service) {
                $oldStatus = $service->status;
                $service->status = $request->status;

                if ($service->save()) {
                    Log::info('SettingsController: Service status updated', [
                       'service_id' => $request->service_id,
                        'name' => $request->name,
                        'description' => $request->description,
                        'user_id' => auth()->id()
                    ]);

                    return response()->json(['success' => true]);
                }
            }

            Log::warning('SettingsController: Service not found for status update', [
                'service_id' => $request->id,
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        } catch (\Exception $e) {
            Log::error('SettingsController: Service status update failed', [
                'service_id' => $request->id,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        }
    }
    public function services_delete(Request $request)
    {
    Log::info('SettingsController: Service delete request', [
        'service_id' => $request->id,
        'user_id' => auth()->id()
    ]);

    try {

        $request->validate([
            'id' => 'required|exists:service_master,id'
        ]);

        $service = ServiceMaster::find($request->id);

        $service->status = 2; // 2 = deleted

        $service->save();

        Log::info('SettingsController: Service deleted successfully', [
            'service_id' => $service->id,
            'service_name' => $service->service_name,
            'deleted_by' => auth()->id()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Service deleted successfully'
        ]);

    } catch (\Exception $e) {

        Log::error('SettingsController: Service delete failed', [
            'service_id' => $request->id,
            'error' => $e->getMessage(),
            'user_id' => auth()->id()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to delete service'
        ]);
    }
    }
}
