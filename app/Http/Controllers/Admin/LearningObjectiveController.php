<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LearningObjective;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class LearningObjectiveController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'sub_skill_id' => ['nullable', 'integer', 'exists:sub_skills,id'],
        ]);

        $query = LearningObjective::query()->orderBy('id');

        if (isset($filters['sub_skill_id'])) {
            $query->where('sub_skill_id', $filters['sub_skill_id']);
        }

        return response()->json($query->paginate(25)->withQueryString());
    }

    public function show(LearningObjective $learningObjective): JsonResponse
    {
        return response()->json($learningObjective);
    }

    public function store(Request $request): JsonResponse
    {
        $objective = LearningObjective::create($this->validatedData($request));

        return response()->json($objective, 201);
    }

    public function update(Request $request, LearningObjective $learningObjective): JsonResponse
    {
        $learningObjective->update($this->validatedData($request, $learningObjective));

        return response()->json($learningObjective);
    }

    private function validatedData(
        Request $request,
        ?LearningObjective $objective = null,
    ): array {
        $data = $request->validate([
            'sub_skill_id' => ['required', 'integer', 'exists:sub_skills,id'],
            'description' => ['required', 'string', 'max:5000'],
            'description_ar' => ['required', 'string', 'max:5000'],
        ]);

        $uniqueCode = Rule::unique('learning_objectives', 'code')
            ->where('sub_skill_id', $data['sub_skill_id']);

        if ($objective) {
            $uniqueCode->ignore($objective);
        }

        return $data + $request->validate([
            'code' => ['required', 'string', 'max:80', $uniqueCode],
        ]);
    }
}
