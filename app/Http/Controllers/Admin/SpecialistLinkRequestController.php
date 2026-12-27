<?php

namespace App\Http\Controllers\Admin;

use App\Models\Child;
use App\Models\ChildSpecialist;
use App\Models\Specialist;
use App\Models\SpecialistLinkRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SpecialistLinkRequestController
{
    public function index(): View
    {
        $requests = SpecialistLinkRequest::where('status', 'awaiting_admin')
            ->with('child.user', 'specialist.user', 'parent')->oldest()->paginate(20);

        return view('admin.specialist-link-requests', compact('requests'));
    }

    public function review(Request $request, SpecialistLinkRequest $linkRequest): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,declined'],
            'rejection_reason' => ['required_if:decision,declined', 'nullable', 'string', 'max:500'],
        ]);
        $decision = $data['decision'];
        $reason = $decision === 'declined' ? $data['rejection_reason'] : null;

        DB::transaction(function () use ($reason, $request, $linkRequest, $decision) {
            $child = Child::query()->lockForUpdate()->findOrFail($linkRequest->child_id);
            $item = SpecialistLinkRequest::query()->lockForUpdate()->findOrFail($linkRequest->id);
            abort_unless($item->status === 'awaiting_admin', 409, 'The request must be accepted by the specialist and awaiting admin review.');

            if ($decision === 'approved') {
                abort_unless($child->parents()->whereKey($item->parent_id)->where('role', 'parent')->where('status', 'active')->exists(), 422, 'The requesting parent is no longer linked to the child.');
                abort_unless($child->user->status === 'active', 422, 'This child account is inactive.');
                abort_unless(Specialist::directoryVisible()->whereKey($item->specialist_id)->exists(), 422, 'This specialist is no longer available.');
                ChildSpecialist::firstOrCreate([
                    'child_id' => $child->id, 'specialist_id' => $item->specialist_id, 'status' => 'active', 'ended_at' => null,
                ], ['assigned_at' => now()]);
            }

            $item->update(['rejection_reason'=>$reason, 'rejected_by_role'=>$reason !== null ? 'admin' : null,
                'status' => $decision, 'reviewed_by' => $request->user()->id]);
            $item->parent->memoNotifications()->create([
                'type' => 'specialist.link.reviewed:'.$child->id,
                'title' => 'Specialist request '.ucfirst($decision),
                'message' => "{$item->specialist->user->full_name}’s link request was {$decision}.",
            ]);
            $item->specialist->user->memoNotifications()->create([
                'type' => 'specialist.link.reviewed:'.$child->id,
                'title' => 'Specialist link '.ucfirst($decision),
                'message' => "The admin {$decision} your link request for {$child->user->full_name}.",
            ]);
        }, 3);

        if ($request->expectsJson()) {
            return response()->json(['status' => $decision]);
        }

        return redirect()->route('admin.specialist-link-requests')->with('status', 'Link request reviewed.');
    }
}
