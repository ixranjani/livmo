<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SuperAdminController extends Controller
{
    public function __construct()
    {
        //$this->middleware('role:superadmin');
    }

    public function index()
    {
        return view('superadmin.dashboard'); // Super Admin dashboard view
    }
}
