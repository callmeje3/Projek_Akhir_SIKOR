<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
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

        return view('users.index', compact('users', 'search', 'status'));
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'user'])],
            'is_active' => ['required', 'boolean'],
        ]);

        $user = User::query()->create(Arr::only($data, ['name', 'email', 'password', 'role', 'is_active']));
        $this->recordActivity($request, 'created', 'user', "Pengguna {$user->email} ditambahkan.");

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'user'])],
            'is_active' => ['required', 'boolean'],
        ]);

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
