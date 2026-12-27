<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChildSpecialist;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    private const ROLES = ['parent', 'specialist', 'child'];
    private const STATUSES = ['active', 'inactive', 'suspended'];
    private const FIELDS = ['id', 'full_name', 'email', 'username', 'phone', 'role', 'status', 'created_at'];
    private const SORTS = ['full_name', 'phone', 'role', 'status', 'created_at'];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', Rule::in(self::ROLES)],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'sort' => ['sometimes', Rule::in(self::SORTS)],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $query = User::whereIn('role', self::ROLES);
        if (isset($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(fn ($q) => $q->where('full_name', 'like', $term)
                ->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
        }
        if (isset($filters['role'])) {
            $query->where('role', $filters['role']);
        }
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')
            ->pluck('total', 'status')->map(fn ($count) => (int) $count)->all();
        $counts['all'] = array_sum($counts);
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        $page = $query->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->orderByDesc('id')->paginate(25, self::FIELDS)->withQueryString()
            ->through(fn ($user) => $this->summary($user));

        return response()->json($page->toArray() + ['counts' => $counts])->header('Cache-Control', 'no-store');
    }

    private function summary(User $account): array
    {
        abort_unless(in_array($account->role, self::ROLES, true), 404);
        $row = $account->only(self::FIELDS);
        if ($account->role === 'child' && str_ends_with($account->email, '@memo.invalid')) {
            $row['email'] = null;
            $row['username'] = null;
        }

        return $row;
    }

    public function show(User $account): JsonResponse
    {
        $details = $this->summary($account) + ['updated_at' => $account->updated_at];
        if ($account->role === 'parent') {
            $details['children'] = $account->children()->with('user:id,full_name')->get()->pluck('user.full_name');
            $details['children_count'] = $details['children']->count();
        } elseif ($account->role === 'specialist') {
            $profile = $account->specialistProfile;
            $details['specialist'] = $profile?->only('id', 'verification_status', 'specialization', 'qualification', 'experience_years');
            $details['children_count'] = $profile ? ChildSpecialist::where('specialist_id', $profile->id)
                ->where('status', 'active')->whereNull('ended_at')->distinct()->count('child_id') : 0;
        } elseif ($child = $account->childProfile) {
            $details['child'] = [
                'date_of_birth' => $child->date_of_birth->toDateString(),
                'gender' => $child->gender,
                'parents' => $child->parents()->where('role', 'parent')->pluck('full_name'),
                'specialists' => ChildSpecialist::where('child_id', $child->id)->where('status', 'active')
                    ->whereNull('ended_at')->with('specialist.user:id,full_name')->get()->pluck('specialist.user.full_name'),
            ];
        }

        return response()->json($details)->header('Cache-Control', 'no-store');
    }

    public function updateStatus(Request $request, User $account): JsonResponse
    {
        $this->summary($account);
        if (array_diff($request->keys(), ['status', '_token', '_method'])) {
            throw ValidationException::withMessages(['status' => 'Only the account status can be changed.']);
        }
        $data = $request->validate(['status' => ['required', Rule::in(self::STATUSES)]]);
        $account->status = $data['status'];
        $account->save();

        return response()->json($this->summary($account));
    }
}
