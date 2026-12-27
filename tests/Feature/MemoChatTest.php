<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MemoChatTest extends TestCase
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
        config(['memo.ollama.voice_dir' => null]);
        Http::preventStrayRequests();
    }

    private function child(): User
    {
        $parent = User::factory()->create(['role' => 'parent', 'status' => 'active']);
        $this->actingAs($parent)->post(route('family.children.store'), [
            'full_name' => 'Demo Child', 'date_of_birth' => '2018-01-01', 'gender' => 'female',
        ])->assertRedirect();
        return $parent->children()->sole()->user;
    }

    public function test_child_can_ask_a_followup_without_sending_profile_data(): void
    {
        $user = $this->child();
        Http::fake(['127.0.0.1:11434/api/chat' => Http::response(['message' => ['content' => json_encode(['english'=>'Four apples.', 'reply'=>'أربع تفاحات.'])]])]);
        $this->actingAs($user)->postJson(route('child.memo.chat'), [
            'page' => 'tasks', 'message' => 'ولو زدت واحدة؟',
            'history' => [['question' => 'كم تفاحة عندي إذا جمعت اثنتين وواحدة؟', 'reply' => 'ثلاث تفاحات.']],
        ])->assertOk()->assertJson(['reply' => 'أربع تفاحات.', 'audio' => null]);
        Http::assertSent(fn ($request) => $request->url() === 'http://127.0.0.1:11434/api/chat'
            && array_column($request['messages'], 'role') === ['system', 'user', 'assistant', 'user']
            && $request['messages'][3]['content'] === 'ولو زدت واحدة؟'
            && !str_contains($request->body(), 'Demo Child'));
    }

    public function test_small_talk_goes_directly_to_arabic_without_speaking_stage_directions(): void
    {
        Http::fake(['*' => Http::response(['message' => ['content' => '(يبتسم) أنا بخير يا صديقي! 😊']])]);
        $this->actingAs($this->child())->postJson(route('child.memo.chat'), [
            'page' => 'home', 'message' => 'كيف حالك اليوم؟',
        ])->assertOk()->assertJson(['reply' => 'أنا بخير يا صديقي!']);
        Http::assertSent(fn ($request) => !isset($request['format']) && $request['options']['num_predict'] <= 70);
    }

    public function test_quick_greeting_does_not_call_ollama(): void
    {
        Http::fake();
        $this->actingAs($this->child())->postJson(route('child.memo.chat'), [
            'page' => 'home', 'message' => 'مرحبا ميمو كيف حالك؟',
        ])->assertOk()->assertJson(['reply' => 'أنا بخير! كيف كان يومك؟']);
        Http::assertNothingSent();
    }

    public function test_access_and_history_limits_are_enforced_before_inference(): void
    {
        Http::fake();
        $url = route('child.memo.chat');
        $this->postJson($url)->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => 'specialist', 'status' => 'active']))
            ->postJson($url)->assertForbidden();
        $this->actingAs($this->child())->postJson($url, [
            'page' => 'room', 'message' => str_repeat('x', 451), 'history' => array_fill(0,4,[]),
        ])->assertUnprocessable()->assertJsonValidationErrors(['page','message','history']);
        Http::assertNothingSent();
    }

    public function test_offline_service_returns_no_internal_details(): void
    {
        Http::fake(['*' => Http::failedConnection()]);
        $this->actingAs($this->child())->postJson(route('child.memo.chat'), [
            'page' => 'learning', 'message' => 'احكيلي قصة',
        ])->assertStatus(503)->assertExactJson(['error' => 'offline']);
    }
}
