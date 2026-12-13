<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $users = User::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['active', 'inactive'], true), function (Builder $query) use ($status): void {
                $query->where('is_active', $status === 'active');
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => User::query()->count(),
            'admins' => User::query()->where('role', 'admin')->count(),
            'bendaharas' => User::query()->where('role', 'user')->count(),
            'active' => User::query()->where('is_active', true)->count(),
            'inactive' => User::query()->where('is_active', false)->count(),
        ];

        return view('users.index', compact('users', 'search', 'status', 'stats'));
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::query()->create(Arr::only($data, ['name', 'email', 'password', 'role', 'is_active']));
        $this->recordActivity($request, 'created', 'user', "Pengguna {$user->email} ditambahkan.");

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.form', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (auth()->id() === $user->id && ($data['role'] !== 'admin' || ! (bool) $data['is_active'])) {
            return back()->withErrors(['role' => 'Akun admin tidak dapat menurunkan role atau menonaktifkan dirinya sendiri.'])->withInput($request->except(['password', 'password_confirmation']));
        }

        $user->update(Arr::only($data, ['name', 'email', 'role', 'is_active']));

        if (! empty($data['password'])) {
            $user->update(['password' => $data['password']]);
        }

        $this->recordActivity($request, 'updated', 'user', "Data pengguna {$user->email} diperbarui.");

        return redirect()->route('users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        if ($user->is_active) {
            return back()->with('success', 'Pengguna sudah aktif.');
        }

        $user->update(['is_active' => true]);
        $this->recordActivity($request, 'reactivated', 'user', "Pengguna {$user->email} diaktifkan kembali.");

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil diaktifkan kembali.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        if (! $user->is_active) {
            return back()->with('success', 'Pengguna sudah nonaktif.');
        }

        $user->update(['is_active' => false]);
        $this->recordActivity($request, 'deactivated', 'user', "Pengguna {$user->email} dinonaktifkan.");

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dinonaktifkan.');
    }
}
