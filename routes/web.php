<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LandingRegistrationController;
use App\Http\Controllers\Specialist\WorkspaceController;
use App\Http\Controllers\Specialist\ExternalActivityController;
use App\Http\Middleware\EnsureApprovedSpecialist;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\SpecialistProfileRequestController;
use App\Http\Controllers\Specialist\ProfileRequestController;
use App\Http\Controllers\Family\ChildAssignmentController;
use App\Http\Controllers\Family\ChildProfileController;
use App\Http\Controllers\Family\SessionBookingController;
use App\Http\Controllers\Family\SpecialistDirectoryController;
use App\Http\Controllers\Family\WorkspaceController as FamilyWorkspaceController;
use App\Http\Controllers\Admin\SpecialistLinkRequestController;
use App\Http\Controllers\Specialist\ConversationController;
use App\Http\Controllers\Specialist\ProgressReportController;
use App\Http\Controllers\Specialist\RoomController;
use App\Http\Controllers\Specialist\SessionController;
use App\Http\Controllers\Specialist\LinkRequestController;
use App\Http\Middleware\EnsureActiveAdmin;

Route::redirect('/', '/landing');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/landing', function () {
    return response()->view('landing')->header('Cache-Control', 'private, no-store');
})->name('landing');

Route::post('/landing/login', [AuthController::class, 'landingLogin'])
    ->middleware('throttle:5,1')
    ->name('landing.login');

