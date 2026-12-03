<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_page_loads(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Sign in');
    }

    public function test_a_user_can_sign_in(): void
    {
        $user = User::factory()->create(['email' => 'demo@workflow.test']);

        $this->post(route('login.store'), [
            'email' => 'demo@workflow.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_is_refused(): void
    {
        User::factory()->create(['email' => 'demo@workflow.test']);

        $this->post(route('login.store'), [
            'email' => 'demo@workflow.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_repeated_failures_are_throttled(): void
    {
        User::factory()->create(['email' => 'demo@workflow.test']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'demo@workflow.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => 'demo@workflow.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_new_account_can_be_created(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Nour Hassan',
            'email' => 'nour@workflow.test',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'nour@workflow.test', 'role' => 'member']);
    }

    public function test_an_existing_email_cannot_be_registered_twice(): void
    {
        User::factory()->create(['email' => 'nour@workflow.test']);

        $this->post(route('register.store'), [
            'name' => 'Nour Hassan',
            'email' => 'nour@workflow.test',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_user_can_sign_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('workflows.index'))->assertRedirect(route('login'));
        $this->get(route('drafts.index'))->assertRedirect(route('login'));
    }
}
