<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class OverviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (['users', 'notifications'] as $name) {
            (require glob(database_path("migrations/*_create_{$name}_table.php"))[0])->up();
        }
        view()->share('errors', new ViewErrorBag());
        $this->withoutVite();
    }

    public function test_family_dashboard_prioritizes_tasks_and_sessions(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'parent', 'status'=>'active']));
        $base = ['screen'=>'dashboard','specialists'=>collect()];
        $this->view('family.conversations', $base + ['children'=>collect(), 'selected'=>null])
            ->assertSee('Start with a child profile')->assertDontSee('Request Session');
        $selected = (object) ['user'=>(object)['full_name'=>'Sample Child'], 'id'=>4, 'date_of_birth'=>now()->subYears(6)];
        $this->view('family.conversations', $base + [
            'children'=>collect([$selected]), 'selected'=>$selected, 'linkedSpecialists'=>collect(),
            'tasks'=>new LengthAwarePaginator([], 0, 3), 'pendingLinks'=>1,
        ])->assertSeeInOrder(['Today’s tasks', 'Upcoming sessions', 'Messages', 'Specialists and reports'])
            ->assertSee('1 pending')->assertSee('Choose active child')->assertDontSee('family-child-picker');
    }

    public function test_specialist_dashboard_handles_empty_weeks(): void
    {
        foreach (['sessions', 'plan_activities'] as $name) {
            (require glob(database_path("migrations/*_create_{$name}_table.php"))[0])->up();
        }
        $scope = new class {
            public function assignments() { return \App\Models\PlanActivity::query(); }
            public function sessions() { return \App\Models\Session::query(); }
        };
        $chart = array_fill(0, 6, ['label'=>'Week', 'published'=>0, 'completed'=>0]);
        $this->view('specialist.dashboard', [
            'scope'=>$scope, 'chart'=>$chart, 'account'=>User::factory()->make(),
            'now'=>now(), 'todaySessions'=>collect(), 'liveSession'=>null,
            'sessionChildren'=>collect(), 'linkedCount'=>0, 'pendingCount'=>0,
            'completedCount'=>0, 'aiDraftCounts'=>collect(),
        ])->assertSee('No activity in the last six weeks')->assertSee('View Sessions');
    }

    public function test_admin_dashboard_has_review_destinations(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'admin','status'=>'active']))
            ->get(route('admin.dashboard'))->assertOk()
            ->assertSee('data-specialists-url')->assertSee('data-assignments-url');
    }
}
