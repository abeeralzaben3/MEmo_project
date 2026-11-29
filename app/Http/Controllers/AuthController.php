<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;

class AuthController extends Controller
{
public function login(Request $request): JsonResponse|RedirectResponse{
    $credentials = $request->validate([
        'email' => ['required', 'email', 'max:150'],
        'password' => ['required', 'string', 'max:72'],
    ]);

    $credentials['role'] = 'admin';
    $credentials['status'] = 'active';

    if (! Auth::attempt($credentials)) {
        throw ValidationException::withMessages([
            'email' => ['The sign-in details are invalid or the account is unavailable.'],
        ]);
    }

    $request->session()->regenerate();

   if ($request->expectsJson()) {
    return response()->json(['message' => 'Logged in.']);
}

return redirect()->route('admin.dashboard');
}
        public function logout(Request $request): JsonResponse|RedirectResponse
{
    Auth::logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    if ($request->expectsJson()) {
        return response()->json(['message' => 'Logged out.']);
    }

    return redirect()->route('login');
}

}
