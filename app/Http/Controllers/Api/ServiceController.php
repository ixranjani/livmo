<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceMaster;
use App\Models\ServiceMode;

class ServiceController extends Controller
{
    public function services()
    {
        $services = ServiceMaster::where('status',0)
                        ->select('id','service_name')
                        ->orderBy('service_name')
                        ->get();

        return response()->json([
            'status' => true,
            'data'   => $services
        ]);
    }

    public function serviceModes()
    {
        $modes = ServiceMode::where('status', 0)
                    ->select('id','name')
                    ->orderBy('name')
                    ->get();

        return response()->json([
            'status' => true,
            'data'   => $modes
        ]);
    }

}