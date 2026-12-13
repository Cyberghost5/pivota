<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Models\Reflection;
use App\Models\UsageLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PivotWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $suffix = '1'): User
    {
        return User::create([
            'name' => "Pivot User {$suffix}",
            'email' => "user{$suffix}@example.com",
            'google_id' => "google-id-{$suffix}",
            'avatar' => "https://lh3.googleusercontent.com/a/user{$suffix}",
            'login_count' => 1,
        ]);
    }

    private function fakeGeminiSuccess(): void
    {
        config()->set('services.gemini.api_key', 'test-gemini-key');
        config()->set('services.gemini.model', 'gemini-4-hydrogen');

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response([
                'id' => 'v1_test_interaction',
                'status' => 'completed',
                'model' => 'gemini-4-hydrogen',
                'steps' => [
                    [
                        'type' => 'model_output',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => json_encode([
                                    'feeling' => 'Betrayal and deep hurt',
                                    'what_matters_beneath' => 'Trust, fidelity, and relational integrity',
                                    'action_statement' => '"I have learned from a reliable source that you have been unfaithful, and I need to have a direct conversation with you."',
                                    'one_next_step' => 'Schedule a private phone or video call to present the information and decide how to proceed.',
                                    'insight' => 'Prioritizing your need for truth and self-respect is more important than maintaining the status quo.',
                                ]),
                            ],
                        ],
                    ],
                ],
                'usage' => [
                    'total_input_tokens' => 145,
                    'total_output_tokens' => 98,
                    'total_tokens' => 243,
                ],
            ], 200),
        ]);
    }

    public function test_guest_cannot_post_pivot_directly(): void
    {
        $response = $this->post(route('pivot.store'), [
            'category' => 'Work',
            'original_text' => 'Testing guest block.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('reflections', 0);
    }

    public function test_authenticated_user_can_create_pivot_via_gemini_and_track_usage(): void
    {
        $this->fakeGeminiSuccess();
        $user = $this->createUser('1');

        $response = $this->actingAs($user)
            ->withSession([
                GoogleAuthController::SESSION_PENDING_PIVOT => [
                    'category' => 'Relationships',
                    'original_text' => 'I just found out my partner was dishonest.',
                ],
                GoogleAuthController::SESSION_PENDING_AUTO_SUBMIT => true,
            ])
            ->post(route('pivot.store'), [
                'category' => 'Relationships',
                'original_text' => 'I just found out my partner was dishonest.',
            ]);

        $reflection = Reflection::first();
        $this->assertNotNull($reflection);
        $response->assertRedirect(route('pivot.result', $reflection));

        // Ensure surrounding quotes were stripped from action_statement
        $this->assertSame(
            'I have learned from a reliable source that you have been unfaithful, and I need to have a direct conversation with you.',
            $reflection->action_statement
        );
        $this->assertSame('Betrayal and deep hurt', $reflection->feeling);
        $this->assertFalse($reflection->is_completed);
        $this->assertNull(session(GoogleAuthController::SESSION_PENDING_PIVOT));
        $this->assertNull(session(GoogleAuthController::SESSION_PENDING_AUTO_SUBMIT));

        // Verify exact Gemini Interactions API payload & headers
        Http::assertSent(function (HttpClientRequest $request): bool {
            $body = $request->data();

            return $request->url() === 'https://generativelanguage.googleapis.com/v1/interactions'
                && $request->hasHeader('x-goog-api-key', 'test-gemini-key')
                && $body['model'] === 'gemini-4-hydrogen'
                && $body['store'] === false
                && ($body['response_format']['type'] ?? null) === 'text'
                && ($body['response_format']['mime_type'] ?? null) === 'application/json'
                && ! array_key_exists('temperature', $body);
        });

        // Verify usage log recorded tokens & metadata
        $this->assertDatabaseHas('usage_logs', [
            'user_id' => $user->id,
            'reflection_id' => $reflection->id,
            'event_type' => 'pivot_created',
            'category' => 'Relationships',
            'model' => 'gemini-4-hydrogen',
            'prompt_tokens' => 145,
            'output_tokens' => 98,
            'total_tokens' => 243,
            'status' => 'success',
        ]);
    }

    public function test_gemini_failure_logs_error_and_preserves_user_input_without_looping(): void
    {
        config()->set('services.gemini.api_key', 'test-gemini-key');
        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response([
                'error' => ['message' => 'Rate limit exceeded'],
            ], 429),
        ]);

        $user = $this->createUser('2');

        $response = $this->actingAs($user)
            ->withSession([GoogleAuthController::SESSION_PENDING_AUTO_SUBMIT => true])
            ->post(route('pivot.store'), [
                'category' => 'Money',
                'original_text' => 'Unexpected bills are stressing me out.',
            ]);

        $response->assertRedirect(route('pivot.create'));
        $response->assertSessionHas('pivot_error');
        $response->assertSessionHasInput('original_text', 'Unexpected bills are stressing me out.');
        $this->assertNull(session(GoogleAuthController::SESSION_PENDING_AUTO_SUBMIT));
        $this->assertDatabaseCount('reflections', 0);

        $this->assertDatabaseHas('usage_logs', [
            'user_id' => $user->id,
            'event_type' => 'pivot_error',
            'category' => 'Money',
            'status' => 'error',
        ]);
    }

    public function test_user_can_toggle_action_completed_and_back_to_undone(): void
    {
        $user = $this->createUser('3');
        $reflection = Reflection::create([
            'user_id' => $user->id,
            'category' => 'Work',
            'original_text' => 'Scope keeps expanding without timeline adjustments.',
            'feeling' => 'Overwhelmed and unheard',
            'what_matters_beneath' => 'Clarity and sustainable boundaries',
            'action_statement' => 'Let us review priorities before adding new scope to this sprint.',
            'one_next_step' => 'Send a short written trade-off list before standup.',
            'insight' => 'Naming constraints early protects both quality and trust.',
            'is_completed' => false,
        ]);

        // Mark as done
        $this->actingAs($user)
            ->patch(route('reflections.toggle', $reflection))
            ->assertRedirect(route('reflections.show', $reflection));

        $reflection->refresh();
        $this->assertTrue($reflection->is_completed);
        $this->assertNotNull($reflection->completed_at);
        $this->assertDatabaseHas('usage_logs', [
            'user_id' => $user->id,
            'reflection_id' => $reflection->id,
            'event_type' => 'action_completed',
        ]);

        // List view shows "Action completed"
        $this->actingAs($user)
            ->get(route('reflections.index'))
            ->assertSee('Action completed')
            ->assertDontSee('Reflection saved');

        // Toggle back to undone
        $this->actingAs($user)
            ->patch(route('reflections.toggle', $reflection))
            ->assertRedirect(route('reflections.show', $reflection));

        $reflection->refresh();
        $this->assertFalse($reflection->is_completed);
        $this->assertNull($reflection->completed_at);
        $this->assertDatabaseHas('usage_logs', [
            'user_id' => $user->id,
            'reflection_id' => $reflection->id,
            'event_type' => 'action_reopened',
        ]);

        // List view reverts to "Reflection saved"
        $this->actingAs($user)
            ->get(route('reflections.index'))
            ->assertSee('Reflection saved')
            ->assertDontSee('Action completed');
    }

    public function test_user_cannot_access_or_toggle_another_users_reflection(): void
    {
        $owner = $this->createUser('owner');
        $other = $this->createUser('other');

        $reflection = Reflection::create([
            'user_id' => $owner->id,
            'category' => 'Personal',
            'original_text' => 'Private thought.',
            'feeling' => 'Restless',
            'what_matters_beneath' => 'Peace of mind',
            'action_statement' => 'I will pause and protect an hour of quiet tonight.',
            'one_next_step' => 'Block 8 PM on my calendar.',
            'insight' => 'Rest is part of clarity.',
        ]);

        $this->actingAs($other)->get(route('reflections.show', $reflection))->assertForbidden();
        $this->actingAs($other)->get(route('pivot.result', $reflection))->assertForbidden();
        $this->actingAs($other)->patch(route('reflections.toggle', $reflection))->assertForbidden();
    }

    public function test_clear_all_deletes_only_current_users_reflections_and_logs_count(): void
    {
        $userA = $this->createUser('a');
        $userB = $this->createUser('b');

        foreach ([$userA, $userA, $userB] as $owner) {
            Reflection::create([
                'user_id' => $owner->id,
                'category' => 'Health',
                'original_text' => 'Sleeping too late lately.',
                'feeling' => 'Drained',
                'what_matters_beneath' => 'Energy and wellbeing',
                'action_statement' => 'I am shutting screens off at 10:30 PM tonight.',
                'one_next_step' => 'Set a bedtime reminder now.',
                'insight' => 'Small consistency beats big resets.',
            ]);
        }

        $this->actingAs($userA)
            ->delete(route('reflections.clear'))
            ->assertRedirect(route('reflections.index'));

        $this->assertSame(0, $userA->reflections()->count());
        $this->assertSame(1, $userB->reflections()->count());

        $log = UsageLog::where('user_id', $userA->id)
            ->where('event_type', 'reflections_cleared')
            ->first();
        $this->assertNotNull($log);
        $this->assertSame(2, $log->metadata['deleted_count'] ?? null);
    }
}
