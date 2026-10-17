<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        try {
            $user->delete();
        } catch (Throwable $exception) {
            // `Model::delete()` hanya mendeklarasikan LogicException, tetapi lapisan
            // basis data dapat melempar QueryException (mis. pelanggaran FK 1451).
            $isBlockedByBookingHistory = $exception instanceof QueryException
                && ($exception->errorInfo[1] ?? null) === 1451;

            if (! $isBlockedByBookingHistory) {
                throw $exception;
            }

            // Akun masih ada (riwayat booking memblokir penghapusan):
            // kembalikan sesi login agar pengguna tetap masuk dan melihat pesan.
            Auth::login($user);

            return Redirect::route('profile.edit')->with(
                'error',
                'Akun tidak dapat dihapus karena masih memiliki riwayat booking.',
            );
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
