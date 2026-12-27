<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SubSkill;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;


class SubSkillController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'skill_category_id' => ['nullable', 'integer', 'exists:skill_categories,id'],
        ]);

        $query = SubSkill::query()->orderBy('name')->orderBy('id');

        if (isset($filters['skill_category_id'])) {
            $query->where('skill_category_id', $filters['skill_category_id']);
        }

        return response()->json($query->paginate(25)->withQueryString());
    }

    public function show(SubSkill $subSkill): JsonResponse
    {
        return response()->json($subSkill);
    }

    public function store(Request $request): JsonResponse
    {
        $subSkill = SubSkill::create($this->validatedData($request));

        return response()->json($subSkill, 201);
    }

    public function update(Request $request, SubSkill $subSkill): JsonResponse
    {
        $subSkill->update($this->validatedData($request, $subSkill));

        return response()->json($subSkill);
    }

    private function validatedData(Request $request, ?SubSkill $subSkill = null): array
    {
        $data = $request->validate([
            'skill_category_id' => ['required', 'integer', 'exists:skill_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
        ]);

        $uniqueCode = Rule::unique('sub_skills', 'code')
            ->where('skill_category_id', $data['skill_category_id']);

        if ($subSkill) {
            $uniqueCode->ignore($subSkill);
        }

        return $data + $request->validate([
            'code' => ['required', 'string', 'max:80', $uniqueCode],
        ]);
    }
}
