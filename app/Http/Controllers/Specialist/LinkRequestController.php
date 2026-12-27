<?php

namespace App\Http\Controllers\Specialist;

use App\Models\Child;
use App\Models\SpecialistLinkRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LinkRequestController
{
    public function review(Request $request, int $linkRequest): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:accept,decline'],
            'rejection_reason' => ['required_if:decision,decline', 'nullable', 'string', 'max:500'],
        ]);
        $decision = $data['decision'];
        $reason = $decision === 'decline' ? $data['rejection_reason'] : null;
        $specialist = $request->user()->specialistProfile;
        $requests = SpecialistLinkRequest::where('specialist_id', $specialist->id);
        $childId = (clone $requests)->findOrFail($linkRequest)->child_id;

        DB::transaction(function () use ($reason, $requests, $linkRequest, $decision, $childId) {
            $child = Child::query()->lockForUpdate()->findOrFail($childId);
            $item = (clone $requests)->lockForUpdate()->findOrFail($linkRequest);
            abort_unless($item->status === 'pending', 409, 'This request has already been reviewed.');
            $accepted = $decision === 'accept';
            if ($accepted) {
                abort_unless($child->parents()->whereKey($item->parent_id)->where('role', 'parent')->where('status', 'active')->exists(),
                    422, 'The requesting parent is no longer linked to this child.');
            }
            $item->update(['rejection_reason'=>$reason, 'rejected_by_role'=>$reason !== null ? 'specialist' : null,
                'status' => $accepted ? 'awaiting_admin' : 'declined', 'specialist_reviewed_at' => now()]);

            if ($accepted) {
                User::where('role', 'admin')->where('status', 'active')->eachById(function (User $admin) {
                    $admin->memoNotifications()->create([
                        'type' => 'specialist.link.admin_review',
                        'title' => 'Specialist link ready for approval',
                        'message' => 'A specialist accepted a family request. Review it in Specialist Link Requests.',
                    ]);
                });
            }

            $item->parent->memoNotifications()->create([
                'type' => 'specialist.link.reviewed:'.$childId,
                'title' => $accepted ? 'Specialist accepted your request' : 'Specialist declined your request',
                'message' => $accepted ? 'Your request is now awaiting admin approval.' : 'The specialist declined the link request.',
            ]);
        }, 3);

        return redirect()->route('specialist.dashboard', ['screen' => 'link-requests'])
            ->with('linkRequestStatus', $decision === 'accept' ? 'Request sent to the admin.' : 'Request declined.');
    }
}
