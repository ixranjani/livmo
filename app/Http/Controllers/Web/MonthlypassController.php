<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Models\VehicleMaster;
use App\Models\MonthlyPass;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class MonthlypassController extends BaseController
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
        Log::info('MonthlypassController: Master page accessed', [
            'user_id' => auth()->id(),
            'is_super_admin' => $this->isSuperAdmin
        ]);

        $page_data['page_title'] = "Master";
        $page_data['page_main_title'] = "Monthly Pass";
        $page_data['isSuperAdmin'] = $this->isSuperAdmin;

        return view('monthlypass.master', $page_data);
    }

    public function table(Request $request)
    {
        Log::debug('MonthlypassController: DataTable request received', [
            'user_id' => auth()->id(),
            'filters' => $request->all()
        ]);

        try {
            $query = MonthlyPass::with('vehicle')
                    ->whereIn('status', [0, 1])
                    ->orderBy('id', 'asc');

                    //dd($query->toSql());

            return DataTables::of($query)
                ->addIndexColumn()

                ->addColumn('vehicle_id', function ($row) {
                    return $row->vehicle->vehicle_no ?? 'N/A';
                })
                 ->addColumn('name', function ($row) {
                    return $row->vehicle->name ?? 'N/A';
                })
                ->addColumn('valid_from', function ($row) {
                    return $row->valid_from ?? 'N/A';
                })
                 ->addColumn('valid_to', function ($row) {
                    return $row->valid_to ?? 'N/A';
                })
                
                ->addColumn('actions', function ($row) {
                    $viewBtn = '<li><a class="dropdown-item edit-monthlypass" data-id="' . $row->id . '" href="javascript:void(0);"><i class="fe fe-edit me-2"></i>Edit</a></li>';
                    $deleteBtn = '<li><a class="dropdown-item delete-monthlypass" data-id="' . $row->id . '" href="javascript:void(0);"><i class="fe fe-trash me-2"></i>Delete</a></li>';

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
            Log::error('MonthlypassController: DataTable generation failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            throw $e;
        }
    }
    public function details(Request $request)
    {
        Log::info('MonthlyPassController: Details request', [
            'monthly_pass_id' => $request->input('id'),
            'user_id' => auth()->id()
        ]);

        try {
            $id = $request->input('id');
            $monthlyPass = MonthlyPass::with('vehicle')->findOrFail($id);
            $vehicles = VehicleMaster::all();

            return view('monthlypass.details', compact('monthlyPass', 'vehicles'));

        } catch (\Exception $e) {

            Log::error('MonthlyPassController: Details fetch failed', [
                'monthly_pass_id' => $request->input('id'),
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            throw $e;
        }
    }

    public function vehicle_details(Request $request)
    {
         Log::info('MonthlyPassController: Vehicle Details request', [
            'vehicle_id' => $request->input('id'),
            'user_id' => auth()->id()
        ]);

        try {
            $id = $request->input('id');
            $vehicle = VehicleMaster::find($id);

             return response()->json([
            'status' => true,
            'name' => $vehicle->name
        ]);
        } catch (\Exception $e) {

            Log::error('MonthlyPassController: Details fetch failed', [
                'vehicle_id' => $request->input('id'),
                'monthly_pass_id' => $request->input('id'),
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            throw $e;
        }       
    }
    public function update(Request $request)
    {
        Log::info('MonthlyPassController: Update request initiated', [
            'monthly_pass_id' => $request->id,
            'user_id' => auth()->id()
        ]);

        try {

            $monthlyPass = MonthlyPass::findOrFail($request->id);
            $vehicle = VehicleMaster::findOrFail($request->id);

            $validator = Validator::make($request->all(), [
            'vehicle_id' => [
                'required',
                Rule::unique('vehicle_master', 'id')
            ->where(function ($query) {
                return $query->where('status', 0);
            })
            ->ignore($vehicle->id)
            ]
        ], [
            'vehicle_no.unique' => 'Vehicle number already exists.'
        ]);

            if ($monthlyPass) {
        
            $monthlyPass->update([
            'rfid_uid' => $request->rfid_uid,
            'vehicle_id' => $request->vehicle_id,
            'valid_from' => $request->valid_from,
            'valid_to' => $request->valid_to,
            'status' => $request->status,
            ]);

            return response()->json(['success' => true]);
            }

            return response()->json(['success' => false]);

        } catch (\Exception $e) {

            Log::error('MonthlyPassController: Update operation failed', [
                'monthly_pass_id' => $request->id,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        }


    }


  

    public function delete(Request $request)
    {
        Log::info('MonthlyPassController: Delete request initiated', [
            'monthly_pass_id' => $request->id,
            'user_id' => auth()->id()
        ]);

        try {

            $monthlyPass = MonthlyPass::find($request->id);

            if ($monthlyPass) {

                $monthlyPass->status = 2; // soft delete
                $monthlyPass->save();

                Log::info('MonthlyPassController: Monthly Pass deleted successfully', [
                    'monthly_pass_id' => $request->id,
                    'rfid_uid' => $monthlyPass->rfid_uid,
                    'deleted_by' => auth()->id()
                ]);

                return response()->json(['success' => true]);
            }

            return response()->json(['success' => false]);

        } catch (\Exception $e) {

            Log::error('MonthlyPassController: Delete operation failed', [
                'monthly_pass_id' => $request->id,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        }
    }

    public function update_status(Request $request)
{
    Log::info('MonthlyPassController: Status update request', [
        'monthly_pass_id' => $request->id,
        'new_status' => $request->status,
        'user_id' => auth()->id()
    ]);

    try {

        $monthlyPass = MonthlyPass::find($request->id);

        if ($monthlyPass) {

            $oldStatus = $monthlyPass->status;

            $monthlyPass->status = $request->status;
            $monthlyPass->save();

            Log::info('MonthlyPassController: Status updated successfully', [
                'monthly_pass_id' => $request->id,
                'old_status' => $oldStatus,
                'new_status' => $request->status,
                'updated_by' => auth()->id()
            ]);

            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false]);

    } catch (\Exception $e) {

        Log::error('MonthlyPassController: Status update failed', [
            'monthly_pass_id' => $request->id,
            'error' => $e->getMessage(),
            'user_id' => auth()->id()
        ]);

        return response()->json(['success' => false]);
    }
}

}
