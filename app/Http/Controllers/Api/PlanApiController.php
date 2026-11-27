<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Plan;

class PlanApiController extends Controller
{
    public function index()
    {
        $plans = Plan::withCount('subscribers')->orderBy('priority', 'asc')->orderBy('id', 'desc')->get();
        // Map subscribers_count to sub_count for frontend compatibility
        $plans->map(function ($plan) {
            $plan->sub_count = $plan->subscribers_count;
            return $plan;
        });
        return response()->json(['success' => true, 'plans' => $plans]);
    }

    public function store(Request $request)
    {
        try {
            $plan = Plan::create($request->all());
            return response()->json(['success' => true, 'message' => 'Plan added successfully', 'plan' => $plan]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function show(string $id)
    {
        $plan = Plan::find($id);
        if (!$plan) {
            return response()->json(['success' => false, 'error' => 'Plan not found'], 404);
        }
        return response()->json(['success' => true, 'plan' => $plan]);
    }

    public function update(Request $request, string $id)
    {
        try {
            $plan = Plan::find($id);
            if (!$plan) {
                return response()->json(['success' => false, 'error' => 'Plan not found'], 404);
            }
            $plan->update($request->all());
            return response()->json(['success' => true, 'message' => 'Plan updated successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function destroy(string $id)
    {
        try {
            $plan = Plan::find($id);
            if (!$plan) {
                return response()->json(['success' => false, 'error' => 'Plan not found'], 404);
            }
            $plan->delete();
            return response()->json(['success' => true, 'message' => 'Plan deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }
}
