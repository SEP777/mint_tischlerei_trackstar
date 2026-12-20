<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/admin/textbausteine')->assertRedirect('/login');
        $this->post('/anfragen')->assertRedirect('/login');
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['password' => 'geheim123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'geheim123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_wrong_password_shows_german_error(): void
    {
        $user = User::factory()->create(['password' => 'geheim123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'falsch'])
            ->assertSessionHasErrors(['email' => 'E-Mail oder Passwort ist falsch.']);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => 'x@tischlerei.test', 'password' => 'falsch']);
        }

        $this->post('/login', ['email' => 'x@tischlerei.test', 'password' => 'falsch'])->assertStatus(429);
    }

    public function test_every_employee_gets_a_login_and_seeding_twice_creates_no_duplicates(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(5, User::count());
        $this->assertNotNull(User::where('email', 'sabine@tischlerei.test')->first()->employee_id);
    }
}
