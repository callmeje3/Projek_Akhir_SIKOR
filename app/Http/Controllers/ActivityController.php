<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreActivityRequest;
use App\Http\Requests\UpdateActivityRequest;
use App\Models\Activity;
use App\Models\ActivityDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $searchParameter = $request->query('search');
        $search = is_string($searchParameter) ? trim($searchParameter) : '';
        $statusParameter = $request->query('status');
        $status = is_string($statusParameter) ? $statusParameter : null;

        $activities = Activity::query()
            ->with('user')
            ->withCount(['documents', 'transactions'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['planned', 'ongoing', 'completed', 'cancelled'], true), function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('activities.index', compact('activities', 'search', 'status'));
    }

    public function create(): View
    {
        return view('activities.form', [
            'activity' => new Activity([
                'start_date' => today(),
                'status' => 'planned',
            ]),
        ]);
    }

    public function store(StoreActivityRequest $request): RedirectResponse
    {
        $activity = Activity::query()->create($request->validated() + [
            'user_id' => $request->user()->id,
        ]);

        $this->recordActivity($request, 'created', 'activity', "Kegiatan {$activity->name} ditambahkan.");

        return redirect()
            ->route('activities.show', $activity)
            ->with('success', 'Kegiatan berhasil ditambahkan.');
    }

    public function show(Activity $activity): View
    {
        $activity->load([
            'user',
            'documents' => fn (HasMany $query) => $query->with('uploadedBy')->orderByDesc('created_at')->orderByDesc('id'),
            'transactions' => fn (HasMany $query) => $query->with(['category', 'member'])->orderByDesc('transaction_date')->orderByDesc('id'),
        ]);

        return view('activities.show', compact('activity'));
    }

    public function edit(Activity $activity): View
    {
        return view('activities.form', compact('activity'));
    }

    public function update(UpdateActivityRequest $request, Activity $activity): RedirectResponse
    {
        $activity->update($request->validated());

        $this->recordActivity($request, 'updated', 'activity', "Kegiatan {$activity->name} diperbarui.");

        return redirect()
            ->route('activities.show', $activity)
            ->with('success', 'Kegiatan berhasil diperbarui.');
    }

    public function destroy(Request $request, Activity $activity): RedirectResponse
    {
        if ($activity->transactions()->where('status', 'active')->exists()) {
            return redirect()
                ->route('activities.show', $activity)
                ->with('error', 'Kegiatan tidak dapat dihapus karena masih memiliki transaksi aktif.');
        }

        $name = $activity->name;

        $activity->documents()->get()->each(function (ActivityDocument $document): void {
            Storage::disk('public')->delete($document->file_path);
        });

        $activity->delete();

        $this->recordActivity($request, 'deleted', 'activity', "Kegiatan {$name} dihapus.");

        return redirect()
            ->route('activities.index')
            ->with('success', 'Kegiatan berhasil dihapus.');
    }
}
