<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Models\Reflection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PivotViewsTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(): User
    {
        return User::create([
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'google_id' => 'google-view-test',
            'avatar' => 'https://lh3.googleusercontent.com/a/ada',
            'login_count' => 1,
        ]);
    }

    private function createReflection(User $user, bool $completed = false): Reflection
    {
        return Reflection::create([
            'user_id' => $user->id,
            'category' => 'Relationships',
            'original_text' => 'I just found out my partner was dishonest with me.',
            'feeling' => 'Betrayal and deep hurt',
            'what_matters_beneath' => 'Trust, fidelity, and relational integrity',
            'action_statement' => 'I need to have a direct conversation with you to address this breach of trust.',
            'one_next_step' => 'Schedule a private phone or video call to discuss the situation directly.',
            'insight' => 'Prioritizing your need for truth and self-respect is essential right now.',
            'is_completed' => $completed,
            'completed_at' => $completed ? now() : null,
        ]);
    }

    public function test_guest_can_view_empty_overview_with_google_signin_button(): void
    {
        $response = $this->get(route('overview'));

        $response->assertOk();
        $response->assertSee('Feel it.');
        $response->assertSee('Understand it.');
        $response->assertSee('Pivot.');
        $response->assertSee('Pivot a thought');
        $response->assertSee('Sign in with Google');
        $response->assertDontSee('Private by design');
        $response->assertSee('Your themes will appear here as you reflect.');
    }

    public function test_signed_in_overview_renders_populated_stats_themes_and_last_reflection(): void
    {
        $user = $this->createUser();
        $reflection = $this->createReflection($user, completed: true);

        $response = $this->actingAs($user)->get(route('overview'));

        $response->assertOk();
        $response->assertSee('Sign out');
        $response->assertDontSee('Sign in with Google');
        $response->assertSee('Relationships');
        $response->assertSee($reflection->action_statement);
        $response->assertSee('Last reflection');
    }

    public function test_pivot_input_view_renders_categories_and_option_b_modal_for_guests(): void
    {
        $response = $this->get(route('pivot.create'));

        $response->assertOk();
        $response->assertSee("What's bothering you?");
        $response->assertSee('Help me pivot');
        $response->assertSee('Listening...');
        $response->assertSee('Continue with Google');
        foreach (Reflection::CATEGORIES as $category) {
            $response->assertSee($category);
        }
    }

    public function test_pivot_input_restores_pending_draft_and_enables_auto_submit_after_signin(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->withSession([
                GoogleAuthController::SESSION_PENDING_PIVOT => [
                    'category' => 'Work',
                    'original_text' => 'My work is constantly overlooked in meetings.',
                ],
                GoogleAuthController::SESSION_PENDING_AUTO_SUBMIT => true,
            ])
            ->get(route('pivot.create', ['auto_submit' => 1]));

        $response->assertOk();
        $response->assertSee('My work is constantly overlooked in meetings.');
        $response->assertSee('data-auto-submit="1"', false);
    }

    public function test_result_view_renders_reflection_and_donation_link_from_env(): void
    {
        config()->set('services.pivot.donation_url', 'https://example.com/donate');
        $user = $this->createUser();
        $reflection = $this->createReflection($user);

        $response = $this->actingAs($user)->get(route('pivot.result', $reflection));

        $response->assertOk();
        $response->assertSee("Here's another way");
        $response->assertSee('Betrayal and deep hurt');
        $response->assertSee('Trust, fidelity, and relational integrity');
        $response->assertSee('Copy statement');
        $response->assertSee('Enjoying this? Consider making a donation to the developers');
        $response->assertSee('https://example.com/donate');
    }

    public function test_reflections_index_shows_empty_and_populated_states_with_status_change(): void
    {
        $guestResponse = $this->get(route('reflections.index'));
        $guestResponse->assertOk();
        $guestResponse->assertSee('Your journal starts with one honest thought.');

        $user = $this->createUser();
        $this->createReflection($user, completed: false);
        $this->createReflection($user, completed: true);

        $authResponse = $this->actingAs($user)->get(route('reflections.index'));
        $authResponse->assertOk();
        $authResponse->assertSee('Reflection saved');
        $authResponse->assertSee('Action completed');
        $authResponse->assertSee('Clear all reflections');
        $authResponse->assertSee('Clear all reflections?');
    }

    public function test_reflection_detail_renders_both_incomplete_and_completed_button_states(): void
    {
        $user = $this->createUser();
        $incomplete = $this->createReflection($user, completed: false);
        $complete = $this->createReflection($user, completed: true);

        $res1 = $this->actingAs($user)->get(route('reflections.show', $incomplete));
        $res1->assertOk();
        $res1->assertSee('A closer look.');
        $res1->assertSee('Mark action as done');

        $res2 = $this->actingAs($user)->get(route('reflections.show', $complete));
        $res2->assertOk();
        $res2->assertSee('Action completed');
    }
}