Route::post('/landing/register', [LandingRegistrationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('landing.register');

Route::get('/specialist/{screen?}', [WorkspaceController::class, 'page'])
    ->middleware(EnsureApprovedSpecialist::class)
    ->whereIn('screen', ['dashboard', 'children', 'child', 'library', 'assignments', 'sessions', 'room', 'messages', 'reports', 'profile', 'link-requests'])
    ->name('specialist.dashboard');
Route::post('/specialist/profile/requests', [ProfileRequestController::class, 'store'])
    ->middleware(EnsureApprovedSpecialist::class)->name('specialist.profile-requests.store');

Route::redirect('/specialist-preview', '/specialist');
Route::post('/specialist/children/{child}/assignments/{assignment}/score', [\App\Http\Controllers\Specialist\AssignmentController::class, 'score'])
    ->whereNumber(['child', 'assignment'])->middleware(EnsureApprovedSpecialist::class)->name('specialist.assignments.score');
Route::post('/specialist/children/{child}/goals/{goal?}', [\App\Http\Controllers\Specialist\AssignmentController::class, 'saveGoal'])
    ->whereNumber(['child', 'goal'])->middleware(EnsureApprovedSpecialist::class)->name('specialist.goals.save');

Route::post('/specialist/library/external-activities', [ExternalActivityController::class, 'store'])
    ->middleware(EnsureApprovedSpecialist::class)->name('specialist.external-activities.store');
Route::post('/specialist/library/external-activities/preview', [ExternalActivityController::class, 'preview'])
    ->middleware([EnsureApprovedSpecialist::class, 'throttle:4,1'])->name('specialist.external-activities.preview');
Route::post('/specialist/sessions/availability', [SessionBookingController::class, 'availability'])
    ->middleware(EnsureApprovedSpecialist::class)->name('specialist.sessions.availability');
Route::post('/specialist/sessions/start', [SessionController::class, 'start'])
    ->middleware([EnsureApprovedSpecialist::class, 'throttle:15,1'])->name('specialist.sessions.start');
Route::post('/specialist/sessions/{session}/booking-review', [SessionBookingController::class, 'review'])
    ->whereNumber('session')->middleware(EnsureApprovedSpecialist::class)->name('specialist.sessions.booking-review');
Route::post('/specialist/link-requests/{linkRequest}', [LinkRequestController::class, 'review'])
    ->whereNumber('linkRequest')->middleware(EnsureApprovedSpecialist::class)->name('specialist.link-requests.review');

Route::get('/admin/login', function () {
    return redirect()->to(route('landing', ['login' => 'admin'], false))
        ->header('Cache-Control', 'private, no-store');
})->name('admin.login');

Route::middleware(EnsureActiveAdmin::class)->prefix('admin')->group(function () {
    Route::view('/', 'admin.dashboard')->name('admin.dashboard');
    Route::view('profile', 'admin.profile')->name('admin.profile');
    Route::view('children', 'admin.specialists')->name('admin.children');
    foreach (['accounts', 'specialists', 'subscriptions'] as $page) {
        Route::view($page, 'admin.'.$page)->name('admin.'.$page);
    }
    Route::get('learning-domains', fn () => redirect()->route('admin.dashboard'))->name('admin.learning-domains');
    Route::get('activities', fn () => redirect()->route('admin.assignment-review'))->name('admin.activities');
    Route::get('assignment-review', [AssignmentController::class, 'page'])->name('admin.assignment-review');
    Route::get('assignment-review/{assignment}', [AssignmentController::class, 'detailPage'])
        ->whereNumber('assignment')->name('admin.assignment-review.show');
    Route::post('assignment-review/{assignment}/publish', [AssignmentController::class, 'publishFromPage'])
        ->whereNumber('assignment')->name('admin.assignment-review.publish');
    Route::get('specialist-profile-requests', [SpecialistProfileRequestController::class, 'index'])
        ->name('admin.specialist-profile-requests');
    Route::post('specialist-profile-requests/{profileRequest}', [SpecialistProfileRequestController::class, 'review'])
        ->whereNumber('profileRequest')->name('admin.specialist-profile-requests.review');
    Route::get('specialist-link-requests', [SpecialistLinkRequestController::class, 'index'])->name('admin.specialist-link-requests');
    Route::post('specialist-link-requests/{linkRequest}', [SpecialistLinkRequestController::class, 'review'])
        ->whereNumber('linkRequest')->name('admin.specialist-link-requests.review');
});

Route::get('family/space', function (\Illuminate\Http\Request $request) {
    $account = $request->user();
    if (!$account) {
        return redirect()->route('landing', ['login' => 'public']);
    }

    abort_unless($account->role === 'parent' && $account->status === 'active', 403);

    $children = $account->children()->with('user:id,full_name')->orderBy('children.id')->get();

    return response()->view('family.space-switcher', compact('account', 'children'))->header('Cache-Control', 'private, no-store');
})->name('family.space');

Route::get('family/children/{child}/progress-reports', [ProgressReportController::class, 'parentPage'])
    ->whereNumber('child')->name('family.progress-reports');
Route::get('family/messages', [FamilyWorkspaceController::class, 'page'])->name('family.conversations');
Route::post('family/children', [ChildProfileController::class, 'store'])
    ->middleware('throttle:15,1')->name('family.children.store');
Route::post('family/sessions', [SessionBookingController::class, 'store'])
    ->middleware('throttle:15,1')->name('family.sessions.store');
Route::get('family/sessions/{session}/room', [RoomController::class, 'parentPage'])
    ->whereNumber('session')->name('family.sessions.room');
Route::get('family/specialists', [SpecialistDirectoryController::class, 'index'])->name('family.specialists');
Route::post('family/specialists/{specialist}/request', [SpecialistDirectoryController::class, 'store'])
    ->whereNumber('specialist')->middleware('throttle:15,1')->name('family.specialists.request');
Route::get('family/children/{child}/messages/{recipient}', [ConversationController::class, 'parentPage'])
    ->whereNumber(['child', 'recipient'])->name('family.messages');
Route::get('child', [ChildAssignmentController::class, 'home'])->name('child.home');
Route::post('child/memo/chat', [ChildAssignmentController::class, 'chat'])
    ->middleware(['auth', 'throttle:15,1'])->name('child.memo.chat');
Route::get('child/planner', [ChildAssignmentController::class, 'planner'])->name('child.planner');
Route::get('child/notifications', [ChildAssignmentController::class, 'notifications'])->name('child.notifications');
Route::patch('child/notifications/{notification}', [ChildAssignmentController::class, 'readNotification'])
    ->whereNumber('notification')->name('child.notifications.read');
Route::get('child/tasks', [ChildAssignmentController::class, 'tasks'])->name('child.tasks');
Route::get('child/learning', [ChildAssignmentController::class, 'learning'])->name('child.learning');
Route::post('family/children/{child}/session-access', [ChildAssignmentController::class, 'childAccess'])
    ->whereNumber('child')->middleware(['auth', 'throttle:10,1'])->name('family.child-access');
Route::get('child/sessions', [ChildAssignmentController::class, 'sessions'])->name('child.sessions');
Route::post('child/sessions/{session}/rating', [ChildAssignmentController::class, 'rateSession'])
    ->whereNumber('session')->middleware(['auth', 'throttle:10,1'])->name('child.sessions.rate');
Route::post('specialist/sessions/{session}/feedback', [SessionController::class, 'feedback'])
    ->whereNumber('session')->middleware([EnsureApprovedSpecialist::class, 'throttle:20,1'])->name('specialist.sessions.feedback');
Route::get('child/progress', [ChildAssignmentController::class, 'progress'])->name('child.progress');
Route::post('family/children/{child}/score-reader', [ChildAssignmentController::class, 'scoreConsent'])
    ->whereNumber('child')->name('family.score-consent');
Route::get('child/tasks/{assignment}/reader', [ChildAssignmentController::class, 'readerStatus'])
    ->whereNumber('assignment')->middleware('throttle:30,1')->name('child.reader.status');
Route::post('child/tasks/{assignment}/score', [ChildAssignmentController::class, 'saveGameScore'])
    ->whereNumber('assignment')->middleware('throttle:10,1')->name('child.reader.score');
Route::post('child/tasks/{assignment}/finish', [ChildAssignmentController::class, 'finishActivity'])
    ->whereNumber('assignment')->name('child.tasks.finish');
Route::post('child/tasks/{assignment}/start', [ChildAssignmentController::class, 'startActivity'])
    ->whereNumber('assignment')->name('child.tasks.start');
Route::get('child/session-room/{session}', [RoomController::class, 'childPage'])->whereNumber('session')->name('child.session-room');
Route::get('child/incoming-call', [SessionController::class, 'incoming'])->name('child.sessions.incoming');
Route::post('child/incoming-call/{session}/accept', [SessionController::class, 'accept'])
    ->whereNumber('session')->name('child.sessions.accept');
