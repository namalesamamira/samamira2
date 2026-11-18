<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function mockGoogleUser(string $id = 'google-123', string $email = 'google@example.test'): void
    {
        $googleUser = (new GoogleUser)->map(['id' => $id, 'name' => 'Google User', 'email' => $email]);
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }

    public function test_google_callback_creates_and_logs_in_a_social_only_user(): void
    {
        $this->mockGoogleUser();
        $this->get('/auth/google/callback')->assertRedirect('/dashboard');
        $user = User::where('google_id', 'google-123')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasPassword());
        $this->assertTrue($user->hasGoogleAccount());
    }

    public function test_callback_links_an_existing_email_without_creating_a_duplicate(): void
    {
        $user = User::factory()->create(['email' => 'google@example.test']);
        $this->mockGoogleUser();
        $this->get('/auth/google/callback')->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-123', $user->fresh()->google_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_authenticated_user_can_link_google_from_their_profile(): void
    {
        $user = User::factory()->create();
        $this->mockGoogleUser();
        $this->actingAs($user)->withSession(['google_link_user_id' => $user->id])
            ->get('/auth/google/callback')->assertRedirect(route('profile.edit'))->assertSessionHas('status', 'google-linked');
        $this->assertSame('google-123', $user->fresh()->google_id);
    }

    public function test_google_account_already_linked_to_another_user_is_rejected(): void
    {
        User::factory()->create(['google_id' => 'google-123']);
        $user = User::factory()->create();
        $this->mockGoogleUser();
        $this->actingAs($user)->withSession(['google_link_user_id' => $user->id])
            ->get('/auth/google/callback')->assertRedirect(route('profile.edit'))->assertSessionHas('error');
        $this->assertNull($user->fresh()->google_id);
    }

    public function test_unlink_requires_a_password_to_prevent_lockout(): void
    {
        $user = User::factory()->create(['password' => null, 'google_id' => 'google-123']);
        $this->actingAs($user)->delete('/auth/google')->assertSessionHasErrors('google');
        $this->assertSame('google-123', $user->fresh()->google_id);
    }

    public function test_user_with_a_password_can_unlink_google(): void
    {
        $user = User::factory()->create(['google_id' => 'google-123']);
        $this->actingAs($user)->delete('/auth/google')->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'google-unlinked');
        $this->assertNull($user->fresh()->google_id);
    }
}
