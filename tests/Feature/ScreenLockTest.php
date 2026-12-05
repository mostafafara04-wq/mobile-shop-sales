<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ScreenLockTest extends TestCase
{
    public function test_lock_state_survives_a_page_refresh_and_blocks_state_changing_requests(): void
    {
        $this->actingAs($this->user());
        $this->registerLockTestPage();

        $this->postJson(route('screen-lock.lock'))
            ->assertOk()
            ->assertJson(['locked' => true]);

        $this->assertTrue((bool) session('screen_locked'));

        $this->get('/__screen-lock-test')
            ->assertOk()
            ->assertSee('id="screen-lock-overlay"', false)
            ->assertSee('data-initially-locked="1"', false);

        $this->postJson(route('logout'))->assertStatus(423);
        $this->assertAuthenticated();
        $this->assertTrue((bool) session('screen_locked'));
    }

    public function test_wrong_password_keeps_screen_locked(): void
    {
        $this->actingAs($this->user());
        $this->postJson(route('screen-lock.lock'))->assertOk();

        $this->postJson(route('screen-lock.unlock'), ['password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'كلمة المرور غير صحيحة. حاول مرة أخرى.');

        $this->assertTrue((bool) session('screen_locked'));
        $this->assertAuthenticated();
    }

    public function test_correct_password_unlocks_without_logging_out(): void
    {
        $this->actingAs($this->user());
        $this->postJson(route('screen-lock.lock'))->assertOk();

        $this->postJson(route('screen-lock.unlock'), ['password' => 'correct-password'])
            ->assertOk()
            ->assertJson(['unlocked' => true]);

        $this->assertFalse((bool) session('screen_locked'));
        $this->assertAuthenticated();
    }

    public function test_unlocked_page_contains_the_idle_lock_interface(): void
    {
        $this->actingAs($this->user());
        $this->registerLockTestPage();

        $this->get('/__screen-lock-test')
            ->assertOk()
            ->assertSee('id="screen-lock-overlay"', false)
            ->assertSee('data-initially-locked="0"', false)
            ->assertSee('5 * 60 * 1000', false);
    }

    private function user(): User
    {
        $user = new User();
        $user->forceFill([
            'id' => 1,
            'name' => 'Lock Screen Test',
            'email' => 'screen-lock@example.test',
            'email_verified_at' => now(),
            'password' => Hash::make('correct-password'),
        ]);

        return $user;
    }

    private function registerLockTestPage(): void
    {
        Route::middleware(['web', 'auth'])
            ->get('/__screen-lock-test', fn () => view('partials.screen-lock'));
    }
}
