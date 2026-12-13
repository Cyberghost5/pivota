<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Models\UsageLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function mockSocialiteUser(string $id, string $name, string $email, string $avatar): void
    {
        $socialiteUser = new SocialiteUser;
        $socialiteUser->map([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'avatar' => $avatar,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }

    public function test_redirect_shows_error_when_google_credentials_are_missing(): void
    {
        config()->set('services.google.client_id', null);
        config()->set('services.google.client_secret', null);

        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect(route('overview'));
        $response->assertSessionHas('auth_error');
    }

    public function test_redirect_sends_user_to_google_when_configured(): void
    {
        config()->set('services.google.client_id', 'test-client-id');
        config()->set('services.google.client_secret', 'test-client-secret');

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('redirect')->once()->andReturn(new RedirectResponse('https://accounts.google.com/o/oauth2/auth'));

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_first_time_google_callback_creates_user_and_logs_signup(): void
    {
        $this->mockSocialiteUser(
            id: 'google-12345',
            name: 'Ada Lovelace',
            email: 'ada@example.com',
            avatar: 'https://lh3.googleusercontent.com/a/ada'
        );

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('overview'));
        $this->assertAuthenticated();

        $user = User::where('email', 'ada@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('google-12345', $user->google_id);
        $this->assertSame('Ada Lovelace', $user->name);
        $this->assertSame('https://lh3.googleusercontent.com/a/ada', $user->avatar);
        $this->assertSame(1, $user->login_count);
        $this->assertNotNull($user->last_login_at);

        $this->assertDatabaseHas('usage_logs', [
            'user_id' => $user->id,
            'event_type' => 'signup',
            'status' => 'success',
        ]);
    }

    public function test_returning_google_user_increments_login_count_and_logs_login(): void
    {
        $existing = User::create([
            'name' => 'Old Name',
            'email' => 'ada@example.com',
            'google_id' => 'google-12345',
            'avatar' => 'https://old.example.com/a.png',
            'login_count' => 3,
        ]);

        $this->mockSocialiteUser(
            id: 'google-12345',
            name: 'Ada Updated',
            email: 'ada@example.com',
            avatar: 'https://lh3.googleusercontent.com/a/new'
        );

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('overview'));
        $this->assertAuthenticatedAs($existing);

        $existing->refresh();
        $this->assertSame(4, $existing->login_count);
        $this->assertSame('Ada Updated', $existing->name);
        $this->assertSame('https://lh3.googleusercontent.com/a/new', $existing->avatar);

        $this->assertDatabaseHas('usage_logs', [
            'user_id' => $existing->id,
            'event_type' => 'login',
            'status' => 'success',
        ]);
    }

    public function test_pending_pivot_draft_survives_google_login_and_triggers_auto_submit(): void
    {
        $saveResponse = $this->postJson(route('auth.pending-pivot'), [
            'category' => 'Relationships',
            'original_text' => 'I feel unheard when plans change at the last minute.',
        ]);

        $saveResponse->assertOk()->assertJson([
            'saved' => true,
            'redirect_url' => route('auth.google.redirect'),
        ]);

        $this->mockSocialiteUser(
            id: 'google-999',
            name: 'Tunde Bello',
            email: 'tunde@example.com',
            avatar: 'https://lh3.googleusercontent.com/a/tunde'
        );

        $callbackResponse = $this->get(route('auth.google.callback'));

        $callbackResponse->assertRedirect(route('pivot.create', ['auto_submit' => 1]));
        $this->assertAuthenticated();
        $this->assertSame('Relationships', session(GoogleAuthController::SESSION_PENDING_PIVOT)['category']);
        $this->assertSame(
            'I feel unheard when plans change at the last minute.',
            session(GoogleAuthController::SESSION_PENDING_PIVOT)['original_text']
        );
        $this->assertTrue((bool) session(GoogleAuthController::SESSION_PENDING_AUTO_SUBMIT));
    }

    public function test_cancelled_google_login_keeps_pending_draft_intact(): void
    {
        $this->postJson(route('auth.pending-pivot'), [
            'category' => 'Work',
            'original_text' => 'Deadlines keep shifting without discussion.',
        ])->assertOk();

        $response = $this->get(route('auth.google.callback', ['error' => 'access_denied']));

        $response->assertRedirect(route('pivot.create'));
        $response->assertSessionHas('auth_error');
        $this->assertGuest();
        $this->assertSame('Work', session(GoogleAuthController::SESSION_PENDING_PIVOT)['category']);
    }

    public function test_logout_signs_out_user_and_logs_event(): void
    {
        $user = User::create([
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'google_id' => 'google-12345',
            'login_count' => 1,
        ]);

        $response = $this->actingAs($user)->post(route('auth.logout'));

        $response->assertRedirect(route('overview'));
        $this->assertGuest();
        $this->assertDatabaseHas('usage_logs', [
            'user_id' => $user->id,
            'event_type' => 'logout',
            'status' => 'success',
        ]);
        $this->assertSame(1, UsageLog::where('user_id', $user->id)->where('event_type', 'logout')->count());
    }
}
