<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Activity;
use App\Models\LearningDomain;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
   public function index(): JsonResponse
    {
        return response()->json([
            'users' => User::count(),
            'learning_domains' => LearningDomain::count(),
            'activities' => Activity::count(),
            'recent_activities' => Activity::query()
                ->latest()
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'title', 'created_at']),
        ]);
    } 
}
