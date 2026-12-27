<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LearningDomain;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class LearningDomainController extends Controller
{
    private const SKILL_TYPES = 'in:cognitive,academic,social,motor,communication';

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'skill_type' => ['nullable', self::SKILL_TYPES],
        ]);

        $query = LearningDomain::query()->orderBy('name')->orderBy('id');

        if (isset($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', $search)
                    ->orWhere('name_ar', 'like', $search)
                    ->orWhere('code', 'like', $search);
            });
        }

        if (isset($filters['skill_type'])) {
            $query->where('skill_type', $filters['skill_type']);
        }

        return response()->json($query->get());
    }

    public function show(LearningDomain $learningDomain): JsonResponse
    {
        return response()->json($learningDomain);
    }

    public function store(Request $request): JsonResponse
    {
        $domain = LearningDomain::create($this->validateDomain($request));

        return response()->json($domain, 201);
    }

    public function update(Request $request, LearningDomain $learningDomain): JsonResponse
    {
        $learningDomain->update($this->validateDomain($request, $learningDomain));

        return response()->json($learningDomain);
    }

    public function destroy(LearningDomain $learningDomain): JsonResponse|Response
    {
        try {
            $learningDomain->delete();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1451) {
                throw $exception;
            }

            return response()->json([
                'message' => 'This domain is linked to other records and cannot be deleted.',
            ], 409);
        }

        return response()->noContent();
    }

    private function validateDomain(
        Request $request,
        ?LearningDomain $domain = null,
    ): array {
        $uniqueCode = Rule::unique('learning_domains', 'code');

        if ($domain !== null) {
            $uniqueCode->ignore($domain);
        }

        return $request->validate([
            'code' => ['required', 'string', 'max:80', $uniqueCode],
            'name' => ['required', 'string', 'max:100'],
            'name_ar' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'skill_type' => ['nullable', self::SKILL_TYPES],
        ]);
    }
}