<?php

namespace App\Http\Controllers\Admin;

use App\Models\SpecialistProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SpecialistProfileRequestController
{
    public function index(): View
    {
        return view('admin.specialist-profile-requests', [
            'profileRequests' => SpecialistProfileRequest::with('specialist.user')
                ->where('status', 'pending')->oldest('id')->paginate(20),
        ]);
    }

    public function review(Request $request, SpecialistProfileRequest $profileRequest): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected']]);
        $decision = $data['decision'];

        $reviewed = DB::transaction(function () use ($request, $profileRequest, $decision): bool {
            $pending = SpecialistProfileRequest::query()->lockForUpdate()->findOrFail($profileRequest->id);
            if ($pending->status !== 'pending') {
                return false;
            }

            $profile = $pending->specialist()->lockForUpdate()->firstOrFail();
            if ($decision === 'approved') {
                $profile->update(array_intersect_key($pending->proposed_changes, SpecialistProfileRequest::FIELDS));
            }

            $pending->status = $decision;
            $pending->reviewed_by = $request->user()->id;
            $pending->reviewed_at = now();
            $pending->save();
            $profile->user->memoNotifications()->create([
                'title' => 'Profile update '. $decision,
                'message' => $decision === 'approved' ? 'Your approved changes are now on your profile.' : 'Your profile update request was rejected.',
                'type' => 'profile.request:'.$pending->id,
            ]);

            return true;
        }, 3);

        if ($request->expectsJson()) {
            abort_unless($reviewed, 409, 'This request has already been reviewed.');
            return response()->json(['status' => $decision]);
        }

        return redirect()->route('admin.specialist-profile-requests')
            ->with('profile_status', $reviewed ? "Profile request {$decision}." : 'This request has already been reviewed.');
    }
}
