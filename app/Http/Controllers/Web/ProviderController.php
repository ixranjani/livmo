<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;

use App\Models\Provider;
use App\Models\Clinic;
use App\Models\ProviderBranch;
use App\Models\ProviderDocuments;
use App\Models\ServiceMaster;
use App\Models\ServiceMode;
use App\Models\CityMaster;
use App\Models\StateMaster;

class ProviderController extends BaseController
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
        Log::info('ProviderController: Master page accessed', [
            'user_id' => auth()->id(),
            'is_super_admin' => $this->isSuperAdmin
        ]);

        $page_data['page_title'] = "Master";
        $page_data['page_main_title'] = "Provider List";
        $page_data['isSuperAdmin'] = $this->isSuperAdmin;

        return view('provider.master', $page_data);
    }

    public function table(Request $request)
{
    Log::debug('ProviderController: DataTable request received', [
        'user_id' => auth()->id(),
        'filters' => $request->all()
    ]);

    try {
        // Fetch providers
        $query = Provider::query()
            ->with('clinics','providerdocuments') // if you have clinic relation
            ->orderBy('id', 'asc');

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('provider_id', function ($row) {
                return $row->id;
            })
            ->addColumn('name', function ($row) {
                return $row->provider_name ?? 'N/A';
            })
            ->addColumn('phone', function ($row) {
                return $row->phone_number ?? 'N/A';
            })
            ->addColumn('email', function ($row) {
                return $row->email ?? 'N/A';
            })
            ->addColumn('clinic_name', function ($row) {
                    return $row->clinics->pluck('clinic_name')->join(', ') ?: 'N/A';
            })
            ->addColumn('verification_status', function ($row) {
    // Check if the provider has any documents
    if ($row->providerdocuments && $row->providerdocuments->count() > 0) {
        // Get statuses and join them as a string
        $statuses = $row->providerdocuments->pluck('status')->toArray();
        return implode(', ', $statuses);
    }
    
    // Default if no documents
    return 'Pending';
})
            ->addColumn('availability_status', function ($row) {
                // Example: Available / Busy / Offline (you may track this dynamically)
                return $row->availability_status ?? 'Offline';
            })
            ->addColumn('account_status', function ($row) {
                return $row->account_status == 0 ? 'Active' : 'InActive';
            })
            ->addColumn('created_date', function ($row) {
                return $row->created_at->format('d-m-Y H:i');
            })
            ->addColumn('actions', function ($row) {
                $viewBtn = '<li><a class="dropdown-item view-provider" data-id="' . $row->id . '" href="javascript:void(0);"><i class="fe fe-eye me-2"></i>View</a></li>';
                $editBtn = '<li><a class="dropdown-item edit-provider" data-id="' . $row->id . '" href="javascript:void(0);"><i class="fe fe-edit me-2"></i>Edit</a></li>';
                //$providerstatus = '<li><a class="dropdown-item status-provider" data-id="' . $row->id . '" href="javascript:void(0);"><i class="fe fe-edit me-2"></i>Status</a></li>';

                $approveBtn = '<li><a class="dropdown-item approve-provider" data-id="' . $row->id . '" href="javascript:void(0);"><i class="fe fe-check me-2"></i>Approve</a></li>';
                $rejectBtn = '<li><a class="dropdown-item reject-provider" data-id="' . $row->id . '" href="javascript:void(0);"><i class="fe fe-x me-2"></i>Reject</a></li>';
                $blockBtn = '<li><a class="dropdown-item block-provider" data-id="' . $row->id . '" href="javascript:void(0);"><i class="fe fe-lock me-2"></i>Block</a></li>';
                $resetPwdBtn = '<li><a class="dropdown-item reset-password-provider" data-id="' . $row->id . '" href="javascript:void(0);"><i class="fe fe-refresh-cw me-2"></i>Reset Password</a></li>';
                $deleteBtn = '<li><a class="dropdown-item delete-provider" data-id="' . $row->id . '" href="javascript:void(0);"><i class="fe fe-trash me-2"></i>Delete</a></li>';

                return '<div class="dropdown">
                    <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Action
                    </button>
                    <ul class="dropdown-menu">
                        ' . $viewBtn . $editBtn . $approveBtn . $rejectBtn . $blockBtn . $resetPwdBtn . $deleteBtn . '
                    </ul>
                </div>';
            })
            ->rawColumns(['actions'])
            ->make(true);
    } catch (\Exception $e) {
        Log::error('ProviderController: DataTable generation failed', [
            'error' => $e->getMessage(),
            'user_id' => auth()->id()
        ]);
        throw $e;
    }
}

    public function create()
{
    Log::info('ProviderController: Add page accessed', [
        'user_id' => auth()->id(),
        'is_super_admin' => $this->isSuperAdmin
    ]);

    $page_data['page_title'] = "Add Provider";
    $page_data['page_main_title'] = "Provider";
    $page_data['isSuperAdmin'] = $this->isSuperAdmin;

    $page_data['cities'] = CityMaster::where('status', 0)->get();
    $page_data['states'] = StateMaster::where('status', 0)->get();
    $page_data['services'] = ServiceMaster::all();
    $page_data['serviceModes'] = ServiceMode::all();

    Log::info('ProviderController: Add page data', $page_data);

    return view('provider.create', $page_data);
}
 public function store(Request $request)
{
    Log::info('ProviderController: Insert request received', [
        'request_data' => $request->all(),
        'auth_user_id' => auth()->id()
    ]);

    // Validate incoming request
    // $request->validate([
    //     'provider_name' => 'required|string|max:255',
    //     'email' => 'required|email|unique:providers,email',
    //     'phone' => 'required|string|max:15',
    //     'profile_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
    //     'services' => 'required|array|min:1',
    //     'service_mode' => 'required|integer|exists:service_modes,id',
    //     'verification_status' => 'required|string|in:Pending,Approved,Rejected',
    //     'admin_notes' => 'nullable|string|max:1000',
    // ]);

    try {
        // ✅ Upload profile image first
        $profileImagePath = null;
        if ($request->hasFile('profile_image')) {
            $imageName = uniqid() . '_' . time() . '.' . $request->file('profile_image')->getClientOriginalExtension();
            $request->file('profile_image')->storeAs('public/providers', $imageName);
            $profileImagePath = 'providers/' . $imageName;
        }
      
        if ($request->hasFile('profile_image')) {
            Log::info('Profile image received: ' . $request->file('profile_image')->getClientOriginalName());
        } else {
            Log::error('No profile image found in request.');
        }
        // ✅ Auto-generate password
            $plainPassword = substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ!@#$%^&*()'), 0, 8);
            $hashedPassword = bcrypt($plainPassword);
        // ✅ Create provider using mass assignment
        $provider = Provider::create([
            'provider_name'     => $request->provider_name,  // ✅ match form
            'email'               => $request->email,
            'phone_number'        => $request->phone_number,
            'password' => $hashedPassword,
            'gender' => $request->gender,
            'qualification' => $request->qualification,
            'experience_years' => $request->experience_years ?? 0,
            'profile_image'       => $profileImagePath,
            'account_status'      => 0,
            'created_by'          => auth()->id(),
            'created_at'          => now()
        ]);
        if($provider) {
            \Log::info('Provider inserted successfully', $provider->toArray());
         //   dd('Provider inserted', $provider->toArray());
        } else {
            \Log::error('Provider insertion failed', $request->all());
            dd('Insertion failed');
        }
        // 4️⃣ Create Clinic
        $clinic = Clinic::create([
            'provider_id' => $provider->id,
            'clinic_name' => $request->clinic_name,
            'clinic_contact_number' => $request->contact_number, // Clinic contact number
            'clinic_email' => $request->clinic_email ?? null, // Clinic email
            'address' => $request->address ?? null,
            'city' => $request->city_id,
            'state' => $request->state_id,
            'pincode' => $request->pincode,
            'latitude' => $request->latitude ?? null,
            'longitude' => $request->longitude ?? null,
            'working_days' => json_encode($request->working_days ?? []),
            'opening_time' => $request->opening_time ?? null,
            'closing_time' => $request->closing_time ?? null,
            'status' => 0
        ]);
         if($clinic) {
            \Log::info('Provider clinic inserted successfully', $provider->toArray());
           // dd('Provider inserted', $provider->toArray());
        } else {
            \Log::error('Provider clinic insertion failed', $request->all());
            dd('Insertion failed');
        }

        // ✅ Store branches
        if ($request->branches && is_array($request->branches)) {
            foreach ($request->branches as $branch) {
                ProviderBranch::create([
                    'provider_id'    => $provider->id,
                    'branch_name' => $branch['branch_name'] ?? null,
                    'address'        => $branch['address'] ?? null,
                    'contact_number' => $branch['contact_number'] ?? null,
                    'latitude' => $branch['latitude'] ?? null,
                    'longitude' => $branch['longitude'] ?? null,
                    'opening_time' => $branch['opening_time'] ?? null,
                    'closing_time' => $branch['closing_time'] ?? null
            ]);
            }
        }
         if($request->branches) {
            \Log::info('Provider branch inserted successfully', $provider->toArray());
        //    dd('Provider inserted', $provider->toArray());
        } else {
            \Log::error('Provider branch insertion failed', $request->all());
            dd('Insertion failed');
        }
        
        // 👉 After branch insert, update services in provider table
            if ($request->services && is_array($request->services)) {

                Provider::where('id', $provider->id)
                    ->update([
                        'services' => implode(',', $request->services),
                        'service_mode'=>$request->service_mode // 'In-clinic', 'Video', or 'Both'
                    ]);
            }
       
          // 4️⃣ Create verification/documents
        $providerdoc = ProviderDocuments::create([
            'provider_id' => $provider->id,
            'document_type' => $request->document_type ?? null, // example
            'document_file' => $documentPath ?? null,
            'status' => $request->verification_status ?? 'Pending',
            'reject_reason' => $request->admin_notes ?? null
           
        ]);
        // return response()->json([
        //     'success' => true,
        //     'password' => $plainPassword
        // ]);

        Log::info('ProviderController: Provider created successfully', [
            'provider_id' => $provider->id,
            'name' => $provider->provider_name,
            'created_by' => auth()->id()
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'Provider created successfully'
        ]);

       // return response()->json(['success' => true]);

    } catch (\Exception $e) {
        Log::error('ProviderController: Provider creation failed', [
            'error' => $e->getMessage(),
            'request_data' => $request->all(),
            'user_id' => auth()->id()
        ]);

        return response()->json(['success' => false]);
    }
}
    public function verification(Request $request)
    {
        Log::info('ProviderController: Verification request received', [
            'user_id' => $request->id,
            'user_id' => auth()->id()
        ]);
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
