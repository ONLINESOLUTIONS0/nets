<?php

namespace App\Http\Controllers;

use App\Models\MikrotikRouter;

use Illuminate\Http\Request;

class MikrotikRouterController extends Controller{

    public function index()
    {
        return view('mikrotik-routers');
    }

    //
}
