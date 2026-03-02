<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\BaseController;

use App\Models\Provider;
use App\Models\AdminVisibilityMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;

use Carbon\Carbon;



class VisibilityController extends BaseController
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
        Log::info('VisibilityController: Master page accessed', [
            'user_id' => auth()->id(),
            'is_super_admin' => $this->isSuperAdmin
        ]);

        $page_data['page_title'] = "Master";
        $page_data['page_main_title'] = "Visiblity List";
        $page_data['isSuperAdmin'] = $this->isSuperAdmin;

        return view('visibility.master', $page_data);
    }


    public function table(Request $request)
    {
    try {

        $query = AdminVisibilityMaster::with('provider')
                    ->whereIn('status', [0, 1])
                    ->orderBy('id', 'desc');

        return DataTables::of($query)
            ->addIndexColumn()

            ->addColumn('program_name', function ($row) {
                return $row->program_name ?? 'N/A';
            })

            ->addColumn('provider_name', function ($row) {
                return $row->provider->provider_name ?? 'N/A';
            })

            ->addColumn('from_datetime', function ($row) {
                return Carbon::parse($row->from_datetime)
                    ->format('d-m-Y h:i A');
            })

            ->addColumn('to_datetime', function ($row) {
                return Carbon::parse($row->to_datetime)
                    ->format('d-m-Y h:i A');
            })

            ->addColumn('cost', function ($row) {
                return number_format($row->cost, 2);
            })

           ->addColumn('uploadfile', function ($row) {

                    if ($row->uploadfile) {

                        $fileUrl = url('public/' . $row->uploadfile);

                        return '<button class="btn btn-sm btn-primary preview-file"
                                    data-file="'.$fileUrl.'">
                                    View File
                                </button>';
                    }

                    return 'N/A';
                })
                ->addColumn('status', function ($row) {

                    $checked = $row->status == 0 ? 'checked' : '';
                    $label   = $row->status == 0 ? 'Active' : 'Inactive';

                    return '
                        <div class="d-flex align-items-center gap-2">
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input status-switch"
                                    type="checkbox"
                                    data-id="'.$row->id.'"
                                    '.$checked.'>
                            </div>
                        </div>
                    ';
                })

            ->addColumn('created_date', function ($row) {
                return Carbon::parse($row->created_at)
                    ->format('d-m-Y h:i A');
            })

            ->addColumn('actions', function ($row) {
            $editUrl = route('visibility_edit', $row->id);

                $editBtn = '<li>
                    <a class="dropdown-item"
                       data-id="'.$row->id.'"
                        href="'.$editUrl.'">
                       <i class="fe fe-edit me-2"></i>Edit
                    </a>
                </li>';

                $deleteBtn = '<li>
                    <a class="dropdown-item delete-visibility"
                       data-id="'.$row->id.'"
                       href="javascript:void(0);">
                       <i class="fe fe-trash me-2"></i>Delete
                    </a>
                </li>';

                return '<div class="dropdown">
                    <button class="btn btn-primary dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown">
                        Action
                    </button>
                    <ul class="dropdown-menu">
                        '.$editBtn.$deleteBtn.'
                    </ul>
                </div>';
            })

            ->rawColumns(['uploadfile','status','actions'])
            ->make(true);

        } catch (\Exception $e) {
            Log::error('Visibility DataTable failed', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function add()
    {
    Log::info('Visibility Controller: Add page accessed', [
        'user_id' => auth()->id(),
        'is_super_admin' => $this->isSuperAdmin
    ]);

    $page_data['page_title'] = "Add Admin Visibility";
    $page_data['page_main_title'] = "Admin Visibility";
    $page_data['isSuperAdmin'] = $this->isSuperAdmin;

    $page_data['provider'] = Provider::where('account_status', 0)->get();
    

    Log::info('VisibilityController: Add page data', $page_data);

    return view('visibility.add', $page_data);
    }
    public function store(Request $request)
    {
    Log::info('VisibilityController: Insert request received', [
        'request_data' => $request->all(),
        'auth_user_id' => auth()->id()
    ]);

    try {

        // ✅ Validation
        $request->validate([
            'provider_id'   => 'required|exists:providers,id',
            'program_name'  => 'required|string|max:255',
            'type'          => 'required',
            'cost'          => 'required|numeric|min:1',
            'from_date'     => 'required|date',
            'to_date'       => 'required|date|after_or_equal:from_date',
            'from_time'     => 'required',
            'to_time'       => 'required',
            'uploadfile'    => 'required|mimes:jpg,jpeg,png,mp4,mov,avi|max:10240'
        ]);

        // ✅ Combine Date + Time
        $from_datetime = $request->from_date . ' ' . $request->from_time;
        $to_datetime   = $request->to_date . ' ' . $request->to_time;

        // ✅ Upload File
        $filePath = null;

        if ($request->hasFile('uploadfile')) {

            $file = $request->file('uploadfile');

            $fileName = uniqid() . '_' . time() . '.' . $file->getClientOriginalExtension();

               $file->move(public_path('uploads/visibility'), $fileName);

            $filePath = 'uploads/visibility/' . $fileName;


            Log::info('Visibility file uploaded successfully', [
                'file_name' => $fileName
            ]);

        } else {
            Log::error('No upload file found in request.');
        }

        // ✅ Insert into table
        $visibility = AdminVisibilityMaster::create([
            'provider_id'   => $request->provider_id,
            'program_name'  => $request->program_name,
            'from_datetime' => $from_datetime,
            'to_datetime'   => $to_datetime,
            'cost'          => $request->cost,
            'uploadfile'    => $filePath,
            'status'        => 1,
            'created_by'    => auth()->id(),
            'created_at'    => now()
        ]);

        if ($visibility) {

            Log::info('Visibility inserted successfully', [
                'visibility_id' => $visibility->id,
                'program_name'  => $visibility->program_name,
                'provider_id'   => $request->provider_id,
                'from_datetime' => $from_datetime,
                'to_datetime'   => $to_datetime,
                'cost'          => $request->cost,
                'uploadfile'    => $filePath,
                'upload_type'   =>$request->type,
                'status'        => 1,
                'created_by'    => auth()->id()
            ]);

        } else {

            Log::error('Visibility insertion failed', [
                'request_data' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Insertion failed'
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Visibility program added successfully'
        ]);

    } catch (\Exception $e) {

        Log::error('VisibilityController: Insert failed', [
            'error_message' => $e->getMessage(),
            'line'          => $e->getLine(),
            'file'          => $e->getFile(),
            'request_data'  => $request->all(),
            'auth_user_id'  => auth()->id()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ]);
    }
}
 public function update_status(Request $request)
    {
        Log::info('VisibilityController: Status update request', [
            'program_id' => $request->id,
            'new_status' => $request->status,
            'user_id' => auth()->id()
        ]);

        try {
            $visibility = AdminVisibilityMaster::find($request->id);

            if ($visibility) {
                $oldStatus = $visibility->status;
                $visibility->status = $request->status;

                if ($visibility->save()) {
                    Log::info('VehicleController: Status updated successfully', [
                        'program_id' => $request->id,
                        'old_status' => $oldStatus,
                        'new_status' => $request->status,
                        'updated_by' => auth()->id()
                    ]);

                    return response()->json(['success' => true]);
                }
            }

            Log::warning('VisibilityController: Vehicle not found for status update', [
                'program_id' => $request->id,
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        } catch (\Exception $e) {
            Log::error('VisibilityController: Status update failed', [
                'program_id' => $request->id,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        }
    }

  

    public function edit($id)
    {
        Log::info('VisibilityController: Details request', [
            'program_id' => $id,
            'user_id' => auth()->id()
        ]);

        try {
             $page_data['page_title'] = "Edit Admin Visibility";
            $page_data['page_main_title'] = "Admin Visibility";
            $page_data['isSuperAdmin'] = $this->isSuperAdmin;
           // $id = $id;
            $visibility = AdminVisibilityMaster::findOrFail($id);
            // Split datetime
                $visibility->from_date = Carbon::parse($visibility->from_datetime)->format('Y-m-d');
                $visibility->from_time = Carbon::parse($visibility->from_datetime)->format('H:i');

                $visibility->to_date   = Carbon::parse($visibility->to_datetime)->format('Y-m-d');
                $visibility->to_time   = Carbon::parse($visibility->to_datetime)->format('H:i');
            $provider = Provider::where('account_status', 0)->get();
      
          return view('visibility.edit', [
            'visibility'      => $visibility,
            'provider'        => $provider,
            'page_title'      => "Edit Admin Visibility",
            'page_main_title' => "Admin Visibility",
            'isSuperAdmin'    => $this->isSuperAdmin
        ]);
         

        } catch (\Exception $e) {
            Log::error('VisibilityController: Details fetch failed', [
                'program_id' => $id,
                'visibility'      => $visibility,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            throw $e;
        }
    }

    public function delete(Request $request)
    {
        Log::info('VisibilityController: Delete request initiated', [
            'program_id' => $request->id,
            'user_id' => auth()->id()
        ]);

        try {
            $visibility = AdminVisibilityMaster::find($request->id);

            if ($visibility) {
                $visibility->status = 2;

                if ($visibility->save()) {
                    Log::info('VisibilityController: Visibility deleted successfully', [
                        'program_id' => $request->id,
                        'deleted_by' => auth()->id()
                    ]);

                    return response()->json(['success' => true]);
                }
            }

            Log::warning('VisibilityController: Visibility not found for deletion', [
                'program_id' => $request->id,
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        } catch (\Exception $e) {
            Log::error('VisibilityController: Delete operation failed', [
                'program_id' => $request->id,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json(['success' => false]);
        }
    }
            
          

   public function update(Request $request, $id)
{
    Log::info('VisibilityController: Update request received', [
        'visibility_id' => $id,
        'user_id' => auth()->id()
    ]);

    try {

        $visibility = AdminVisibilityMaster::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'provider_id'  => 'required',
            'program_name' => [
                'required',
                'min:3',
                Rule::unique('visibility_master', 'program_name')
                    ->where(function ($query) {
                        return $query->where('status', 0);
                    })
                    ->ignore($visibility->id)
            ],
            'type'      => 'required',
            'cost'      => 'required|numeric|min:1',
            'from_date' => 'required|date',
            'to_date'   => 'required|date',
            'from_time' => 'required',
            'to_time'   => 'required',
            'uploadfile' => 'nullable|mimes:jpg,jpeg,png,mp4,mov,avi|max:10240' // 10MB
        ]);

        if ($validator->fails()) {

            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }
        $from_datetime = $request->from_date . ' ' . $request->from_time;
        $to_datetime   = $request->to_date   . ' ' . $request->to_time;

        $oldData = $visibility->toArray();

        // Update fields
        $visibility->provider_id  = $request->provider_id;
        $visibility->program_name = $request->program_name;
        $visibility->upload_type         = $request->type;
        $visibility->cost         = $request->cost;
        $visibility->from_datetime = $from_datetime;
        $visibility->to_datetime   = $to_datetime;

        // ✅ File upload (optional in edit)
        if ($request->hasFile('uploadfile')) {

            // delete old file
            if ($visibility->uploadfile && file_exists(public_path($visibility->uploadfile))) {
                unlink(public_path($visibility->uploadfile));
            }

            $file = $request->file('uploadfile');
            $filename = uniqid() . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/visibility'), $filename);

            $visibility->uploadfile = 'uploads/visibility/' . $filename;
        }

        $visibility->save();

        Log::info('VisibilityController: Updated successfully', [
            'visibility_id' => $visibility->id,
            'updated_by' => auth()->id()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Admin Visibility updated successfully'
        ]);

    } catch (\Exception $e) {

        Log::error('VisibilityController: Update failed', [
            'visibility_id' => $id,
            'error' => $e->getMessage(),
            'user_id' => auth()->id()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong. Please try again.'
        ], 500);
    }
}
   }
