<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LearningDomainController;
use App\Http\Controllers\Admin\LearningObjectiveController;
use App\Http\Controllers\Admin\SkillCategoryController;
use App\Http\Controllers\Admin\SpecialistController;
use App\Http\Controllers\Admin\SpecialistLinkRequestController;
use App\Http\Controllers\Admin\SpecialistDirectoryController;
use App\Http\Controllers\Admin\SpecialistProfileRequestController;
use App\Http\Controllers\Admin\SubSkillController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Family\ChildAssignmentController;
use App\Http\Controllers\Specialist\AssignmentController as SpecialistAssignmentController;
use App\Http\Controllers\Specialist\ConversationController;
use App\Http\Controllers\Specialist\NotificationController;
use App\Http\Controllers\Specialist\SessionController;
use App\Http\Controllers\Specialist\RoomController;
use App\Http\Controllers\Specialist\ProgressReportController;
use App\Http\Controllers\Specialist\WorkspaceController;
use App\Http\Middleware\EnsureActiveAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureApprovedSpecialist;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('family/children/{child}/assignments', [ChildAssignmentController::class, 'index'])
    ->middleware('auth:sanctum')
    ->whereNumber('child')
    ->name('api.family.children.assignments.index');

Route::middleware(['auth:sanctum', EnsureActiveAdmin::class])
    ->prefix('admin')
    ->name('api.admin.')
    ->group(function () {
        Route::get('me', function (Request $request) {
            return response()->json(
                $request->user()->only(['id', 'full_name', 'email', 'role'])
            );
        })->name('me');

        Route::get('dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('accounts', [AccountController::class, 'index'])
            ->name('accounts.index');


        Route::get('accounts/{account}', [AccountController::class, 'show'])
            ->name('accounts.show');

        Route::patch('accounts/{account}/status', [AccountController::class, 'updateStatus'])
            ->name('accounts.status.update');

        Route::apiResource('learning-domains', LearningDomainController::class)
            ->only(['index', 'show']);

        Route::apiResource('skill-categories', SkillCategoryController::class)
            ->only(['index', 'show']);

        Route::apiResource('sub-skills', SubSkillController::class)
            ->only(['index', 'show']);

        Route::apiResource('learning-objectives', LearningObjectiveController::class)
            ->only(['index', 'show']);

        Route::apiResource('activities', ActivityController::class)
            ->only(['index', 'show']);

        Route::get('activities/{activity}/levels', [ActivityController::class, 'levels'])
            ->name('activities.levels.index');

        Route::get('specialist-directory', SpecialistDirectoryController::class)->name('specialist-directory');
        Route::post('specialist-profile-requests/{profileRequest}', [SpecialistProfileRequestController::class, 'review'])
            ->whereNumber('profileRequest')->name('specialist-profiles.review');
        Route::post('specialist-link-requests/{linkRequest}', [SpecialistLinkRequestController::class, 'review'])
            ->whereNumber('linkRequest')->name('specialist-links.review');

        Route::get('specialists', [SpecialistController::class, 'index'])
            ->name('specialists.index');

        Route::get('specialists/{specialist}', [SpecialistController::class, 'show'])
            ->name('specialists.show');

        Route::get('specialists/{specialist}/credential', [SpecialistController::class, 'credential'])
            ->name('specialists.credential');

        Route::patch('specialists/{specialist}/verification', [SpecialistController::class, 'updateVerification'])
            ->name('specialists.verification.update');

        Route::get('assignments', [AssignmentController::class, 'index'])
            ->name('assignments.index');

        Route::get('assignments/{assignment}', [AssignmentController::class, 'show'])
            ->name('assignments.show');

        Route::post('assignments/{assignment}/publish', [AssignmentController::class, 'publish'])
            ->name('assignments.publish');
        Route::post('assignments/{assignment}/unpublish', [AssignmentController::class, 'unpublish'])
            ->name('assignments.unpublish');


        Route::get('subscriptions', [SubscriptionController::class, 'index'])
            ->name('subscriptions.index');

    Route::get('dashboard/summary', [DashboardController::class, 'summary'])
    ->name('dashboard.summary');
    Route::get('notifications', function (\Illuminate\Http\Request $request) {
    $notifications = $request->user()->memoNotifications();

    return response()->json([
        'unread_count' => (clone $notifications)->where('is_read', false)->count(),
        'notifications' => $notifications
            ->latest()
            ->orderByDesc('id')
            ->limit(15)
            ->get(['id', 'title', 'message', 'type', 'is_read', 'created_at']),
    ]);
})->name('notifications.index');
    });

Route::middleware('auth:sanctum')->group(function () {
    Route::get('family/children/{child}/messages/{recipient}', [ConversationController::class, 'index'])
        ->whereNumber(['child', 'recipient'])->name('api.family.messages.index');
    Route::post('family/children/{child}/messages/{recipient}', [ConversationController::class, 'store'])
        ->whereNumber(['child', 'recipient'])->middleware('throttle:30,1')->name('api.family.messages.store');
    Route::get('family/children/{child}/progress-reports', [ProgressReportController::class, 'parentIndex'])
        ->whereNumber('child')->name('api.family.progress-reports.index');
    Route::get('memo/sessions/{session}/state', [RoomController::class, 'state'])->whereNumber('session')->name('api.memo.room.state');
    Route::patch('memo/sessions/{session}/state', [RoomController::class, 'update'])->whereNumber('session')->middleware('throttle:120,1')->name('api.memo.room.update');
    Route::post('memo/sessions/{session}/attendance', [RoomController::class, 'attendance'])
        ->whereNumber('session')->middleware('throttle:12,1')->name('api.memo.room.attendance');
    Route::post('memo/sessions/{session}/close', [RoomController::class, 'end'])
        ->whereNumber('session')->middleware('throttle:12,1')->name('api.memo.room.close');
    Route::post('memo/sessions/{session}/token', [RoomController::class, 'token'])->whereNumber('session')->middleware('throttle:20,1')->name('api.memo.room.token');
    Route::get('child/assignments', [ChildAssignmentController::class, 'own'])->name('api.child.assignments.index');
    Route::get('child/sessions/{session}', [SessionController::class, 'childRoom'])
        ->whereNumber('session')->name('api.child.sessions.show');
});

Route::middleware(['auth:sanctum', EnsureApprovedSpecialist::class])
    ->prefix('specialist')->name('api.specialist.')->group(function () {
        Route::get('me', [WorkspaceController::class, 'me'])->name('me');
        Route::get('dashboard', [WorkspaceController::class, 'dashboard'])->name('dashboard');
        Route::get('children', [WorkspaceController::class, 'children'])->name('children.index');
        Route::get('children/{child}', [WorkspaceController::class, 'child'])->whereNumber('child')->name('children.show');
        Route::get('children/{child}/progress-reports/preview', [ProgressReportController::class, 'preview'])
            ->whereNumber('child')->name('reports.preview');
        Route::patch('progress-reports/{report}', [ProgressReportController::class, 'save'])
            ->whereNumber('report')->name('reports.save');
        Route::post('children/{child}/progress-reports', [ProgressReportController::class, 'store'])->whereNumber('child')->name('reports.manual');
        Route::post('children/{child}/progress-reports/draft', [ProgressReportController::class, 'draft'])
            ->whereNumber('child')->middleware('throttle:10,1')->name('reports.ai');
        Route::post('progress-reports/{report}/submit', [ProgressReportController::class, 'submit'])
            ->whereNumber('report')->name('reports.submit');
        Route::get('library', [WorkspaceController::class, 'library'])->name('library.index');
        Route::get('assignments', [SpecialistAssignmentController::class, 'index'])->name('assignments.index');
        Route::post('assignments', [SpecialistAssignmentController::class, 'store'])->name('assignments.store');
        Route::get('assignments/{assignment}', [SpecialistAssignmentController::class, 'show'])->whereNumber('assignment')->name('assignments.show');
        Route::patch('assignments/{assignment}/complete', [SpecialistAssignmentController::class, 'complete'])
            ->whereNumber('assignment')->name('assignments.complete');
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('notifications/{notification}/read', [NotificationController::class, 'read'])->whereNumber('notification')->name('notifications.read');
        Route::get('children/{child}/messages/{recipient}', [ConversationController::class, 'index'])
            ->whereNumber(['child', 'recipient'])->name('messages.index');
        Route::patch('children/{child}/messages/{recipient}/read', [ConversationController::class, 'read'])
            ->whereNumber(['child', 'recipient'])->name('messages.read');
        Route::post('children/{child}/messages/{recipient}', [ConversationController::class, 'store'])
            ->whereNumber(['child', 'recipient'])->middleware('throttle:30,1')->name('messages.store');
        Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
        Route::get('sessions/{session}', [SessionController::class, 'show'])->whereNumber('session')->name('sessions.show');
        Route::patch('sessions/{session}/notes', [SessionController::class, 'notes'])->whereNumber('session')->name('sessions.notes');
        Route::post('sessions/{session}/results', [SessionController::class, 'result'])->whereNumber('session')->name('sessions.results');
        Route::post('sessions/{session}/results/{result}/star', [SessionController::class, 'star'])
            ->whereNumber(['session', 'result'])->name('sessions.star');
        Route::post('sessions/{session}/end', [RoomController::class, 'end'])->whereNumber('session')->name('sessions.end');
    });
