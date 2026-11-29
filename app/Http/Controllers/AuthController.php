<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
  public function login(Request $request): JsonResponse
{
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

    return response()->json(['message' => 'Logged in.']);
}
         public function logout(Request $request): JsonResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out.']);
    }


}
