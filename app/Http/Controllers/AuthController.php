<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['The sign-in details are invalid or the account is unavailable.'],
            ]);
        }

        $request->session()->regenerate();

        return response()->json(['message' => 'Logged in.']);
    }

    public function landingLogin(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:72'],
        ]);

        if (strlen($credentials['password']) > 72) {
            throw ValidationException::withMessages([
                'password' => ['The password must not exceed 72 bytes.'],
            ]);
        }

        $credentials['status'] = 'active';

        if (!Auth::guard('web')->attemptWhen($credentials, function (User $user): bool {
            if ($user->role === 'parent') {
                return true;
            }

            if ($user->role !== 'specialist') {
                return false;
            }

            $status = $user->specialistProfile?->verification_status;

            if ($status === 'pending') {
                throw ValidationException::withMessages([
                    'email' => ['Your specialist application is pending review.'],
                ]);
            }

            if ($status === 'rejected') {
                throw ValidationException::withMessages([
                    'email' => ['Your specialist application was rejected. '.$user->specialistProfile->verification_note],
                ]);
            }

            return $status === 'approved';
        })) {
            throw ValidationException::withMessages([
                'email' => ['The sign-in details are invalid or the account is unavailable.'],
            ]);
        }

        $request->session()->regenerate();

        return response()->json([
            'message' => 'Logged in.',
            'csrf_token' => $request->session()->token(),
            'redirect' => route($request->user('web')->role === 'parent' ? 'family.space' : 'specialist.dashboard'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out.']);
    }
}
