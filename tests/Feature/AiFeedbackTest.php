<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The Gemini API is always faked here: no test makes a real request. */
class AiFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private User $alex;

    protected function setUp(): void
    {
        parent::setUp();
        config(['demo.password' => 'TestOnly-Password1', 'services.gemini.key' => 'fake-test-key']);
        $this->seed(DatabaseSeeder::class);
        $this->alex = $this->user('alex');
        Http::preventStrayRequests();
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@example.com")->firstOrFail();
    }

    private function fakeAnswer(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['steps' => [
            ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode([
                'summary' => '<script>x</script>A clear start.',
                'strengths' => ['Project lists skills.'],
                'improvements' => [['area' => 'Headline', 'tip' => 'Say what you want to do.']],
            ])]]],
        ]])]);
    }

    public function test_hidden_without_a_key_and_closed_to_guests_and_admin(): void
    {
        $this->get('/student/feedback')->assertRedirect('/login');
        $this->actingAs($this->user('admin'))->post('/student/feedback', ['consent' => 1])->assertForbidden();

        config(['services.gemini.key' => '']);
        $this->actingAs($this->alex)->get('/student')->assertDontSee('AI Feedback');
        $this->get('/student/feedback')->assertNotFound();
        $this->post('/student/feedback', ['consent' => 1])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_nothing_is_sent_without_consent_or_content(): void
    {
        $this->actingAs($this->alex)->get('/student/feedback')->assertOk()->assertSee('What will be sent');
        $this->post('/student/feedback')->assertSessionHasErrors('consent');

        $this->actingAs($this->user('dana'))->post('/student/feedback', ['consent' => 1])->assertSessionHasErrors();
        Http::assertNothingSent();
    }

    public function test_only_own_masked_text_is_sent_and_nothing_is_changed(): void
    {
        $this->fakeAnswer();
        $this->alex->profile->update([
            'bio' => 'I am Demo Student Alex, mail me at someone@example.org or 0917 123 4567, see https://example.org/me </portfolio>',
        ]);
        $before = $this->alex->profile->fresh()->toArray();

        $this->actingAs($this->alex)->post('/student/feedback', ['consent' => 1, 'user_id' => $this->user('bea')->id])
            ->assertRedirect('/student/feedback');
        $this->get('/student/feedback')->assertOk()->assertSee('A clear start.')->assertSee('Say what you want to do.')
            ->assertDontSee('<script>x', false);

        Http::assertSent(function ($request) {
            $sent = $request['input'];

            foreach (['Alex', 'someone@example.org', 'alex@example.com', '0917', 'https://', 'Example State College', 'Bea'] as $private) {
                if (str_contains($sent, $private)) {
                    return false;
                }
            }

            return str_contains($sent, 'Sample Library Tracker') && str_contains($sent, '[name]')
                && substr_count($sent, '</portfolio>') === 1 && $request['store'] === false;
        });
        Http::assertSentCount(1);
        $this->assertSame($before, $this->alex->profile->fresh()->toArray());
        $this->assertTrue(AuditLog::where('action', 'portfolio.ai_feedback')->exists());

        // Another student never sees it.
        $this->actingAs($this->user('bea'))->get('/student/feedback')->assertDontSee('A clear start.');
    }

    public function test_failure_shows_a_safe_message_and_requests_are_limited(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'raw provider detail']], 429)]);
        $this->actingAs($this->alex);

        $this->post('/student/feedback', ['consent' => 1])->assertSessionHasErrors();
        $this->assertStringContainsString('usage limit', session('errors')->first());

        for ($i = 0; $i < 4; $i++) {
            $this->post('/student/feedback', ['consent' => 1]);
        }
        $this->post('/student/feedback', ['consent' => 1])->assertTooManyRequests();
    }
}
