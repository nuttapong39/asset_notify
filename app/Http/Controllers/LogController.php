<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function index(Request $request)
    {
        $filterSuccess = $request->input('success', '');   // '1'|'0'|''
        $filterResend  = $request->input('resend',  '');   // '1'|'0'|''
        $filterOrder   = $request->input('order',   '');   // order_id search
        $filterStatus  = $request->input('status',  '');   // SUCCESS|ORDER|CANCEL

        $query = NotificationLog::query()->orderByDesc('sent_at');

        if ($filterSuccess !== '') {
            $query->where('is_success', (bool) $filterSuccess);
        }
        if ($filterResend !== '') {
            $query->where('is_resend', (bool) $filterResend);
        }
        if ($filterOrder) {
            $query->where('order_id', 'like', "%{$filterOrder}%");
        }
        if ($filterStatus) {
            $query->where('status', $filterStatus);
        }

        $logs = $query->paginate(30)->withQueryString();

        // Summary counts
        $totalSent    = NotificationLog::count();
        $totalSuccess = NotificationLog::where('is_success', true)->count();
        $totalFail    = NotificationLog::where('is_success', false)->count();
        $totalResend  = NotificationLog::where('is_resend', true)->count();

        return view('logs.index', compact(
            'logs',
            'totalSent', 'totalSuccess', 'totalFail', 'totalResend',
            'filterSuccess', 'filterResend', 'filterOrder', 'filterStatus'
        ));
    }
}
