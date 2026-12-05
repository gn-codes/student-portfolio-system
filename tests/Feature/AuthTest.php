<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, bool $active = true): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'is_active' => $active])->save();

        return $user;
    }

    public function test_student_can_login_and_logout(): void
    {
        $user = $this->makeUser('student');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->makeUser('student', false);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_student_cannot_open_admin_page(): void
    {
        $this->actingAs($this->makeUser('student'))->get('/admin')->assertForbidden();
    }

    public function test_admin_can_open_admin_page(): void
    {
        $this->actingAs($this->makeUser('admin'))->get('/admin')->assertOk();
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }
}
