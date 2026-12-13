<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $activityLogs = $this->query($filters)
            ->paginate(20)
            ->withQueryString();

        $modules = ActivityLog::query()->distinct()->orderBy('module')->pluck('module');
        $actions = ActivityLog::query()->distinct()->orderBy('action')->pluck('action');
        $users = User::query()->orderBy('name')->get(['id', 'name']);

        return view('activity-logs.index', [
            'activityLogs' => $activityLogs,
            'modules' => $modules,
            'actions' => $actions,
            'users' => $users,
            'search' => $filters['search'],
            'module' => $filters['module'],
            'action' => $filters['action'],
            'userId' => $filters['user_id'],
            'from' => $filters['from'],
            'to' => $filters['to'],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $fileName = 'log-aktivitas-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Waktu', 'Pengguna', 'Modul', 'Aksi', 'Deskripsi', 'IP']);

            $this->query($filters)->chunk(500, function (Collection $logs) use ($handle): void {
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        $log->created_at?->format('d-m-Y H:i') ?? '',
                        $log->user?->name ?? 'Tidak diketahui',
                        $log->module,
                        $log->action,
                        $log->description,
                        $log->ip_address ?? '',
                    ]);
                }
            });

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{search: string, module: string, action: string, user_id: string, from: string, to: string}
     */
    private function filters(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return [
            'search' => trim((string) $request->query('search', '')),
            'module' => (string) $request->query('module', ''),
            'action' => (string) $request->query('action', ''),
            'user_id' => (string) $request->query('user_id', ''),
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
        ];
    }

    /**
     * @param  array{search: string, module: string, action: string, user_id: string, from: string, to: string}  $filters
     */
    private function query(array $filters): Builder
    {
        return ActivityLog::query()
            ->with('user')
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $query->where('description', 'like', "%{$filters['search']}%");
            })
            ->when($filters['module'] !== '', function (Builder $query) use ($filters): void {
                $query->where('module', $filters['module']);
            })
            ->when($filters['action'] !== '', function (Builder $query) use ($filters): void {
                $query->where('action', $filters['action']);
            })
            ->when($filters['user_id'] !== '', function (Builder $query) use ($filters): void {
                $query->where('user_id', $filters['user_id']);
            })
            ->when($filters['from'] !== '', function (Builder $query) use ($filters): void {
                $query->whereDate('created_at', '>=', $filters['from']);
            })
            ->when($filters['to'] !== '', function (Builder $query) use ($filters): void {
                $query->whereDate('created_at', '<=', $filters['to']);
            })
            ->latest('created_at');
    }
}
