<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\SpecialistLinkRequest;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SpecialistDirectoryTest extends TestCase
{
    private User $admin;
    private User $parent;
    private User $specialist;
    private const DIRECTORY = '/api/admin/specialist-directory';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (['users','children','parent_child','specialists','child_specialists','notifications','specialist_link_requests','specialist_profile_requests'] as $name) {
            (require glob(database_path("migrations/*_create_{$name}_table.php"))[0])->up();
        }
        (require glob(database_path('migrations/*_add_specialist_review_to_link_requests.php'))[0])->up();
        (require database_path('migrations/2026_12_27_000004_link_request_rejection.php'))->up();
        $this->admin = User::factory()->create(['role'=>'admin']);
        $this->parent = User::factory()->create(['role'=>'parent','full_name'=>'Jane Smith']);
        $this->specialist = User::factory()->create(['role'=>'specialist','full_name'=>'Mona Ali']);
        $profile = $this->specialist->specialistProfile()->create(['specialization'=>'Speech','qualification'=>'BA','experience_years'=>3]);
        $profile->forceFill(['verification_status'=>'approved'])->save();
        $child = User::factory()->create(['role'=>'child','full_name'=>'Sam Smith'])->childProfile()
            ->create(['gender'=>'male','date_of_birth'=>'2018-04-03']);
        $this->parent->children()->attach($child->id);
    }

    public function test_profile_update_queue_compares_changes_and_applies_only_approved_requests(): void
    {
        $store = route('specialist.profile-requests.store');
        $input = ['specialization'=>'Speech','qualification'=>'MA','experience_years'=>3,'supporting_note'=>'New degree'];
        $this->actingAs($this->specialist)->post($store,$input)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('specialists',['qualification'=>'BA']);
        $this->assertDatabaseHas('notifications',['user_id'=>$this->admin->id,'type'=>'specialist.profile.pending']);
        $url = route('api.admin.specialist-profiles.review',1);
        $this->postJson($url,['decision'=>'approved'])->assertForbidden();
        $this->actingAs($this->admin)->getJson(self::DIRECTORY.'?tab=updates&search=Mona')
            ->assertOk()->assertJsonPath('pending.updates',1)->assertJsonCount(1,'data.0.changes')
            ->assertJsonPath('data.0.changes.0.current','BA')->assertJsonPath('data.0.changes.0.proposed','MA')
            ->assertJsonPath('data.0.note','New degree');
        $this->postJson($url,['decision'=>'rejected'])->assertOk();
        $this->assertDatabaseHas('specialists',['qualification'=>'BA']);
        $this->postJson($url,['decision'=>'approved'])->assertConflict();
        $this->actingAs($this->specialist)->post($store,$input)->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->postJson(route('api.admin.specialist-profiles.review',2),['decision'=>'approved'])->assertOk();
        $this->assertDatabaseHas('specialists',['qualification'=>'MA','verification_status'=>'approved']);
        $this->assertDatabaseHas('notifications',['user_id'=>$this->specialist->id,'type'=>'profile.request:2']);
        $this->getJson(self::DIRECTORY.'?tab=updates')->assertJsonPath('total',0);
        $this->withoutVite()->get('/admin/children')->assertOk()->assertSee('data-children="1"',false);
    }

    private function requestLink(): void
    {
        $this->actingAs($this->parent)->post(route('family.specialists.request',1), ['child_id'=>1])->assertRedirect();
        $this->assertSame('pending', SpecialistLinkRequest::sole()->status);
    }

    public function test_admin_only_sees_accepted_requests_for_approval_and_links_once(): void
    {
        $this->requestLink();
        $url = route('api.admin.specialist-links.review',1);
        $this->getJson(self::DIRECTORY)->assertForbidden();
        $this->actingAs($this->admin)->postJson($url,['decision'=>'approved'])->assertConflict();
        $this->getJson(self::DIRECTORY.'?tab=children')->assertOk()->assertJsonCount(0,'data')->assertJsonPath('pending.children',0);
        $this->actingAs($this->specialist)->post(route('specialist.link-requests.review',1),['decision'=>'accept'])->assertRedirect();
        $this->assertDatabaseCount('child_specialists',0);
        $this->actingAs($this->admin)->getJson(self::DIRECTORY.'?specialization=Speech&search=Mona')
            ->assertOk()->assertJsonPath('data.0.specialist','Mona Ali')->assertJsonPath('pending.children',1);
        $this->getJson(self::DIRECTORY.'?tab=children&status=awaiting_admin&search=Jane')
            ->assertOk()->assertJsonPath('data.0.child','Sam Smith')->assertJsonPath('data.0.parents.0','Jane Smith');
        $this->postJson($url,['decision'=>'approved'])->assertOk();
        $this->postJson($url,['decision'=>'approved'])->assertConflict();
        $this->assertDatabaseCount('child_specialists',1);
        $this->getJson(self::DIRECTORY.'?tab=children&status=linked')
            ->assertOk()->assertJsonPath('total',1)->assertJsonPath('pending.children',0);
        $this->assertDatabaseHas('notifications',['user_id'=>$this->specialist->id,'title'=>'Specialist link Approved']);
    }

    public function test_specialist_request_tabs_and_resubmission(): void
    {
        $this->withoutVite();
        foreach (['sessions','learning_plans','goals','plan_activities'] as $table) {
            (require glob(database_path("migrations/*_create_{$table}_table.php"))[0])->up();
        }
        $this->requestLink();
        $url = route('specialist.dashboard',['screen'=>'link-requests']);
        $review = route('specialist.link-requests.review',1);
        $admin = route('api.admin.specialist-links.review',1);
        $date = now(\App\Models\Session::DISPLAY_TIMEZONE)->toDateString();
        $this->actingAs($this->specialist)->get($url.'?q=Jane&date='.$date)
            ->assertOk()->assertSee('Sam Smith')->assertSee('Confirm rejection')->assertDontSee('View Profile');
        $this->get($url.'?q=Sam')->assertSee('Jane Smith');
        $this->get($url.'?q=Unknown')->assertSee('No matching requests');
        $this->get($url.'?date=2001-01-01')->assertSee('No matching requests');
        $this->post($review,['decision'=>'decline'])->assertSessionHasErrors('rejection_reason');
        $this->post($review,['decision'=>'decline','rejection_reason'=>'No slots'])->assertRedirect();
        $this->get($url.'?tab=declined')->assertSee('Rejected by you')->assertSee('No slots');
        $this->requestLink();
        $this->assertNull(SpecialistLinkRequest::sole()->rejection_reason);
        $this->actingAs($this->specialist)->post($review,['decision'=>'accept'])->assertRedirect();
        $this->get($url.'?tab=awaiting_admin')->assertSee('Waiting for admin')->assertDontSee('View Profile');
        $this->actingAs($this->admin)->postJson($admin,['decision'=>'declined'])->assertUnprocessable();
        $this->postJson($admin,['decision'=>'declined','rejection_reason'=>'Please verify'])->assertOk();
        $this->actingAs($this->specialist)->get($url.'?tab=declined')->assertSee('Rejected by admin')->assertSee('Please verify');
        $this->requestLink();
        $this->actingAs($this->specialist)->post($review,['decision'=>'accept'])->assertRedirect();
        $this->actingAs($this->admin)->postJson($admin,['decision'=>'approved'])->assertOk();
        $this->actingAs($this->specialist)->get($url.'?tab=approved')->assertOk()->assertSee('View Profile');
    }

    public function test_specialist_decline_never_reaches_the_admin_queue(): void
    {
        $this->requestLink();
        $this->actingAs($this->specialist)->post(route('specialist.link-requests.review',1),['decision'=>'decline','rejection_reason'=>'No availability'])->assertRedirect();
        $this->actingAs($this->admin)->getJson(self::DIRECTORY.'?tab=children')
            ->assertOk()->assertJsonCount(0,'data')->assertJsonPath('pending.children',0);
        $this->assertDatabaseCount('child_specialists',0);
    }

    public function test_decline_never_grants_access(): void
    {
        $this->requestLink();
        $this->actingAs($this->specialist)->post(route('specialist.link-requests.review',1),['decision'=>'accept'])->assertRedirect();
        $this->actingAs($this->admin)->postJson(route('api.admin.specialist-links.review',1),['decision'=>'declined','rejection_reason'=>'Check details'])->assertOk();
        $this->assertDatabaseCount('child_specialists',0);
        $this->getJson(self::DIRECTORY.'?tab=children&status=declined')->assertJsonPath('total',1);
    }

    public function test_legacy_relationships_are_visible_without_a_request(): void
    {
        DB::table('child_specialists')->insert(['child_id'=>1,'specialist_id'=>1,'assigned_at'=>now(),'status'=>'active']);
        $this->actingAs($this->admin)->getJson(self::DIRECTORY.'?tab=children&search=Sam')
            ->assertOk()->assertJsonPath('data.0.status','linked')->assertJsonPath('data.0.parents.0','Jane Smith');
    }
}
