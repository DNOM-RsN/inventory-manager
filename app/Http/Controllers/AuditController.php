<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = ActivityLog::with('user');

            if ($request->filled('user_id')) {
                $query->where('user_id', $request->user_id);
            }

            if ($request->filled('module')) {
                $query->where('module', $request->module);
            }

            if ($request->filled('start_date')) {
                $query->whereDate('created_at', '>=', $request->start_date);
            }

            if ($request->filled('end_date')) {
                $query->whereDate('created_at', '<=', $request->end_date);
            }

            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->editColumn('created_at', function ($log) {
                    return $log->created_at->format('d M Y, h:i A');
                })
                ->addColumn('user_name', function ($log) {
                    $avatar = $log->user && $log->user->avatar 
                        ? '<img src="'.asset('storage/'.$log->user->avatar).'" class="w-6 h-6 rounded-full object-cover">'
                        : '<div class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-[10px] text-gray-500">'.($log->user ? substr($log->user->name, 0, 1) : '?').'</div>';
                    
                    return '<div class="flex items-center gap-2">' . $avatar . ($log->user->name ?? 'Sistema / Desconocido') . '</div>';
                })
                ->editColumn('action', function ($log) {
                    $badgeClasses = match ($log->action) {
                        'create' => 'bg-green-50 text-green-700 ring-green-600/20',
                        'update' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
                        'delete' => 'bg-red-50 text-red-700 ring-red-600/20',
                        'login' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
                        'logout' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                        default => 'bg-gray-50 text-gray-600 ring-gray-500/10',
                    };
                    return '<span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset '.$badgeClasses.'">'.strtoupper($log->action).'</span>';
                })
                ->addColumn('actions', function ($log) {
                    if ($log->properties) {
                        return '<button type="button" onclick="window.openAuditModal('.htmlspecialchars(json_encode($log)).')" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-50 text-gray-500 hover:bg-brand-50 hover:text-brand-600 dark:bg-white/[0.03] dark:hover:bg-brand-500/20 dark:hover:text-brand-400 transition-colors"><span class="material-symbols-outlined text-lg">visibility</span></button>';
                    }
                    return '<span class="text-gray-300 dark:text-gray-700">-</span>';
                })
                ->rawColumns(['user_name', 'action', 'actions'])
                ->make(true);
        }

        return view('pages.audit.index', [
            'title' => 'Auditoría de Sistema',
            'modules' => ActivityLog::distinct()->pluck('module')->filter()->toArray(),
            'users' => \App\Models\User::all(),
        ]);
    }
}
