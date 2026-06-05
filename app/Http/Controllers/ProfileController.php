<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function index()
    {
        return view('pages.profile', [
            'user' => Auth::user(),
            'title' => 'Perfil de Usuario',
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|max:2048', // 2MB Max
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar) {
                if (\Illuminate\Support\Facades\File::exists(public_path($user->avatar))) {
                    \Illuminate\Support\Facades\File::delete(public_path($user->avatar));
                }
            }

            $path = app(\App\Services\MediaService::class)->savePublicly(
                $request->file('avatar'),
                'avatars',
                'avatar_'.Auth::id().'_'.time().'.'.$request->file('avatar')->extension()
            );
            $user->update(['avatar' => $path]);
        }

        return back()->with('success', 'Foto de perfil actualizada correctamente.');
    }
}
