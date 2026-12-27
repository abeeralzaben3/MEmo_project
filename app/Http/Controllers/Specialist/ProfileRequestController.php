<?php

namespace App\Http\Controllers\Specialist;

use App\Models\SpecialistProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProfileRequestController
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'specialization' => ['required', 'string', 'max:150'],
            'qualification' => ['required', 'string', 'max:255'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:80'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'supporting_note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $data): void {
            $profile = $request->user()->specialistProfile()->lockForUpdate()->firstOrFail();
            if (SpecialistProfileRequest::where('specialist_id', $profile->id)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['profile_request' => 'You already have a request waiting for review.']);
            }

            $changes = array_intersect_key($data, SpecialistProfileRequest::FIELDS);
            $changes = array_filter($changes, fn ($value, string $field) => (string) $value !== (string) $profile->{$field}, ARRAY_FILTER_USE_BOTH);
            if (!$changes) {
                throw ValidationException::withMessages(['profile_request' => 'Change at least one profile field before submitting.']);
            }

            SpecialistProfileRequest::create([
                'specialist_id' => $profile->id,
                'proposed_changes' => $changes,
                'supporting_note' => $data['supporting_note'] ?? null,
            ]);
            User::where('role', 'admin')->where('status', 'active')->eachById(function (User $admin) use ($request) {
                $admin->memoNotifications()->create([
                    'title' => 'Specialist profile update',
                    'message' => $request->user()->full_name.' submitted changes. Review them in Specialists → Profile updates.',
                    'type' => 'specialist.profile.pending',
                ]);
            });
        }, 3);

        return redirect()->route('specialist.dashboard', ['screen' => 'profile'])
            ->with('profile_status', 'Profile changes sent for review.');
    }
}
