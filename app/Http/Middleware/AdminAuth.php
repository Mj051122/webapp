<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return redirect()->route('admin.login')
                ->withErrors(['auth' => 'Please login to access the admin panel.']);
        }

        $user = Auth::user();

        if (! $user->isActive() || ! $this->canAccessAdminPanel($user)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->withErrors(['auth' => 'This account is not allowed to access the admin panel.']);
        }

        return $next($request);
    }

    private function canAccessAdminPanel($user): bool
    {
        return $user->hasAnyRole([
            'Super Admin',
            'Manager',
            'Cashier',
            'Kitchen Staff',
            'Inventory Staff',
            'admin',
        ]) || $user->getAllPermissions()->isNotEmpty();
    }
}
