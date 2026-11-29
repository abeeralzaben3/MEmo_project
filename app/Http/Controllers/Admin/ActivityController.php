<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Activity;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ActivityController extends Controller
{
 private const TYPES = 'in:game,exercise,worksheet,video,home_activity';

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'type' => ['nullable', self::TYPES],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $query = Activity::query()
            ->with('learningDomain:id,name')
            ->latest('id');

        if (isset($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', $search)
                    ->orWhere('title_ar', 'like', $search);
            });
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $activity = Activity::create($this->validatedActivity($request));

        return response()->json($activity, 201);
    }

    public function update(Request $request, Activity $activity): JsonResponse
    {
        $activity->update($this->validatedActivity($request));

        return response()->json($activity);
    }

    public function destroy(Activity $activity): JsonResponse|Response
    {
        try {
            $activity->delete();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1451) {
                throw $exception;
            }

            return response()->json([
                'message' => 'This activity is linked to other records. You can deactivate it instead.',
            ], 409);
        }

        return response()->noContent();
    }

    private function validatedActivity(Request $request): array
    {
        return $request->validate([
            'learning_domain_id' => ['required', 'integer', 'exists:learning_domains,id'],
            'title' => ['required', 'string', 'max:150'],
            'title_ar' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'type' => ['required', self::TYPES],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'is_active' => ['required', 'boolean'],
        ]);
    }   
}
