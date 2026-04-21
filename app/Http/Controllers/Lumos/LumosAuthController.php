<?php

namespace App\Http\Controllers\Lumos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LumosLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LumosAuthController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('lumos.auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LumosLoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();
        
        $user = Auth::guard('lumos')->user();
        
        // Redirect to dashboard - dashboard will handle role-based display
        return redirect()->route('lumos.dashboard');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('lumos')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('lumos.login');
    }
}

