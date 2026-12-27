<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class FamilyChildProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        foreach ([
            '0001_01_01_000000_create_users_table',
            '2026_11_28_141026_create_children_table',
            '2026_11_28_142303_create_parent_child_table',
        ] as $migration) {
            (require database_path("migrations/{$migration}.php"))->up();
        }
    }

    public function test_parent_creates_a_child_linked_to_their_account(): void
    {
        $parent = User::factory()->create(['role' => 'parent', 'status' => 'active']);

        $response = $this->actingAs($parent)->post(route('family.children.store'), [
            'full_name' => 'Test Child',
            'date_of_birth' => '2018-01-01',
            'gender' => 'female',
        ]);

        $child = $parent->children()->sole();
        $this->view('child.navbar', ['child' => $child, 'familyMode' => true, 'stars' => 3])
            ->assertSeeInOrder(['Dashboard', 'My Tasks', 'Learning', 'Progress', 'Sessions', 'My profile', 'Test Child', 'Stars collected', 'Sign out'])
            ->assertSee('<dd>3</dd>', false)
            ->assertSee(route('child.tasks', ['child' => $child->id]))
            ->assertSee(route('family.space'))
            ->assertSee('images/memo-faq.png');
        $this->assertSame('Test Child', $child->user->full_name);
        $this->assertSame('child', $child->user->role);
        $response->assertRedirect(route('family.conversations', ['view' => 'tasks', 'child' => $child->id]));
        $this->get(route('family.space'))
            ->assertOk()
            ->assertDontSee('id="profiles"', false)
            ->assertSee('action="'.route('family.child-access', $child).'"', false);

        $this->post(route('family.children.store'), [
            'full_name' => 'Second Child',
            'date_of_birth' => '2019-01-01',
            'gender' => 'male',
        ])->assertRedirect();
        $this->get(route('family.space'))
            ->assertOk()
            ->assertSee('<dialog id="profiles"', false)
            ->assertSee('name="handoff" value="1"', false)
            ->assertSee('action="'.route('family.child-access', $child).'"', false)
            ->assertSee('Test Child')
            ->assertSee('Second Child');

        $this->post(route('family.child-access', $child), ['handoff'=>1,'destination'=>'home'])
            ->assertRedirect(route('child.home'));
        $this->assertAuthenticatedAs($child->user);

        $otherParent = User::factory()->create(['role' => 'parent', 'status' => 'active']);
        $this->actingAs($otherParent)->get(route('child.home', ['child' => $child->id]))->assertNotFound();
    }

    public function test_child_profiles_require_an_active_parent(): void
    {
        $specialist = User::factory()->create(['role' => 'specialist', 'status' => 'active']);
        $this->actingAs($specialist)->post(route('family.children.store'), [
            'full_name' => 'Test Child',
            'date_of_birth' => '2018-01-01',
            'gender' => 'female',
        ])->assertForbidden();

        $this->assertDatabaseCount('children', 0);
    }
}
