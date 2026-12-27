<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MemoGuideTest extends TestCase
{
    public function test_child_layout_exposes_one_voice_control_without_a_companion_panel(): void
    {
        Route::get('/guide-test', fn () => view('child.layout'))->name('child.guide-test');
        $response = $this->get('/guide-test')->assertOk()
            ->assertSee('data-page="child.guide-test"', false)
            ->assertSee('js/memo-guide.js')
            ->assertSee('js/memo-buddy.js')
            ->assertDontSee('Memo Companion');
        $this->assertSame(1, substr_count($response->getContent(), 'id="memo-guide"'));
        foreach (range(0, 16) as $clip) {
            $this->assertFileExists(public_path("media/memo/{$clip}.wav"));
        }
    }
}
