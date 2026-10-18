<?php

namespace App\Http\Controllers;

use App\Models\InAppNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class NotifikasiController extends Controller
{
    public function index(): View
    {
        $notifications = Auth::user()->inAppNotifications()->latest('id')->get();

        return view('pelanggan.notifikasi', compact('notifications'));
    }

    public function baca(InAppNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        $notification->update(['dibaca' => true]);

        return redirect()->route('notifikasi.index');
    }
}
