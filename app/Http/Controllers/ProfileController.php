<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Kelola profil mandiri; identitas akademik & peran paten tidak bisa diubah dari sini. */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        // Whitelist ketat: input liar seperti name/role/is_active lewat Inspect Element otomatis diabaikan.
        $updates = [
            'phone_number' => isset($validated['phone_number']) && trim($validated['phone_number']) !== ''
                ? trim($validated['phone_number'])
                : null,
        ];

        if ($request->hasFile('avatar')) {
            $newAvatarPath = $request->file('avatar')->store('avatars', 'public');

            // Hapus avatar lama agar disk public tidak menumpuk berkas tak terpakai.
            if ($user->avatar_path !== null && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            $updates['avatar_path'] = $newAvatarPath;
        }

        $user->update($updates);

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Informasi kontak dan foto profil berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->string('password')->toString(),
        ]);

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Kata sandi akun berhasil diperbarui.');
    }
}
