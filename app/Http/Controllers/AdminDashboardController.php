<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Member;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $userStats = [
            'total' => User::query()->count(),
            'admins' => User::query()->where('role', 'admin')->count(),
            'bendaharas' => User::query()->where('role', 'user')->count(),
            'active' => User::query()->where('is_active', true)->count(),
            'inactive' => User::query()->where('is_active', false)->count(),
        ];

        $memberStats = [
            'total' => Member::query()->count(),
            'active' => Member::query()->where('status', 'active')->count(),
        ];

        $categoryStats = [
            'total' => Category::query()->count(),
            'income' => Category::query()->where('type', 'income')->count(),
            'expense' => Category::query()->where('type', 'expense')->count(),
        ];

        $logStats = [
            'total' => ActivityLog::query()->count(),
            'today' => ActivityLog::query()->whereDate('created_at', today())->count(),
        ];

        $recentLogs = ActivityLog::query()
            ->with('user')
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('admin.index', compact(
            'userStats',
            'memberStats',
            'categoryStats',
            'logStats',
            'recentLogs',
        ));
    }
}
