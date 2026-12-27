<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountsTest extends TestCase
{
    private User $admin;
    private const API = '/api/admin/accounts';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (['users','children','parent_child','specialists','child_specialists'] as $name) {
            (require glob(database_path("migrations/*_create_{$name}_table.php"))[0])->up();
        }
        DB::statement('ALTER TABLE specialists ADD credential_document_path TEXT');
        $this->admin = User::factory()->create(['role'=>'admin']);
        $this->actingAs($this->admin);
    }

    public function test_admins_are_excluded_and_only_admins_can_manage_accounts(): void
    {
        $url = self::API.'/'.$this->admin->id;
        $this->getJson(self::API)->assertJsonPath('total', 0);
        $this->getJson($url)->assertNotFound();
        $this->patchJson($url, ['full_name'=>'Changed'])->assertMethodNotAllowed();
        $this->patchJson($url.'/status', ['status'=>'inactive'])->assertNotFound();
        $this->postJson(self::API, ['role'=>'parent'])->assertMethodNotAllowed();
        $parent = User::factory()->create();
        $this->patchJson(self::API.'/'.$parent->id, ['role'=>'admin'])->assertMethodNotAllowed();
        $this->actingAs($parent)->getJson(self::API)->assertForbidden();
        $this->postJson(self::API, ['role'=>'parent'])->assertMethodNotAllowed();
    }

    public function test_counts_search_sort_and_pagination(): void
    {
        User::factory()->count(25)->create();
        User::factory()->create(['phone'=>'07912345','status'=>'suspended']);
        $this->getJson(self::API.'?role=parent&status=suspended')->assertOk()->assertJsonPath('counts.all',26)
            ->assertJsonPath('counts.active',25)->assertJsonPath('total',1);
        $this->getJson(self::API.'?search=079123')->assertJsonPath('data.0.phone','07912345');
        $this->getJson(self::API.'?page=2&sort=full_name&direction=asc')->assertJsonCount(1,'data');
        $this->getJson(self::API.'?sort=password')->assertUnprocessable();
    }

    public function test_family_details_password_and_status(): void
    {
        $data = ['full_name'=>'Alex Doe','email'=>'alex@example.test','password'=>'testValue123'];
        $parent = User::factory()->create($data);
        $id = $parent->id;
        $learner = User::factory()->create(['role'=>'child','full_name'=>'Taylor']);
        $child = $learner->id;
        $profile = $learner->childProfile()->create(['date_of_birth'=>'2019-01-01','gender'=>'female']);
        $parent->children()->attach($profile->id);
        $this->getJson(self::API.'/'.$child)->assertJsonPath('child.parents.0','Alex Doe');
        $this->getJson(self::API.'/'.$id)->assertJsonPath('children.0','Taylor');
        $url = self::API.'/'.$id;
        $changes = ['full_name'=>'Alex Smith','email'=>'other@example.test','phone'=>'123',
            'password'=>'newTest123','password_confirmation'=>'newTest123'];
        $this->patchJson($url,$changes)->assertMethodNotAllowed();
        $this->patchJson($url.'/status',['status'=>'suspended'] + $changes)->assertUnprocessable();
        $this->patchJson($url.'/status',['status'=>'approved'])->assertUnprocessable();
        foreach (['inactive','suspended','active'] as $status) {
            $this->patchJson($url.'/status',compact('status'))->assertOk()->assertJsonPath('status',$status);
        }
        $parent = User::findOrFail($id);
        $this->assertSame('Alex Doe', $parent->full_name);
        $this->assertSame($data['email'], $parent->email);
        $this->assertNull($parent->phone);
        $this->assertTrue(Hash::check($data['password'], $parent->password));
        $this->assertDatabaseCount('parent_child',1);
    }

    public function test_specialist_verification_is_read_only(): void
    {
        $user = User::factory()->create(['role'=>'specialist']);
        $user->specialistProfile()->create(['specialization'=>'Learning','experience_years'=>5,'qualification'=>'BA']);
        $url = self::API.'/'.$user->id;
        $this->getJson($url)->assertJsonPath('specialist.verification_status','pending')->assertJsonPath('children_count',0);
        $this->patchJson($url,['verification_status'=>'approved'])->assertMethodNotAllowed();
    }
}
