<?php

namespace App\Http\Controllers;

use App\Models\AcsLog;

use Illuminate\Http\Request;

class AcsLogController extends Controller{

    public function index()
    {
        $items = AcsLog::orderBy('id', 'desc')->paginate(50);
        return view('acs-logs.index', compact('items'));
    }

    //
}

