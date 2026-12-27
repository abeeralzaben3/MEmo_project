<?php

namespace App\Http\Controllers\Family;

use App\Models\Child;
use App\Models\ChildSpecialist;
use App\Models\Specialist;
use App\Models\SpecialistLinkRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SpecialistDirectoryController
{
    public function index(Request $request): View
    {
        $parent = $request->user();
        abort_unless($parent?->role === 'parent' && $parent->status === 'active', 403);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'specialty' => ['nullable', 'string', 'max:150'], 'child' => ['nullable', 'integer']]);
        $children = $parent->children()->with('user:id,full_name')->orderBy('children.id')->get();
        $selected = isset($filters['child']) ? $children->find($filters['child']) : $children->first();
        abort_if(isset($filters['child']) && !$selected, 404);
        $directory = Specialist::directoryVisible();
        $specialties = (clone $directory)->whereNotNull('specialization')->distinct()->orderBy('specialization')->pluck('specialization');
        $search = $filters['q'] ?? '';
        $specialty = $filters['specialty'] ?? '';
        $providers = $directory->with('user:id,full_name', 'availability')
            ->when($specialty !== '', fn (Builder $query) => $query->where('specialization', $specialty))
            ->when($search !== '', function (Builder $query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(fn (Builder $match) => $match->where('specialization', 'like', $term)
                    ->orWhere('bio', 'like', $term)->orWhereHas('user', fn (Builder $user) => $user->where('full_name', 'like', $term)));
            })
            ->orderBy('specialization')->orderBy('id')->paginate(12)->withQueryString();
        $links = $selected ? ChildSpecialist::where('child_id', $selected->id)->where('status', 'active')
            ->whereNull('ended_at')->whereIn('specialist_id', $providers->getCollection()->modelKeys())->pluck('id', 'specialist_id') : collect();
        $requests = $selected ? SpecialistLinkRequest::where('child_id', $selected->id)
            ->whereIn('specialist_id', $providers->getCollection()->modelKeys())->pluck('status', 'specialist_id') : collect();

        return view('family.specialists', compact('children', 'selected', 'specialties', 'providers', 'links', 'requests', 'search', 'specialty'));
    }

    public function store(Request $request, int $specialist): RedirectResponse
    {
        $parent = $request->user();
        abort_unless($parent?->role === 'parent' && $parent->status === 'active', 403);
        $data = $request->validate(['child_id' => ['required', 'integer']]);

        $message = DB::transaction(function () use ($parent, $specialist, $data) {
            $child = $parent->children()->findOrFail($data['child_id']);
            Child::query()->lockForUpdate()->findOrFail($child->id);
            $provider = Specialist::directoryVisible()->with('user')->findOrFail($specialist);
            if (ChildSpecialist::where('child_id', $child->id)->where('specialist_id', $provider->id)
                ->where('status', 'active')->whereNull('ended_at')->exists()) {
                return 'This specialist is already linked to the selected child.';
            }

            $linkRequest = SpecialistLinkRequest::firstOrNew(['child_id' => $child->id, 'specialist_id' => $provider->id]);
            if ($linkRequest->exists && in_array($linkRequest->status, ['pending', 'awaiting_admin'], true)) {
                return 'There is already a request awaiting approval.';
            }

            $linkRequest->created_at = now();
            $linkRequest->fill(['rejection_reason'=>null, 'rejected_by_role'=>null, 'parent_id' => $parent->id, 'status' => 'pending', 'reviewed_by' => null, 'specialist_reviewed_at' => null])->save();
            $provider->user->memoNotifications()->create([
                'type' => 'specialist.link.requested',
                'title' => 'New link request',
                'message' => 'A family requested to link with you. Review the request to send it to an admin.',
            ]);

            return 'Link request sent to the specialist.';
        }, 3);

        return redirect()->route('family.specialists', ['child' => $data['child_id']])->with('familyStatus', $message);
    }
}
