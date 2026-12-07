<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Redirect the authenticated user to their role-appropriate dashboard.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null && $user->role === Role::Admin) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('beranda');
    }
}
