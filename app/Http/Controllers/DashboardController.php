<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Subscriber;
use App\Models\Ticket;
use App\Models\Payment;
use App\Models\Invoice;
use App\Models\SubscriberDataUsage;
use App\Models\Olt;
use App\Models\MikrotikRouter;
use App\Models\AcsDevice;
use App\Models\ConnectionLead;
use App\Models\HrAttendance;
use App\Models\OltDiscoveredOnu;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if ($user && in_array($user->role, ['reseller', 'lco'])) {
            $userIds = [$user->id];
            
            if ($user->role === 'reseller') {
                $lcoIds = \App\Models\Lco::where('reseller_id', $user->id)->pluck('user_id')->toArray();
                $userIds = array_merge($userIds, $lcoIds);
            }
            
            $now = Carbon::now()->format('Y-m-d');
            $totalSubscribers = Subscriber::whereIn('user_id', $userIds)->count();
            
            $activeSubscribers = Subscriber::whereIn('user_id', $userIds)
                ->where('status', 'Active')
                ->where(function($q) use ($now) {
                    $q->whereNull('expiry_date')
                      ->orWhere('expiry_date', '>=', $now);
                })->count();
                
            $suspendedSubscribers = Subscriber::whereIn('user_id', $userIds)
                ->where(function($q) use ($now) {
                    $q->whereIn('status', ['Suspended', 'Expired'])
                      ->orWhere(function($subQ) use ($now) {
                          $subQ->where('status', 'Active')
                               ->whereNotNull('expiry_date')
                               ->where('expiry_date', '<', $now);
                      });
                })->count();
                
            $totalRevenue = Subscriber::whereIn('user_id', $userIds)->where('status', 'Active')->sum('monthly_price');
            
            return view('customer_dashboard', compact('totalSubscribers', 'activeSubscribers', 'suspendedSubscribers', 'totalRevenue'));
        }

        $totalDevicesCount = Device::count();
        $onlineCount = Device::where('status', 'Online')->count();
        $offlineCount = Device::where('status', '!=', 'Online')->count();
        
        $now = Carbon::now()->format('Y-m-d');
        
        $activeSubStats = Subscriber::where('status', 'Active')
            ->where(function($q) use ($now) {
                $q->whereNull('expiry_date')
                  ->orWhere('expiry_date', '>=', $now);
            })
            ->selectRaw('COUNT(*) as total_active, COALESCE(SUM(monthly_price), 0) as total_revenue')
            ->first();
        $totalActiveSubscribers = $activeSubStats->total_active ?? 0;
        $monthlyRevenue = $activeSubStats->total_revenue ?? 0;
        
        $totalSubscribersCount = Subscriber::count();
        $suspendedSubscribersCount = Subscriber::whereIn('status', ['Suspended', 'Expired'])->count();
            
        $openTickets = Ticket::whereNotIn('status', ['Closed', 'Resolved'])->count();
        
        $recentPayments = Payment::with('subscriber')->orderBy('created_at', 'desc')->take(5)->get();
        $recentSubscribers = Subscriber::orderBy('created_at', 'desc')->take(5)->get();
        
        $unpaidInvoices = Invoice::whereNotIn('status', ['Paid'])
            ->selectRaw('COUNT(*) as unpaid_count, COALESCE(SUM(total_amount), 0) as unpaid_sum')
            ->first();
        $unpaidInvoicesCount = $unpaidInvoices->unpaid_count ?? 0;
        $unpaidInvoicesSum = $unpaidInvoices->unpaid_sum ?? 0;
        
        $todayUsage = SubscriberDataUsage::where('date', $now)
            ->selectRaw('COALESCE(SUM(download_bytes), 0) as total_download, COALESCE(SUM(upload_bytes), 0) as total_upload')
            ->first();
        $todayDownload = $todayUsage->total_download ?? 0;
        $todayUpload = $todayUsage->total_upload ?? 0;
        
        $planDistribution = DB::table('subscribers')
            ->join('plans', 'subscribers.plan_id', '=', 'plans.id')
            ->select('plans.plan_name', DB::raw('COUNT(subscribers.id) as count'))
            ->where('subscribers.status', 'Active')
            ->groupBy('plans.plan_name')
            ->orderByDesc('count')
            ->take(5)
            ->get();
            
        $expiringSoon = Subscriber::with('plan')
            ->where('status', 'Active')
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [$now, Carbon::now()->addDays(3)->format('Y-m-d')])
            ->orderBy('expiry_date', 'asc')
            ->take(5)
            ->get();
            
        $hardwareOlt = Olt::count();
        $hardwareMikrotik = MikrotikRouter::count();
        $acsDevicesCount = AcsDevice::count();

        // 6-Month Subscriber and Collections Trend
        $trendMonths = [];
        $trendSubscribers = [];
        $trendRevenue = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthObj = Carbon::now()->subMonths($i);
            $mStart = $monthObj->copy()->startOfMonth()->format('Y-m-d');
            $mEnd = $monthObj->copy()->endOfMonth()->format('Y-m-d');
            $mLabel = $monthObj->format('M Y');

            $subCount = Subscriber::whereDate('created_at', '<=', $mEnd)->count();
            $collSum = Payment::whereBetween('date', [$mStart, $mEnd])->sum('amount');

            $trendMonths[] = $mLabel;
            $trendSubscribers[] = $subCount;
            $trendRevenue[] = round((float)$collSum, 2);
        }

        $analyticsData = \App\Http\Controllers\Api\DeviceApiController::getAnalyticsData();
        $outagesData = \App\Http\Controllers\Api\DeviceApiController::getStatusData();

        // Live Field Operations, Online Leads & Optical Health
        $pendingLeadsCount = ConnectionLead::whereIn('status', ['new', 'contacted', 'feasible'])->count();
        $recentPendingLeads = ConnectionLead::with(['zone', 'assignedEngineer'])
            ->whereIn('status', ['new', 'contacted', 'feasible'])
            ->orderByDesc('id')
            ->take(4)
            ->get();

        $onDutyStaffQuery = HrAttendance::with('user')
            ->whereDate('work_date', $now)
            ->whereNotNull('check_in_at')
            ->whereNull('check_out_at');
        $onDutyStaffCount = (clone $onDutyStaffQuery)->count();
        $onDutyStaff = $onDutyStaffQuery->orderByDesc('check_in_at')->take(4)->get();

        $criticalOnuQuery = OltDiscoveredOnu::with(['olt', 'subscriber'])
            ->where(function ($q) {
                $q->where('los_alarm', true)
                    ->orWhere('dying_gasp', true)
                    ->orWhereIn('oper_status', ['los', 'offline', 'down', 'dying_gasp'])
                    ->orWhereIn('status', ['los', 'offline']);
            });
        $criticalOpticalCount = (clone $criticalOnuQuery)->count();
        $criticalOpticalOnus = $criticalOnuQuery->orderByDesc('updated_at')->take(5)->get();

        return view('dashboard', compact(
            'totalDevicesCount', 'onlineCount', 'offlineCount', 
            'totalActiveSubscribers', 'totalSubscribersCount', 'suspendedSubscribersCount',
            'monthlyRevenue', 'openTickets', 
            'recentPayments', 'recentSubscribers',
            'unpaidInvoicesCount', 'unpaidInvoicesSum',
            'todayDownload', 'todayUpload',
            'planDistribution', 'expiringSoon',
            'hardwareOlt', 'hardwareMikrotik', 'acsDevicesCount',
            'trendMonths', 'trendSubscribers', 'trendRevenue',
            'analyticsData', 'outagesData',
            'pendingLeadsCount', 'recentPendingLeads',
            'onDutyStaffCount', 'onDutyStaff',
            'criticalOpticalCount', 'criticalOpticalOnus'
        ));
    }
}

