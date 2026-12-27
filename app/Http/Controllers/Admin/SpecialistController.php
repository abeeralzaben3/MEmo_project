<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Specialist;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;


class SpecialistController extends Controller
{
    public function index(Request $request): JsonResponse
    {
         $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
        ]);

         $query = Specialist::query()
            ->with('user:id,full_name,email')
            ->latest('created_at')
            ->orderByDesc('id');
             if (isset($filters['status'])) {
            $query->where('verification_status', $filters['status']);
        }

        return response()->json($query->get([
            'id', 'user_id', 'specialization', 'verification_status', 'created_at',
        ]));
        
    }

    public function show(Specialist $specialist): JsonResponse
    {
        $specialist->load('user:id,full_name,email');

        return response()->json([
            ...$specialist->only([
                'id', 'specialization', 'qualification', 'experience_years', 'bio',
                'credential_type', 'credential_issuer', 'license_number',
                'license_expires_at', 'verification_status', 'verified_by',
                'verified_at', 'verification_note', 'approved_scope', 'created_at',
            ]),
            'user' => $specialist->user,
            'has_credential' => $this->hasCredential($specialist),
        ]);
    }

    public function credential(Specialist $specialist): StreamedResponse
    {
        abort_unless($this->hasCredential($specialist), 404, 'Credential not found.');

        return Storage::disk('local')->download(
            $specialist->credential_document_path,
            null,
            ['Cache-Control' => 'private, no-store'],
        );
    }

    public function updateVerification(Request $request, Specialist $specialist): JsonResponse
    {
        $data = $request->validate([
            'verification_status' => ['required', Rule::in(['approved', 'rejected'])],
            'verification_note' => ['required_if:verification_status,rejected', 'nullable', 'string', 'max:2000'],
            'approved_scope' => [
                'required_if:verification_status,approved', 'nullable', 'string', 'max:255',
            ], 
        ]);

        $reviewed = DB::transaction(function () use ($request, $specialist, $data) {
            $application = Specialist::query()->lockForUpdate()->findOrFail($specialist->id);
            $approved = $data['verification_status'] === 'approved';

            abort_unless($application->verification_status === 'pending', 409, 'Application already reviewed.');

            if ($approved && !$this->hasCredential($application)) {
                throw ValidationException::withMessages([
                    'credential' => ['A credential document is required for approval.'],
                ]);
            }
             $application->verification_status = $data['verification_status'];
            $application->verified_by = $request->user()->id;
            $application->verified_at = now();
            $application->verification_note = $data['verification_note'] ?? null;
            $application->approved_scope = $approved ? $data['approved_scope'] : null;
            $application->save();
            $application->user->memoNotifications()->create([
                'title' => $approved ? 'Specialist application approved' : 'Specialist application rejected',
                'message' => $approved ? 'Approved scope: '.$application->approved_scope : $application->verification_note,
                'type' => 'specialist.verification.'.$application->verification_status,
            ]);

            return $application;
        });

         return response()->json($reviewed->only([
            'id', 'verification_status', 'verified_by', 'verified_at',
            'verification_note', 'approved_scope',
        ]));
    }

     private function hasCredential(Specialist $specialist): bool
    {
        $path = $specialist->credential_document_path;

        return filled($path) && Storage::disk('local')->exists($path);
    }  

       

        
    }

