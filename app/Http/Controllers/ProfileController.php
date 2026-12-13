<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit', ['user' => auth()->user()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        $passwordChanged = ! empty($data['password']);

        if ($passwordChanged) {
            $user->update(['password' => $data['password']]);
        }

        $this->recordActivity(
            $request,
            'updated',
            'profile',
            $passwordChanged
                ? 'Profil pengguna dan kata sandi diperbarui.'
                : 'Profil pengguna diperbarui.'
        );

        return redirect()->route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }
}
