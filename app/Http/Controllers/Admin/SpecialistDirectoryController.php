<?php

namespace App\Http\Controllers\Admin;

use App\Models\Child;
use App\Models\Specialist;
use App\Models\SpecialistProfileRequest;
use App\Models\SpecialistLinkRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SpecialistDirectoryController
{
    public function __invoke(Request $request): JsonResponse
    {
        $children = $request->input('tab') === 'children';
        $filters = $request->validate([
            'tab' => ['sometimes', 'in:specialists,children,updates'],
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in($children ? ['awaiting_admin', 'linked', 'declined'] : ['pending', 'approved', 'rejected'])],
            'specialization' => ['nullable', 'string', 'max:150'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        if (($filters['tab'] ?? '') === 'updates') {
            $requests = SpecialistProfileRequest::where('status', 'pending')->with('specialist.user:id,full_name,email')
                ->when($filters['specialization'] ?? null, fn ($q, $value) => $q->whereHas('specialist', fn ($s) => $s->where('specialization', $value)))
                ->when($filters['search'] ?? null, fn ($q, $term) => $q->whereHas('specialist.user', fn ($u) =>
                    $u->where(fn ($user) => $user->where('full_name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))))
                ->oldest('id')->paginate(20)->through(function ($item) {
                    $profile = $item->specialist;
                    $changes = [];
                    foreach (array_intersect_key($item->proposed_changes, SpecialistProfileRequest::FIELDS) as $field => $value) {
                        $changes[] = ['label' => SpecialistProfileRequest::FIELDS[$field], 'current' => $profile->{$field}, 'proposed' => $value];
                    }
                    return [
                        'id' => $item->id, 'specialist' => $profile->user->full_name, 'email' => $profile->user->email,
                        'changes' => $changes, 'note' => $item->supporting_note, 'date' => $item->created_at, 'status' => $item->status,
                    ];
                });
            return $this->directoryResponse($requests);
        }

        $query = $children ? $this->links() : DB::table('specialists as s')
            ->select('s.id', 's.created_at as date', 's.verification_status as status', 'u.email');
        $query->join('users as u', 'u.id', '=', 's.user_id')
            ->addSelect('u.full_name as specialist', 's.specialization');
        if (isset($filters['status'])) {
            $query->where($children ? 'l.status' : 's.verification_status', $filters['status']);
        }
        if (isset($filters['specialization'])) {
            $query->where('s.specialization', $filters['specialization']);
        }
        if (isset($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($term, $children) {
                $q->where('u.full_name', 'like', $term);
                if ($children) {
                    $q->orWhere('kid.full_name', 'like', $term)->orWhere('parent.full_name', 'like', $term)
                        ->orWhereExists(fn ($p) => $p->selectRaw('1')->from('parent_child as pc')
                            ->join('users as guardian', 'pc.parent_id', '=', 'guardian.id')
                            ->whereColumn('pc.child_id', 'l.child_id')->where('guardian.full_name', 'like', $term));
                } else {
                    $q->orWhere('u.email', 'like', $term);
                }
            });
        }
        $page = $query->orderByRaw($children
            ? "CASE WHEN l.status = 'awaiting_admin' THEN 0 ELSE 1 END"
            : "CASE WHEN s.verification_status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('date')->orderByDesc($children ? 'l.id' : 's.id')->paginate(20);

        if ($children) {
            $profiles = Child::with('parents:id,full_name')->whereKey($page->pluck('child_id')->all())->get()->keyBy('id');
            $page->through(function ($row) use ($profiles) {
                $row->parents = $profiles[$row->child_id]->parents->pluck('full_name');
                return $row;
            });
        }

        return $this->directoryResponse($page);
    }

    private function directoryResponse(\Illuminate\Contracts\Pagination\LengthAwarePaginator $page): JsonResponse
    {
        return response()->json($page->toArray() + [
            'pending' => [
                'specialists' => Specialist::where('verification_status', 'pending')->count(),
                'updates' => SpecialistProfileRequest::where('status', 'pending')->count(),
                'children' => SpecialistLinkRequest::where('status', 'awaiting_admin')->count(),
            ],
            'specializations' => Specialist::distinct()->orderBy('specialization')->pluck('specialization'),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function links(): Builder
    {
        // Include active relationships created before the request workflow existed.
        $requests = DB::table('specialist_link_requests')
            ->where(function ($q) {
                $q->where('status', 'awaiting_admin')
                    ->orWhere(fn ($history) => $history->where('status', 'declined')->whereNotNull('reviewed_by'));
            })
            ->select('id', 'child_id', 'specialist_id', 'parent_id', 'status', 'created_at as date', 'specialist_reviewed_at', 'reviewed_by');
        $active = DB::table('child_specialists as a')
            ->leftJoin('specialist_link_requests as r', fn ($join) => $join->on('r.child_id', '=', 'a.child_id')
                ->on('r.specialist_id', '=', 'a.specialist_id')->where('r.status', 'approved'))
            ->where('a.status', 'active')->whereNull('a.ended_at')
            ->selectRaw("a.id, a.child_id, a.specialist_id, r.parent_id, 'linked' as status, a.assigned_at as date, r.specialist_reviewed_at, r.reviewed_by");

        return DB::query()->fromSub($requests->unionAll($active), 'l')
            ->join('specialists as s', 's.id', '=', 'l.specialist_id')
            ->join('children as c', 'c.id', '=', 'l.child_id')
            ->join('users as kid', 'kid.id', '=', 'c.user_id')
            ->leftJoin('users as parent', 'parent.id', '=', 'l.parent_id')
            ->select('l.*', 'kid.full_name as child', 'parent.full_name as requested_by');
    }
}
