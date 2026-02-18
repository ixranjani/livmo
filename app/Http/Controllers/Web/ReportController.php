<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Models\VehicleMaster;
use App\Models\User;
use App\Models\VehicleTypeMaster;
use App\Models\ParkingLog;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\CollectionReportExport;

class ReportController extends BaseController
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

    public function collection_report_master()
    {
        Log::info('ReportController: Collection report master page accessed', [
            'user_id' => auth()->id(),
            'is_super_admin' => $this->isSuperAdmin
        ]);

        try {
            $page_data['page_main_title'] = "Collection";
            $page_data['page_title'] = "Report";
            $page_data['isSuperAdmin'] = $this->isSuperAdmin;
            $page_data['vehicles'] = VehicleMaster::where('status', 0)->get();
            $page_data['vehicle_types'] = VehicleTypeMaster::where('status', 0)->orderBy('name', 'ASC')->get();

            Log::debug('ReportController: Collection report data loaded', [
                'vehicles_count' => $page_data['vehicles']->count(),
                'vehicle_types_count' => $page_data['vehicle_types']->count()
            ]);

            return view('report.collection.master', $page_data);
        } catch (\Exception $e) {
            Log::error('ReportController: Collection report master page load failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            throw $e;
        }
    }


    public function search_vehicles(Request $request)
    {
        try {
            $search = $request->get('q');

            $vehicles = VehicleMaster::where('status', 0)
                ->where('vehicle_no', 'like', "%{$search}%")
                ->select('id', 'vehicle_no')
                ->limit(10)
                ->get();

            return response()->json($vehicles);
        } catch (\Exception $e) {
            Log::error('ReportController: Vehicle search failed', [
                'error' => $e->getMessage(),
                'search' => $request->get('q')
            ]);
            return response()->json([]);
        }
    }

   
    public function collection_report_table(Request $request)
    {
        Log::info('ReportController: Collection report table request', [
            'user_id' => auth()->id(),
            'filters' => [
                'vehicle_id' => $request->vehicle_id,
                'vehicle_type_id' => $request->vehicle_type_id,
                'from_date' => $request->from_date,
                'to_date' => $request->to_date
            ]
        ]);
            try {

                    $query = ParkingLog::with('vehicleMaster')  // only load vehicle master
                         ->where('status', 0); // active records

                // 🔹 Vehicle Filter
                if ($request->filled('vehicle_id')) {
                    $query->where('vehicle_id', $request->vehicle_id);
                }

                // 🔹 Vehicle Type Filter
                // if ($request->filled('vehicle_type_id')) {
                //     $query->whereHas('vehicle', function ($q) use ($request) {
                //         $q->where('vehicle_type_id', $request->vehicle_type_id);
                //     });
                // }
                // Vehicle type filter directly from parking_log
                if ($request->filled('vehicle_type')) {
                    $query->where('vehicle_type', $request->vehicle_type);
                }
                // 🔹 Date Range Filter (Based on in_time)
                if ($request->filled('from_date') && $request->filled('to_date')) {

                    $from = $request->from_date . ' 00:00:00';
                    $to   = $request->to_date . ' 23:59:59';

                    $query->whereBetween('in_time', [$from, $to]);
                }
      

                return DataTables::of($query)
                    ->addIndexColumn()

                    ->addColumn('ref_no', function ($row) {
                        return $row->ref_no;
                    })

                    ->addColumn('vehicle_no', function ($row) {
                        return $row->vehicleMaster->vehicle_no ?? 'N/A';
                    })

                    ->addColumn('in_time', function ($row) {
                        return $row->in_time
                            ? $row->in_time->format('d-m-Y H:i')
                            : 'N/A';
                    })

                    ->addColumn('out_time', function ($row) {
                        return $row->out_time
                            ? $row->out_time->format('d-m-Y H:i')
                            : 'N/A';
                    })

                    ->addColumn('amount', function ($row) {
                        return number_format($row->amount ?? 0, 2);
                    })

                    ->addColumn('vehicle_type', function ($row) {
                        return $row->vehicle_type;
                    })

                    ->make(true);

            } 
        catch (\Exception $e) {
        Log::error('ReportController: Collection report table generation failed', [
            'error' => $e->getMessage(),
            'filters' => $request->all(),
            'user_id' => auth()->id()
        ]);

        return response()->json([
            'error' => 'Something went wrong while fetching the collection report'
        ], 500);
    }
    }

    
    public function export_collection_report(Request $request)
    {
        Log::info('ReportController: Export collection report initiated', [
            'user_id' => auth()->id(),
            'filters' => $request->all()
        ]);

        try {
            $fileName = 'collection_report_' . date('Y-m-d_His') . '.xlsx';

            Log::info('ReportController: Export completed successfully', [
                'file_name' => $fileName,
                'user_id' => auth()->id()
            ]);

            return Excel::download(new CollectionReportExport($request->all()), $fileName);
        } catch (\Exception $e) {
            Log::error('ReportController: Export failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while exporting: ' . $e->getMessage()
            ]);
        }
    }

   }
