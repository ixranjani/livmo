<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use App\Models\AdminVisibilityMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;

use Carbon\Carbon;


class VisibilityController extends Controller
{
    public function visibilityprogramlist()
    {
        $visibilityprogram = AdminVisibilityMaster::with([
        'provider:id,provider_name'  // 👈 only these columns
    ])
    ->whereIn('status', [0,1])
    ->orderBy('id', 'desc')
    ->get();

    return response()->json([
        'status' => true,
        'data'   => $visibilityprogram
    ]);
    }



}