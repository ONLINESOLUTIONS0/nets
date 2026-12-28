<?php

namespace App\Http\Controllers;

use App\Models\Plan;

use Illuminate\Http\Request;

class PlanController extends Controller{

    public function index()
    {
        return view('plans');
    }

    public function export()
    {
        $csvFileName = 'plans_export_' . date('Y-m-d') . '.csv';
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$csvFileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = [
            'plan_name', 'category', 'customer_category', 'connection_type', 'download_mbps', 'upload_mbps', 'data_cap_gb',
            'monthly_price', 'gst_percentage', 'duration_months', 'is_active',
            'show_on_portal', 'address_pool', 'priority', 'burst_download', 'burst_upload'
        ];

        $plans = Plan::all();

        $callback = function() use($columns, $plans) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($plans as $p) {
                fputcsv($file, [
                    $p->plan_name,
                    $p->category ?? 'Broadband',
                    $p->customer_category ?? 'Domestic',
                    $p->connection_type ?? 'All',
                    $p->download_mbps,
                    $p->upload_mbps,
                    $p->data_cap_gb ?? 0,
                    $p->monthly_price,
                    $p->gst_percentage ?? 0,
                    $p->duration_months ?? 1,
                    $p->is_active ? 1 : 0,
                    $p->show_on_portal ? 1 : 0,
                    $p->address_pool ?? 'default',
                    $p->priority ?? 8,
                    $p->burst_download ?? 0,
                    $p->burst_upload ?? 0,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function sample()
    {
        $csvFileName = 'plans_sample_template.csv';
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$csvFileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = [
            'plan_name', 'category', 'customer_category', 'connection_type', 'download_mbps', 'upload_mbps', 'data_cap_gb',
            'monthly_price', 'gst_percentage', 'duration_months', 'is_active',
            'show_on_portal', 'address_pool', 'priority', 'burst_download', 'burst_upload'
        ];

        $sampleData = [
            ['50 Mbps Home Fiber', 'Broadband', 'Domestic', 'Optical Fiber', 50, 50, 0, 499.00, 18, 1, 1, 1, 'default', 8, 0, 0],
            ['50 Mbps Home AirFiber', 'Broadband', 'Domestic', 'Wireless', 50, 25, 0, 599.00, 18, 1, 1, 1, 'default', 8, 0, 0],
            ['200 Mbps Commercial Fiber', 'Broadband', 'Commercial', 'Optical Fiber', 200, 200, 0, 1299.00, 18, 1, 1, 1, 'default', 6, 0, 0],
            ['100 Mbps Enterprise Leased', 'Leased Line', 'Enterprise', 'Optical Fiber', 100, 100, 0, 2999.00, 18, 1, 1, 1, 'default', 1, 0, 0],
        ];

        $callback = function() use($columns, $sampleData) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($sampleData as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file'
        ]);

        $file = $request->file('file');
        
        if ($file) {
            $fileHandle = fopen($file->getRealPath(), "r");
            $header = fgetcsv($fileHandle, 2000, ",");
            if (!$header) {
                return back()->with('error', 'CSV file is empty or invalid.');
            }

            // Map header names to lower case
            $headerMap = array_map(function($h) {
                return strtolower(trim(str_replace([' ', '-'], '_', $h)));
            }, $header);

            $importedCount = 0;
            while (($row = fgetcsv($fileHandle, 2000, ",")) !== FALSE) {
                if (count($row) < count($headerMap)) {
                    $row = array_pad($row, count($headerMap), '');
                }

                $data = array_combine($headerMap, array_slice($row, 0, count($headerMap)));
                if (empty($data['plan_name'])) {
                    continue; // Skip empty rows
                }

                Plan::updateOrCreate(
                    ['plan_name' => trim($data['plan_name'])],
                    [
                        'category'           => !empty($data['category']) ? trim($data['category']) : 'Broadband',
                        'customer_category'  => !empty($data['customer_category']) ? trim($data['customer_category']) : 'Domestic',
                        'connection_type'    => !empty($data['connection_type']) ? trim($data['connection_type']) : 'All',
                        'download_mbps'      => isset($data['download_mbps']) && $data['download_mbps'] !== '' ? intval($data['download_mbps']) : 10,
                        'upload_mbps'        => isset($data['upload_mbps']) && $data['upload_mbps'] !== '' ? intval($data['upload_mbps']) : 5,
                        'data_cap_gb'        => isset($data['data_cap_gb']) ? intval($data['data_cap_gb']) : 0,
                        'monthly_price'      => isset($data['monthly_price']) ? floatval($data['monthly_price']) : 0.00,
                        'gst_percentage'     => isset($data['gst_percentage']) ? floatval($data['gst_percentage']) : 0.00,
                        'duration_months'    => isset($data['duration_months']) && $data['duration_months'] > 0 ? intval($data['duration_months']) : 1,
                        'is_active'          => isset($data['is_active']) ? (bool) intval($data['is_active']) : true,
                        'show_on_portal'     => isset($data['show_on_portal']) ? (bool) intval($data['show_on_portal']) : true,
                        'address_pool'       => !empty($data['address_pool']) ? trim($data['address_pool']) : 'default',
                        'priority'           => isset($data['priority']) && $data['priority'] > 0 ? intval($data['priority']) : 8,
                        'burst_download'     => isset($data['burst_download']) ? intval($data['burst_download']) : 0,
                        'burst_upload'       => isset($data['burst_upload']) ? intval($data['burst_upload']) : 0,
                    ]
                );

                $importedCount++;
            }

            fclose($fileHandle);
            return back()->with('success', "Successfully imported/updated {$importedCount} plans.");
        }

        return back()->with('error', 'Failed to read uploaded CSV file.');
    }
}
