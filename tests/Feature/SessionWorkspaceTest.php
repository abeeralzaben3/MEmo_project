<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Session;
use App\Support\LiveSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SessionWorkspaceTest extends TestCase
{
    private User $learner;
    private User $teacher;
    private Session $meeting;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        DB::statement('PRAGMA foreign_keys = OFF');
        foreach (['users','children','specialists','child_specialists','sessions','activity_results','rewards','notifications','session_room_states'] as $name) {
            (require glob(database_path("migrations/*_create_{$name}_table.php"))[0])->up();
        }
        DB::statement('ALTER TABLE sessions ADD ring_until DATETIME');
        (require database_path('migrations/2026_12_16_000001_add_session_feedback.php'))->up();
        $this->withoutVite();
        config(['memo.livekit.url' => 'ws://localhost:7880', 'memo.livekit.key' => 'test', 'memo.livekit.secret' => 'test-secret']);
        $this->learner = User::factory()->create(['role'=>'child','status'=>'active']);
        $this->teacher = User::factory()->create(['role'=>'specialist','status'=>'active']);
        DB::table('children')->insert(['user_id'=>$this->learner->id,'date_of_birth'=>'2019-01-01','gender'=>'female']);
        DB::table('specialists')->insert(['user_id'=>$this->teacher->id,'specialization'=>'Math','qualification'=>'BA','experience_years'=>3,'verification_status'=>'approved']);
        DB::table('child_specialists')->insert(['child_id'=>1,'specialist_id'=>1,'status'=>'active','assigned_at'=>now()]);
        $this->meeting = Session::create(['child_id'=>1,'specialist_id'=>1,'booked_by'=>$this->teacher->id,
            'availability_id'=>1,'status'=>'confirmed','duration_minutes'=>30,'scheduled_at'=>now()]);
    }

    public function test_either_participant_can_close_without_awarding_unverified_attendance(): void
    {
        Http::fake(['*'=>Http::response([])]);
        $close = route('api.memo.room.close', 1);
        $parent = User::factory()->create(['role'=>'parent','status'=>'active']);
        $this->actingAs($parent)->postJson($close)->assertForbidden();
        $other = User::factory()->create(['role'=>'child','status'=>'active']);
        $this->actingAs($other)->postJson($close)->assertNotFound();
        $this->meeting->forceFill(['ring_until'=>now()->addMinute()])->save();
        $this->actingAs($this->learner)->get(route('child.session-room', 1))->assertOk()
            ->assertSee(route('api.memo.room.close', 1))->assertSee('End for everyone');
        $this->postJson($close, ['notes'=>'ignored'])->assertOk()->assertJsonPath('status','cancelled');
        $this->assertDatabaseHas('sessions', ['id'=>1,'ring_until'=>null,'notes'=>null]);
        $this->assertNotNull($this->meeting->refresh()->ended_at);
        $this->actingAs($this->teacher)->postJson($close)->assertOk();
        $this->postJson(route('api.memo.room.token', 1))->assertConflict();
        $this->getJson(route('api.memo.room.state', 1))->assertJsonPath('status','cancelled');
        $this->assertDatabaseCount('rewards', 0);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/DeleteRoom') && $request['room'] === LiveSession::room($this->meeting));
    }

    public function test_session_summary_only_shows_recorded_content(): void
    {
        $data = ['session'=>$this->meeting, 'account'=>$this->teacher, 'roomResults'=>collect(), 'practiced'=>collect()];
        $this->meeting->status = 'cancelled';
        $this->view('specialist.room', $data)->assertSee('Cancelled')->assertSee('View child profile')
            ->assertDontSee('Recorded Results')->assertDontSee('Private session notes')->assertDontSee('data-live-room');
        $this->meeting->status = 'completed';
        $this->meeting->notes = 'Practice counting';
        $data['roomResults']->push((object)['activity'=>(object)['title'=>'Count stars'], 'score'=>4, 'max_score'=>5, 'notes'=>null]);
        $this->view('specialist.room', $data)->assertSee('Completed')->assertSee('Practice counting')
            ->assertSee('Count stars')->assertSee('4 / 5')->assertSee('Share evaluation');
    }

    public function test_weekly_availability_reserves_slots_until_review(): void
    {
        foreach (['availability', 'parent_child', 'specialist_link_requests'] as $table) {
            (require glob(database_path("migrations/*_create_{$table}_table.php"))[0])->up();
        }
        (require database_path('migrations/2026_12_28_000001_add_date_to_availability.php'))->up();
        $parent = User::factory()->create(['role'=>'parent','status'=>'active']);
        $parent->children()->attach(1);
        $date = now(Session::DISPLAY_TIMEZONE)->addDays(2)->setTime(10, 0);
        $booking = ['child_id'=>1, 'specialist_id'=>1, 'scheduled_at'=>$date->format('Y-m-d\TH:i')];
        $hours = ['day'=>strtolower($date->englishDayOfWeek), 'start'=>'10:00', 'end'=>'11:00'];
        $url = route('specialist.sessions.availability');
        $post = route('family.sessions.store');
        $this->actingAs($parent)->post($post, $booking)->assertSessionHasErrors('scheduled_at');
        $this->actingAs($this->teacher)->post($url, $hours)->assertSessionHasNoErrors();
        $this->post($url, $hours)->assertSessionHasErrorsIn('hours', 'start');
        $this->actingAs($parent)->get(route('family.conversations',['view'=>'sessions','child'=>1]))
            ->assertOk()->assertSee('Available date')->assertDontSee('datetime-local');
        $this->actingAs($parent)->post($post, ['scheduled_at'=>$date->copy()->addMinutes(5)->format('Y-m-d\TH:i')] + $booking)
            ->assertSessionHasErrors('scheduled_at');
        $this->post($post, $booking)->assertSessionHasNoErrors();
        DB::statement('CREATE TABLE learning_plans (id INTEGER PRIMARY KEY,child_id INTEGER,specialist_id INTEGER,status TEXT)');
        DB::statement('CREATE TABLE goals (id INTEGER PRIMARY KEY,learning_plan_id INTEGER,title TEXT,status TEXT)');
        DB::statement('CREATE TABLE plan_activities (id INTEGER PRIMARY KEY,goal_id INTEGER,status TEXT)');
        $this->actingAs($this->teacher)->get(route('specialist.dashboard', ['screen'=>'sessions']))
            ->assertOk()->assertSee('Accept')->assertSee('Weekly availability');
        $this->get(route('specialist.dashboard', ['screen'=>'sessions','tab'=>'live']))->assertOk()->assertSee('Open Session');
        $this->assertDatabaseHas('sessions', ['id'=>2,'status'=>'pending','availability_id'=>1]);
        $this->assertArrayNotHasKey($booking['scheduled_at'], \App\Support\BookingSlots::forChild(1, 1));
        $this->actingAs($this->teacher)->post(route('specialist.sessions.booking-review', 2), ['decision'=>'decline'])->assertRedirect();
        $this->assertArrayHasKey($booking['scheduled_at'], \App\Support\BookingSlots::forChild(1, 1));
        $this->actingAs($parent)->post($post, $booking)->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->post(route('specialist.sessions.booking-review', 3), ['decision'=>'confirm'])->assertRedirect();
        $this->assertDatabaseHas('sessions', ['id'=>3,'status'=>'confirmed']);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2030-05-15 09:00', Session::DISPLAY_TIMEZONE));
        DB::table('availability')->update(['is_available' => false]);
        $today = now(Session::DISPLAY_TIMEZONE)->toDateString();
        $this->actingAs($this->teacher)->post($url, ['date'=>$today,'start'=>'10:00','end'=>'11:00'])
            ->assertSessionHasNoErrors();
        $slots = \App\Support\BookingSlots::forChild(1, 1);
        $this->assertArrayHasKey($today.'T10:00', $slots);
        $this->assertArrayNotHasKey(now(Session::DISPLAY_TIMEZONE)->addWeek()->toDateString().'T10:00', $slots);
        $this->travelBack();
        $this->post($url, ['remove'=>1])->assertSessionHasNoErrors();
        $this->assertSame([], \App\Support\BookingSlots::forChild(1, 1));
        $this->assertDatabaseHas('sessions', ['id'=>3,'status'=>'confirmed']);
    }

    private function publishedExternalTask(): string
    {
        foreach (['learning_plans','goals','parent_child','activity_levels','activities','progress_reports'] as $table) {
            (require glob(database_path("migrations/*_create_{$table}_table.php"))[0])->up();
        }
        DB::statement('CREATE TABLE plan_activities (id INTEGER PRIMARY KEY,goal_id INTEGER,activity_id INTEGER,activity_level_id INTEGER,status TEXT,assigned_to TEXT,published_at TEXT,completed_at TEXT,external_url TEXT,external_title TEXT,external_type TEXT,instructions TEXT,due_date TEXT,created_at TEXT,updated_at TEXT)');
        (require database_path('migrations/2026_12_16_000002_allow_external_session_results.php'))->up();
        (require database_path('migrations/2026_12_27_000001_track_child_activity_launches.php'))->up();
        $profile = route('specialist.dashboard', ['screen'=>'child','child'=>1]);
        $this->actingAs($this->teacher)->get($profile)->assertOk()->assertSee('Add Goal');
        $this->post(route('specialist.goals.save',1), ['title'=>'Count to ten','target_score'=>10])->assertRedirect();
        $this->assertDatabaseHas('learning_plans',['child_id'=>1,'specialist_id'=>1,'status'=>'active']);
        $this->assertDatabaseHas('goals',['title'=>'Count to ten','learning_plan_id'=>1]);
        DB::table('plan_activities')->insert(['goal_id'=>1,'external_title'=>'Count balloons','external_type'=>'game',
            'external_url'=>'https://example.org/play','assigned_to'=>'child','status'=>'pending_review','due_date'=>now()->toDateString()]);
        $this->get($profile)->assertOk()->assertDontSee('Count balloons');
        DB::table('plan_activities')->update(['published_at'=>now(),'status'=>'assigned']);
        return $profile;
    }

    public function test_report_drafts_use_scoped_evidence_and_require_review_before_sending(): void
    {
        $this->publishedExternalTask();
        foreach (['2026_12_14_000002_add_recipient_to_progress_reports','2026_12_27_000002_game_score_reader','2026_12_27_000003_add_report_context'] as $name) {
            (require database_path("migrations/$name.php"))->up();
        }
        $parent = User::factory()->create(['role'=>'parent','status'=>'active']);
        $other = User::factory()->create(['role'=>'parent','status'=>'active']);
        $parent->children()->attach(1);
        $this->meeting->forceFill(['status'=>'completed','notes'=>'Private text','shared_feedback'=>'Good counting'])->save();
        $day = now(Session::DISPLAY_TIMEZONE)->toDateString();
        foreach ([8,6] as $offset=>$points) {
            DB::table('activity_results')->insert(['child_id'=>1,'plan_activity_id'=>1,'score'=>$points,
                'max_score'=>10,'assistance'=>'independent','duration_seconds'=>45,'attempts'=>2,
                'completed_at'=>now()->subDays($offset)]);
        }
        $reports = route('specialist.dashboard',['screen'=>'reports']);
        $this->get($reports)->assertOk()->assertSee('Create Report');
        $period = ['learning_plan_id'=>1,'period_start'=>$day,'period_end'=>$day];
        $this->getJson(route('api.specialist.reports.preview',['child'=>1]+$period))->assertOk()
            ->assertJsonPath('current.average_percent',80)->assertJsonPath('previous.average_percent',60)
            ->assertJsonPath('sessions.0.feedback','Good counting')->assertDontSee('Private text');
        $content = ['summary'=>'Draft text','strengths'=>'Counting','skills_to_practice'=>'Grouping','recommendations'=>'Practice at home'];
        Http::fake(['*'=>Http::response(['message'=>['content'=>json_encode($content)]])]);
        $this->postJson(route('api.specialist.reports.ai',1), $period+['result_ids'=>[2]])->assertUnprocessable();
        $this->postJson(route('api.specialist.reports.ai',1), $period+['result_ids'=>[1],'observations'=>'Used blocks'])
            ->assertCreated()->assertJsonPath('status','draft')->assertJsonPath('content.summary','Draft text');
        Http::assertSent(fn ($request) => str_contains($request['messages'][1]['content'],'Used blocks')
            && str_contains($request['messages'][1]['content'],'Count to ten')
            && !str_contains($request['messages'][1]['content'],'Private text'));
        $this->get($reports.'?tab=drafts&report=1&source=ai&date='.$day)->assertOk()->assertSee('Review draft')->assertSee('Download PDF');
        $family = route('api.family.progress-reports.index',1);
        $this->actingAs($parent)->getJson($family)->assertOk()->assertJsonCount(0,'data');
        $updated = ['summary'=>'Specialist revision']+$content;
        $this->actingAs($this->teacher)->patchJson(route('api.specialist.reports.save',1),$updated)->assertOk()->assertJsonPath('status','draft');
        $this->assertDatabaseCount('notifications',0);
        $send = route('api.specialist.reports.submit',1);
        $this->postJson($send,$updated+['recipient_id'=>$parent->id])->assertUnprocessable();
        $this->postJson($send,$updated+['recipient_id'=>$other->id,'reviewed'=>1])->assertUnprocessable();
        $other->children()->attach(1);
        $this->postJson($send,$updated+['recipient_id'=>$parent->id,'reviewed'=>1])->assertOk()->assertJsonPath('status','published');
        $this->postJson($send,$updated+['recipient_id'=>$parent->id,'reviewed'=>1])->assertConflict();
        $this->patchJson(route('api.specialist.reports.save',1),$content)->assertConflict();
        $this->assertDatabaseCount('notifications',1);
        $this->get($reports.'?tab=published&report=1')->assertOk()->assertSee('Specialist revision')->assertDontSee('Send to parent');
        $this->postJson(route('api.specialist.reports.manual',1),$period+['result_ids'=>[],'summary'=>'Manual draft'])
            ->assertCreated()->assertJsonPath('status','draft');
        $this->actingAs($other)->getJson($family)->assertJsonCount(0,'data');
        $this->actingAs($parent)->getJson($family)->assertJsonCount(1,'data')->assertJsonPath('data.0.content.summary','Specialist revision')
            ->assertDontSee('Used blocks');
    }

    public function test_tab_score_requires_consent_and_open_game_and_is_saved_once(): void
    {
        $profile = $this->publishedExternalTask();
        (require database_path('migrations/2026_12_27_000002_game_score_reader.php'))->up();
        $parent = User::factory()->create(['role'=>'parent','status'=>'active']);
        $url = route('family.score-consent',1);
        $save = route('child.reader.score',1);
        $score = ['score'=>8,'max_score'=>10];
        $this->actingAs($parent)->post($url,['allow'=>1])->assertNotFound();
        $parent->children()->attach(1);
        $this->actingAs($this->learner)->postJson($save,$score)->assertForbidden();
        $this->actingAs($parent)->post($url,['allow'=>1])->assertRedirect();
        $this->postJson($save,$score)->assertForbidden();
        $this->actingAs($this->learner)->get(route('child.learning',['assignment'=>1]))->assertOk()->assertSee('Share game tab');
        $this->postJson($save,$score)->assertConflict();
        $this->post(route('child.tasks.start',1))->assertRedirect();
        $this->getJson(route('child.reader.status',1))->assertOk();
        $this->postJson($save,['score'=>15]+$score)->assertUnprocessable();
        $this->actingAs($parent)->post($url,['allow'=>0])->assertRedirect();
        $this->actingAs($this->learner)->postJson($save,$score)->assertForbidden();
        $this->actingAs($parent)->post($url,['allow'=>1])->assertRedirect();
        $this->actingAs($this->learner)->postJson($save,$score)->assertCreated();
        $this->postJson($save,$score)->assertConflict();
        $this->assertDatabaseCount('activity_results',1);
        $this->assertDatabaseHas('activity_results', $score + ['score_source'=>'tab_ocr','attempts'=>null,'duration_seconds'=>null]);
        $this->assertDatabaseHas('plan_activities',['id'=>1,'status'=>'completed']);
        $this->actingAs($this->teacher)->get($profile)->assertOk()->assertSee('Read from shared game tab')->assertSee('80%')->assertSee('result_ids');
    }

    public function test_child_profile_tracks_published_activity_and_verified_score(): void
    {
        $profile = $this->publishedExternalTask();
        $this->get($profile)->assertOk()->assertSee('Count balloons')->assertSee('Not opened');
        $score = route('specialist.assignments.score',[1,1]);
        $result = ['score'=>8,'max_score'=>10,'duration_seconds'=>80,'attempts'=>2,'assistance'=>'independent'];
        $this->post($score,$result)->assertConflict();
        $this->actingAs($this->learner)->post(route('child.tasks.finish',1))->assertConflict();
        $this->post(route('child.tasks.start',1))->assertRedirect('https://example.org/play');
        $this->post(route('child.tasks.start',1))->assertRedirect();
        $this->assertDatabaseHas('plan_activities',['open_count'=>2,'status'=>'in_progress']);
        $this->actingAs($this->teacher)->get($profile)->assertOk()->assertSee('2 launches')->assertSee('Opened, completion not confirmed')->assertSee('score-1');
        $this->actingAs($this->learner)->get(route('child.learning',['assignment'=>1]))->assertOk()->assertSee('I finished');
        $this->post(route('child.tasks.finish',1))->assertRedirect();
        $this->assertDatabaseCount('activity_results',0);
        $this->actingAs($this->teacher)->get($profile)->assertOk()->assertSee('Child marked done')->assertSee('Record result');
        $this->post($score,['score'=>11]+$result)->assertSessionHasErrorsIn('score','score');
        $this->post($score,$result)->assertSessionHasNoErrors()->assertRedirect();
        $this->post($score,$result)->assertRedirect();
        $this->assertDatabaseCount('activity_results',1);
        $this->get($profile)->assertOk()->assertSee('80%')->assertSee('result_ids')->assertSee('Count balloons');
    }

    public function test_generated_activity_requires_admin_publication(): void
    {
        foreach (['external_activities', 'parent_child', 'activities', 'activity_levels'] as $table) {
            (require glob(database_path("migrations/*_create_{$table}_table.php"))[0])->up();
        }
        DB::statement('CREATE TABLE learning_plans (id INTEGER PRIMARY KEY,child_id INTEGER,specialist_id INTEGER,status TEXT,title TEXT,start_date TEXT,created_at TEXT,updated_at TEXT)');
        DB::statement('CREATE TABLE goals (id INTEGER PRIMARY KEY,learning_plan_id INTEGER,title TEXT,status TEXT,target_score INTEGER,created_at TEXT,updated_at TEXT)');
        DB::statement('CREATE TABLE plan_activities (id INTEGER PRIMARY KEY,goal_id INTEGER,activity_id INTEGER,activity_level_id INTEGER,status TEXT,assigned_to TEXT,published_at TEXT,published_by INTEGER,external_url TEXT,external_title TEXT,external_type TEXT,instructions TEXT,due_date TEXT,created_at TEXT,updated_at TEXT)');
        (require database_path('migrations/2026_12_26_000001_add_activity_details.php'))->up();
        (require database_path('migrations/2026_12_27_000005_link_saved_activity_assignments.php'))->up();
        foreach (['learning_domains','sub_skills','learning_objectives'] as $table) {
            (require glob(database_path("migrations/*_create_{$table}_table.php"))[0])->up();
        }
        (require glob(database_path('migrations/*_add_library_fields_to_activities_table.php'))[0])->up();
        $library = route('specialist.dashboard',['screen'=>'library']);
        $admin = User::factory()->create(['role'=>'admin','status'=>'active']);
        $draft = ['description'=>'Count toys','instructions'=>'Count each toy','learning_goal'=>'Count to ten','topic'=>'counting'];
        Http::fake(['127.0.0.1:11434/api/chat'=>Http::response(['message'=>['content'=>json_encode($draft)]])]);
        $input = ['title'=>'Counting toys','type'=>'game','difficulty'=>'easy','url'=>'https://example.com/count'];
        $token = $this->actingAs($this->teacher)->postJson(route('specialist.external-activities.preview'), $input)
            ->assertOk()->json('cover_token');
        $this->assertNotEmpty($token);
        $cover = 'images/activities/'.$token.'.svg';
        try {
            $this->post(route('specialist.external-activities.store'), $input + $draft + ['cover_token'=>$token, 'next'=>'library_assign'])
                ->assertSessionHasNoErrors()->assertRedirect($library)->assertSessionHas('assignSavedId', 1);
            $this->get($library)->assertOk()->assertSee('data-auto-assign', false)
                ->assertSee('name="goal_title"', false)->assertSee('Counting')->assertSee('Open Activity')
                ->assertSee('Send for approval')->assertSee('Count each toy');
            $this->assertStringContainsString('123', file_get_contents(public_path($cover)));
            $this->postJson(route('api.specialist.assignments.store'), [
                'source'=>'external','child_id'=>1,'goal_title'=>'Counting','external_activity_id'=>1,
                'instructions'=>'Count each toy','due_date'=>now()->addDay()->toDateString(),
            ])->assertCreated()->assertJsonPath('status','pending_review');
            $this->assertDatabaseHas('goals', ['title'=>'Counting','learning_plan_id'=>1]);
            $this->assertDatabaseHas('notifications', ['user_id'=>$admin->id,'type'=>'assignment.requested:1']);
            $this->get($library)->assertOk()->assertSee('Pending admin')->assertDontSee('✓ Added');
            $this->get($library.'?q=missing-result')->assertOk()->assertSee('No activities match');
            $this->actingAs($this->learner)->getJson('/api/child/assignments')->assertOk()->assertJsonCount(0,'data');
            $this->actingAs($admin)->getJson('/api/admin/assignments')->assertOk()->assertJsonPath('data.0.child.id',1);
            $this->postJson('/api/admin/assignments/1/publish')->assertOk()->assertJsonPath('status', 'assigned');
            $this->getJson('/api/admin/assignments')->assertOk()->assertJsonCount(0, 'data');
            $this->getJson('/api/admin/assignments?include_added=1')->assertOk()
                ->assertJsonPath('data.0.id', 1)->assertJsonPath('data.0.status', 'assigned')
                ->assertJsonPath('data.0.published_at', fn ($date) => filled($date));
            $this->postJson('/api/admin/assignments/1/publish')->assertConflict();
            $this->actingAs($this->learner)->getJson('/api/child/assignments')->assertOk()
                ->assertJsonPath('data.0.external_activity.cover',$cover)
                ->assertJsonPath('data.0.external_activity.description','Count toys');
            $this->get(route('child.learning',['assignment'=>1]))->assertOk()->assertSee($cover)->assertSee('Count each toy');

            $second = User::factory()->create(['role'=>'child','status'=>'active']);
            DB::table('children')->insert(['user_id'=>$second->id,'date_of_birth'=>'2019-02-01','gender'=>'female']);
            DB::table('child_specialists')->insert(['child_id'=>2,'specialist_id'=>1,'status'=>'active','assigned_at'=>now()]);
            DB::table('learning_plans')->insert(['child_id'=>2,'specialist_id'=>1,'status'=>'active']);
            DB::table('goals')->insert(['learning_plan_id'=>2,'title'=>'More counting','status'=>'pending']);
            $this->actingAs($this->teacher)->postJson(route('api.specialist.assignments.store'), [
                'source'=>'external','child_id'=>2,'goal_id'=>2,'external_activity_id'=>1,
                'instructions'=>'Count in pairs','due_date'=>now()->addDay()->toDateString(),
            ])->assertCreated()->assertJsonPath('status','pending_review')->assertJsonPath('external_activity.cover',$cover);
            $this->assertDatabaseCount('external_activities', 1);
            $this->assertDatabaseCount('plan_activities', 2);
            $this->get($library)->assertOk()->assertSee('✓ Added')->assertSee('Pending admin')
                ->assertSee($second->full_name)->assertSee($this->learner->full_name);
            $this->actingAs($second)->getJson('/api/child/assignments')->assertOk()->assertJsonCount(0,'data');
            $this->actingAs($admin)->postJson('/api/admin/assignments/1/unpublish')
                ->assertOk()->assertJsonPath('status', 'pending_review')->assertJsonPath('published_at', null);
            $this->postJson('/api/admin/assignments/1/unpublish')->assertConflict();
            $this->actingAs($this->learner)->getJson('/api/child/assignments')->assertOk()->assertJsonCount(0, 'data');
            $this->actingAs($admin)->postJson('/api/admin/assignments/1/publish')->assertOk();
        } finally {
            \Illuminate\Support\Facades\File::delete(public_path($cover));
        }
    }

    public function test_external_activity_save_and_assign_preserves_the_chosen_activity(): void
    {
        (require glob(database_path('migrations/*_create_external_activities_table.php'))[0])->up();
        DB::statement('CREATE TABLE plan_activities (id INTEGER PRIMARY KEY)');
        (require database_path('migrations/2026_12_26_000001_add_activity_details.php'))->up();
        $url = route('specialist.external-activities.store');
        $data = ['type'=>'game', 'title'=>'Match shapes', 'url'=>'https://example.com/shapes'];
        $this->actingAs($this->teacher)->post($url, $data)
            ->assertRedirect(route('specialist.dashboard', ['screen'=>'library']));
        $this->post($url, ['next'=>'assign', 'title'=>'Counting', 'url'=>'https://example.com/count'] + $data)
            ->assertRedirect(route('specialist.dashboard', ['screen'=>'library']))->assertSessionHas('assignSavedId', 2);
        $this->get(route('specialist.dashboard', ['screen'=>'assignments']))
            ->assertRedirect(route('specialist.dashboard', ['screen'=>'library']));
        $this->assertDatabaseHas('external_activities', ['id'=>2, 'specialist_id'=>1, 'title'=>'Counting']);
        $this->postJson($url, ['instructions'=>'Match the shapes', 'difficulty'=>'easy'] + $data)
            ->assertCreated()->assertJsonPath('details.instructions','Match the shapes')->assertJsonPath('details.difficulty','easy');
    }

    public function test_family_preview_joins_as_child_only_after_valid_handoff(): void
    {
        (require glob(database_path('migrations/*_create_parent_child_table.php'))[0])->up();
        $parent = User::factory()->create(['role'=>'parent','status'=>'active']);
        $url = route('family.child-access', 1);
        $data = ['destination'=>'room', 'meeting'=>1, 'handoff'=>1];
        $this->actingAs($parent)->post($url, $data)->assertNotFound();
        $parent->children()->attach(1);
        $this->get(route('child.sessions', ['child'=>1]))->assertOk()
            ->assertSee($url)->assertDontSee(route('family.sessions.room', 1));
        $this->post($url, ['handoff'=>0] + $data)->assertSessionHasErrors('handoff');
        $this->post($url, ['meeting'=>999] + $data)->assertNotFound();
        $this->meeting->update(['scheduled_at'=>now()->addDay()]);
        $this->post($url, $data)->assertSessionHas('roomClosed');
        $this->assertAuthenticatedAs($parent);
        $this->meeting->update(['scheduled_at'=>now()]);
        $this->post($url, $data)->assertRedirect(route('child.session-room', 1));
        $this->assertAuthenticatedAs($this->learner);
        $this->get(route('child.session-room', 1))->assertOk()->assertSee(route('child.sessions'));
        $this->get(route('family.sessions.room', 1))->assertForbidden();
    }

    public function test_schedule_join_window_and_ownership(): void
    {
        $this->actingAs($this->learner)->get(route('child.sessions'))->assertOk()->assertSee('Join Session');
        $this->get(route('child.session-room',1))->assertOk();
        $this->postJson(route('api.memo.room.token',1))->assertOk()->assertJsonStructure(['participant_token','participants']);
        $this->meeting->update(['scheduled_at'=>now()->addDay()]);
        $this->postJson(route('api.memo.room.token',1))->assertStatus(409);
        $this->get(route('child.session-room',1))->assertStatus(409);
        $this->actingAs($this->teacher)->get(route('child.sessions'))->assertForbidden();
        $this->actingAs($this->learner)->get(route('child.session-room',999))->assertNotFound();
    }

    public function test_verified_attendance_and_separate_feedback(): void
    {
        $end = route('api.specialist.sessions.end',1);
        $rate = route('child.sessions.rate',1);
        $this->actingAs($this->learner)->postJson($rate,['rating'=>4])->assertStatus(409);
        $this->actingAs($this->teacher);
        Http::fake(['*'=>Http::response(['participants'=>array_map(fn ($user) => [
            'state'=>'ACTIVE','identity'=>LiveSession::identity($this->meeting,$user->id),
        ], [$this->learner,$this->teacher])])]);
        $this->postJson(route('api.memo.room.attendance',1))->assertJson(['attended'=>true]);
        $this->postJson($end)->assertOk();
        $this->postJson($end)->assertStatus(409);
        $this->postJson($rate,['rating'=>4])->assertForbidden();
        $this->post(route('specialist.sessions.feedback',1),['shared_feedback'=>'Good effort'])->assertRedirect();
        $this->actingAs($this->learner)->postJson($rate,['rating'=>6])->assertUnprocessable();
        $this->postJson($rate,['rating'=>2])->assertOk();
        $this->postJson($rate,['rating'=>5])->assertStatus(409);
        $this->assertDatabaseHas('sessions',['child_rating'=>2,'shared_feedback'=>'Good effort']);
        $this->assertDatabaseCount('notifications',1);
        $this->assertDatabaseCount('rewards',1);
        $this->get(route('child.sessions'))->assertOk()->assertSee('2/5');
    }

    public function test_room_modes_conflicts_and_whiteboard_restore(): void
    {
        $url = route('api.memo.room.update', 1);
        $mode = ['action'=>'mode', 'mode'=>'demo', 'revision'=>0];
        $stroke = ['action'=>'stroke', 'points'=>[['x'=>0.2,'y'=>0.4],['x'=>0.8,'y'=>0.3]], 'tool'=>'circle', 'color'=>'#123456', 'size'=>7];
        $this->actingAs($this->learner)->patchJson($url, $mode)->assertForbidden();
        $this->actingAs($this->teacher)->patchJson($url, $mode)->assertOk();
        $this->patchJson($url, $mode)->assertStatus(409);
        $this->patchJson($url, ['action'=>'board','revision'=>1])->assertOk();
        $this->actingAs($this->learner)->patchJson($url, $stroke+['revision'=>2])->assertForbidden();
        $this->actingAs($this->teacher)->patchJson($url, $stroke+['revision'=>2])->assertOk();
        $this->patchJson($url, ['action'=>'mode','mode'=>'practice','revision'=>3])->assertOk();
        $this->patchJson($url, $stroke+['revision'=>4])->assertForbidden();
        $this->actingAs($this->learner)->getJson(route('api.memo.room.state',1))->assertJsonPath('board.0.tool','circle');
        $this->patchJson($url, $stroke+['revision'=>4])->assertOk();
        $this->patchJson($url, ['action'=>'undo','revision'=>5])->assertJsonCount(1,'board');
        $this->patchJson($url, ['action'=>'clear','revision'=>6])->assertForbidden();
        $this->actingAs($this->teacher)->patchJson($url, ['action'=>'clear','revision'=>6])->assertJsonCount(0,'board');
        $this->meeting->update(['status'=>'cancelled']);
        $this->patchJson($url,$stroke+['revision'=>7])->assertStatus(409);
        $this->postJson(route('api.memo.room.token',1))->assertStatus(409);
    }

    public function test_authoritative_choice_and_assisted_result(): void
    {
        DB::statement('CREATE TABLE learning_plans (id INTEGER PRIMARY KEY,child_id INTEGER,specialist_id INTEGER)');
        DB::statement('CREATE TABLE goals (id INTEGER PRIMARY KEY,learning_plan_id INTEGER,title TEXT)');
        DB::statement('CREATE TABLE activities (id INTEGER PRIMARY KEY,title TEXT,template_key TEXT,content_json TEXT,is_active INTEGER)');
        DB::statement('CREATE TABLE plan_activities (id INTEGER PRIMARY KEY,goal_id INTEGER,activity_id INTEGER,status TEXT,assigned_to TEXT,published_at TEXT,external_url TEXT,completed_at TEXT,updated_at TEXT)');
        DB::table('learning_plans')->insert(['child_id'=>1,'specialist_id'=>1]);
        DB::table('goals')->insert(['learning_plan_id'=>1,'title'=>'Colors']);
        DB::table('activities')->insert(['title'=>'Choose','template_key'=>'choice','is_active'=>1,
            'content_json'=>json_encode(['question'=>'Which color?','options'=>['Red','Blue']])]);
        DB::table('plan_activities')->insert(['activity_id'=>1,'goal_id'=>1,'assigned_to'=>'child','status'=>'assigned']);
        $this->meeting->forceFill(['attended_at'=>now()])->save();
        $url = route('api.memo.room.update',1);
        $result = route('api.specialist.sessions.results',1);
        $select = ['action'=>'select','assignment_id'=>1,'revision'=>0];
        $answer = ['action'=>'answer','option'=>1];
        $score = ['assignment_id'=>1,'score'=>1,'max_score'=>1,'observed'=>1,'assistance'=>'independent',
            'duration_seconds'=>10,'attempts'=>14,'observations'=>'Private text'];
        $this->actingAs($this->teacher)->patchJson($url,$select)->assertNotFound();
        DB::table('plan_activities')->update(['published_at'=>now()]);
        $this->actingAs($this->learner)->patchJson($url,$select)->assertForbidden();
        $this->actingAs($this->teacher)->patchJson($url,$select)->assertJsonPath('activity.choice.question','Which color?');
        $this->patchJson($url,$answer+['revision'=>1])->assertOk();
        $this->postJson($result,$score)->assertStatus(409);
        $this->assertDatabaseHas('plan_activities',['status'=>'assigned']);
        $this->actingAs($this->learner)->patchJson($url,$answer+['revision'=>2])->assertOk();
        $this->assertDatabaseHas('plan_activities',['status'=>'in_progress']);
        $this->actingAs($this->teacher)->postJson($result,$score)->assertOk()->assertJsonMissing(['notes'=>'Private text']);
        $this->postJson($result,$score)->assertOk();
        $this->assertDatabaseCount('activity_results',1);
        $this->assertDatabaseHas('activity_results',['session_id'=>1,'attempts'=>1,'assistance'=>'direct_support']);
        $this->assertDatabaseHas('plan_activities',['status'=>'completed']);
        $this->actingAs($this->learner)->getJson(route('api.memo.room.state',1))->assertDontSee('Private text');
    }

    public function test_unrelated_child_and_observer_are_rejected(): void
    {
        $other = User::factory()->create(['role'=>'child','status'=>'active']);
        DB::table('children')->insert(['user_id'=>$other->id,'date_of_birth'=>'2018-05-01','gender'=>'male']);
        $this->actingAs($other)->get(route('child.session-room',1))->assertNotFound();
        $this->postJson(route('api.memo.room.token',1))->assertNotFound();
        $this->getJson(route('api.memo.room.state',1))->assertNotFound();
        $this->meeting->update(['status'=>'completed']);
        $this->postJson(route('child.sessions.rate',1),['rating'=>3])->assertNotFound();
        $this->postJson(route('specialist.sessions.feedback',1),['shared_feedback'=>'No'])->assertForbidden();
        $parent = User::factory()->create(['role'=>'parent','status'=>'active']);
        $this->actingAs($parent)->postJson(route('child.sessions.rate',1),['rating'=>3])->assertForbidden();
        $this->patchJson(route('api.memo.room.update',1),['action'=>'clear','revision'=>0])->assertForbidden();
    }
}
