<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ActivityController extends Controller
{
    private const TEMPLATES = ['choice', 'sort', 'sequence'];
    private const DIFFICULTIES = ['easy', 'medium', 'hard'];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'learning_objective_id' => ['nullable', 'integer', 'exists:learning_objectives,id'],
            'template_key' => ['nullable', Rule::in(self::TEMPLATES)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $query = Activity::query()
            ->with(['learningObjective', 'levels'])
            ->latest('id');

        if (isset($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', $search)
                    ->orWhere('title_ar', 'like', $search)
                    ->orWhere('code', 'like', $search);
            });
        }

        foreach (['learning_objective_id', 'template_key', 'is_active'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        return response()->json(
            $query->paginate(25)->withQueryString()
        );
    }

    public function show(Activity $activity): JsonResponse
    {
        return response()->json(
            $activity->load(['learningObjective', 'levels'])
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            ...$this->activityRules(),
            'initial_level' => ['required', 'array:difficulty,settings_json'],
            'initial_level.difficulty' => ['required', Rule::in(self::DIFFICULTIES)],
            'initial_level.settings_json' => ['nullable', 'array'],
        ]);

        $level = $data['initial_level'];
        unset($data['initial_level']);

        $activity = DB::transaction(function () use ($data, $level) {
            $activity = new Activity();

            $activity->forceFill([
                ...$data,
                'learning_domain_id' => $this->domainId($data['learning_objective_id']),
                'type' => 'exercise',
                'difficulty' => $level['difficulty'],
            ])->save();

            $activity->levels()->create($level);

            return $activity;
        });

        return response()->json(
            $activity->refresh()->load(['learningObjective', 'levels']),
            201
        );
    }

    public function update(Request $request, Activity $activity): JsonResponse
    {
        $data = $request->validate($this->activityRules($activity));

        if (isset($data['learning_objective_id'])) {
            $data['learning_domain_id'] = $this->domainId($data['learning_objective_id']);
        }

        $activity->forceFill($data)->save();

        return response()->json(
            $activity->refresh()->load(['learningObjective', 'levels'])
        );
    }

    public function levels(Activity $activity): JsonResponse
    {
        return response()->json($activity->levels()->orderBy('id')->get());
    }

    public function storeLevel(Request $request, Activity $activity): JsonResponse
    {
        $data = $request->validate([
            'difficulty' => [
                'required',
                Rule::in(self::DIFFICULTIES),
                Rule::unique('activity_levels', 'difficulty')
                    ->where('activity_id', $activity->id),
            ],
            'settings_json' => ['nullable', 'array'],
        ]);

        try {
            $level = $activity->levels()->create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'difficulty' => ['This activity already has a level with this difficulty.'],
            ]);
        }

        return response()->json($level, 201);
    }

    public function updateLevel(
        Request $request,
        Activity $activity,
        int $level,
    ): JsonResponse {
        $activityLevel = $activity->levels()->findOrFail($level);

        $data = $request->validate([
            'settings_json' => ['present', 'nullable', 'array'],
        ]);

        $activityLevel->update($data);

        return response()->json($activityLevel);
    }

    private function activityRules(?Activity $activity = null): array
    {
        $required = $activity ? ['sometimes', 'required'] : ['required'];
        $uniqueCode = Rule::unique('activities', 'code');

        if ($activity) {
            $uniqueCode->ignore($activity);
        }

        return [
            'learning_objective_id' => [
                ...$required, 'integer', 'exists:learning_objectives,id',
            ],
            'code' => [...$required, 'string', 'max:100', $uniqueCode],
            'title' => [...$required, 'string', 'max:150'],
            'title_ar' => [...$required, 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'template_key' => [...$required, Rule::in(self::TEMPLATES)],
            'content_json' => ['nullable', 'array'],
            'content_json.launch_url' => ['nullable', 'string', 'max:2048', 'url:https'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    private function domainId(int $objectiveId): int
    {
        return (int) DB::table('learning_objectives as objectives')
            ->join('sub_skills as skills', 'skills.id', '=', 'objectives.sub_skill_id')
            ->join('skill_categories as categories', 'categories.id', '=', 'skills.skill_category_id')
            ->where('objectives.id', $objectiveId)
            ->value('categories.learning_domain_id');
    }
}