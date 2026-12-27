<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SkillCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class SkillCategoryController extends Controller
{
  public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'learning_domain_id' => ['nullable', 'integer', 'exists:learning_domains,id'],
        ]);

        $query = SkillCategory::query()->orderBy('name')->orderBy('id');

        if (isset($filters['learning_domain_id'])) {
            $query->where('learning_domain_id', $filters['learning_domain_id']);
        }

        return response()->json($query->paginate(25)->withQueryString());
    }

    public function show(SkillCategory $skillCategory): JsonResponse
    {
        return response()->json($skillCategory);
    }

    public function store(Request $request): JsonResponse
    {
        $category = SkillCategory::create($this->validatedCategory($request));

        return response()->json($category, 201);
    }

    public function update(Request $request, SkillCategory $skillCategory): JsonResponse
    {
        $skillCategory->update($this->validatedCategory($request, $skillCategory));

        return response()->json($skillCategory);
    }

    private function validatedCategory(
        Request $request,
        ?SkillCategory $category = null,
    ): array {
        $data = $request->validate([
            'learning_domain_id' => ['required', 'integer', 'exists:learning_domains,id'],
            'name' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
        ]);

        $uniqueCode = Rule::unique('skill_categories', 'code')
            ->where('learning_domain_id', $data['learning_domain_id']);

        if ($category) {
            $uniqueCode->ignore($category);
        }

        return $data + $request->validate([
            'code' => ['required', 'string', 'max:80', $uniqueCode],
        ]);
    }  
}
