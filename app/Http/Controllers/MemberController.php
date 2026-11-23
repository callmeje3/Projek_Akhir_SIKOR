<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $members = Member::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('full_name', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['active', 'inactive'], true), function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->orderBy('full_name')
            ->withCount('transactions')
            ->paginate(10)
            ->withQueryString();

        return view('members.index', compact('members', 'search', 'status'));
    }

    public function create(): View
    {
        return view('members.form', ['member' => new Member]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'nim' => ['required', 'string', 'max:20', 'unique:members,nim'],
            'phone' => ['nullable', 'string', 'max:20'],
            'position' => ['required', 'string', 'max:50'],
            'join_date' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $member = Member::query()->create($data);
        $this->recordActivity($request, 'created', 'member', "Anggota {$member->full_name} ditambahkan.");

        return redirect()->route('members.index')->with('success', 'Anggota berhasil ditambahkan.');
    }

    public function show(Member $member): View
    {
        $member->load(['transactions' => function (Builder $query): void {
            $query->with('category')->latest('transaction_date')->limit(10);
        }]);

        return view('members.show', compact('member'));
    }

    public function edit(Member $member): View
    {
        return view('members.form', compact('member'));
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'nim' => ['required', 'string', 'max:20', Rule::unique('members', 'nim')->ignore($member->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'position' => ['required', 'string', 'max:50'],
            'join_date' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $member->update($data);
        $this->recordActivity($request, 'updated', 'member', "Data anggota {$member->full_name} diperbarui.");

        return redirect()->route('members.index')->with('success', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Request $request, Member $member): RedirectResponse
    {
        if ($member->transactions()->exists()) {
            $member->update(['status' => 'inactive']);
            $this->recordActivity($request, 'deactivated', 'member', "Anggota {$member->full_name} dinonaktifkan.");

            return redirect()->route('members.index')->with('success', 'Anggota memiliki transaksi dan dinonaktifkan.');
        }

        $name = $member->full_name;
        $member->delete();
        $this->recordActivity($request, 'deleted', 'member', "Anggota {$name} dihapus.");

        return redirect()->route('members.index')->with('success', 'Anggota berhasil dihapus.');
    }
}
