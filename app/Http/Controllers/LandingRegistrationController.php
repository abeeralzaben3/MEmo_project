<?php

namespace App\Http\Controllers;

use App\Models\Specialist;
use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class LandingRegistrationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        try {
            return $this->register($request);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'Memo could not complete your request. Please try again.'], 500);
        }
    }

    private function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'username' => ['required', 'alpha_dash', 'max:100', 'unique:users,username'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:parent,specialist'],
            'specialization' => ['exclude_unless:role,specialist', 'required', 'string', 'max:150'],
            'qualification' => ['exclude_unless:role,specialist', 'required', 'string', 'max:255'],
            'experience_years' => ['exclude_unless:role,specialist', 'required', 'integer', 'between:0,4294967295'],
            'bio' => ['exclude_unless:role,specialist', 'nullable', 'string', 'max:10000'],
            'credential' => ['exclude_unless:role,specialist', 'required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:5120'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72) {
                        $fail('The password must not exceed 72 bytes.');
                    }
                },
            ],
        ]);

        $isSpecialist = $data['role'] === 'specialist';
        $credentialPath = null;

        if (isset($data['credential'])) {
            $credentialPath = $data['credential']->store('specialist-credentials', 'local');

            if ($credentialPath === false) {
                throw ValidationException::withMessages([
                    'credential' => ['The credential could not be saved. Please try again.'],
                ]);
            }
        }

        try {
            DB::transaction(function () use ($data, $isSpecialist, $credentialPath): void {
                $user = new User([
                    'full_name' => $data['full_name'],
                    'email' => $data['email'],
                    'username' => $data['username'],
                    'phone' => $data['phone'] ?? null,
                    'password' => Hash::make($data['password']),
                ]);
                $user->role = $data['role'];
                $user->status = 'active';
                $user->save();

                if ($isSpecialist) {
                    $profile = new Specialist([
                        'specialization' => $data['specialization'],
                        'qualification' => $data['qualification'],
                        'experience_years' => $data['experience_years'],
                        'bio' => $data['bio'] ?? null,
                    ]);
                    $profile->verification_status = 'pending';
                    $profile->credential_document_path = $credentialPath;
                    $user->specialistProfile()->save($profile);
                    User::where('role', 'admin')->where('status', 'active')->eachById(function (User $admin) use ($user) {
                        $admin->memoNotifications()->create([
                            'title' => 'New specialist application',
                            'message' => $user->full_name.' submitted credentials for review.',
                            'type' => 'specialist.verification.pending',
                        ]);
                    });
                }
            });
        } catch (Throwable $exception) {
            if ($credentialPath !== null) {
                Storage::disk('local')->delete($credentialPath);
            }

            if ($exception instanceof UniqueConstraintViolationException) {
                $errors = [];
                foreach (['email', 'username'] as $field) {
                    if (User::where($field, $data[$field])->exists()) {
                        $errors[$field] = [__('validation.unique', ['attribute' => $field])];
                    }
                }
                if ($errors) {
                    throw ValidationException::withMessages($errors);
                }
            }

            throw $exception;
        }

        if ($isSpecialist) {
            return response()->json([
                'message' => 'Your specialist application is pending review. You can log in once it is approved.',
                'verification_status' => 'pending',
            ], 201);
        }

        return response()->json([
            'message' => 'Your account was created. You can now log in.',
        ], 201);
    }
}
