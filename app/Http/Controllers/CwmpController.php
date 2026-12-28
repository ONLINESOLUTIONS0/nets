<?php

namespace App\Http\Controllers;

use App\Services\BuiltinAcsService;
use Illuminate\Http\Request;

/**
 * TR-069 (CWMP) endpoint for CPEs: /api/cwmp
 * All session, RPC and parameter handling lives in BuiltinAcsService.
 */
class CwmpController extends Controller
{
    public function handle(Request $request, BuiltinAcsService $acs)
    {
        return $acs->handle($request);
    }
}
