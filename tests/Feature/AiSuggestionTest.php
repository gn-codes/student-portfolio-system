<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Career;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The Gemini API is always faked here: no test makes a real request. */
class AiSuggestionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['demo.password' => 'TestOnly-Password1', 'services.gemini.key' => 'fake-test-key']);
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        Http::preventStrayRequests();
    }

    private function fakeAnswer(array $answer): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['steps' => [
            ['type' => 'user_input', 'content' => [['type' => 'text', 'text' => 'ignored']]],
            ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($answer)]]],
        ]])]);
    }

    private function answer(): array
    {
        return [
            'description' => '<b>Records</b> and checks financial transactions.',
            'learning_tips' => 'Practise bookkeeping with sample data.',
            'skills' => [
                ['name' => 'Bookkeeping Basics', 'category' => 'Business', 'level' => 9, 'required' => true],
                ['name' => 'bookkeeping basics', 'category' => 'Business', 'level' => 1, 'required' => false],
                ['name' => 'Spreadsheet Reporting', 'category' => 'Business', 'level' => 2, 'required' => false],
            ],
        ];
    }

    private function row(string $name, bool $include = true): array
    {
        return ['include' => $include ? 1 : 0, 'name' => $name, 'category' => 'Business', 'level' => 2, 'required' => 1];
    }

    public function test_button_is_hidden_and_endpoint_closed_without_a_key(): void
    {
        config(['services.gemini.key' => '']);
        $this->actingAs($this->admin);

        $this->get('/admin/careers/create')->assertOk()->assertDontSee('Suggest with AI');
        $this->post('/admin/careers/suggest', ['ai_title' => 'Accounting Associate'])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_only_admin_can_use_it(): void
    {
        $this->post('/admin/careers/suggest', ['ai_title' => 'X'])->assertRedirect('/login');

        $this->actingAs(User::where('email', 'alex@example.com')->firstOrFail());
        $this->post('/admin/careers/suggest', ['ai_title' => 'X'])->assertForbidden();
        $this->get('/admin/careers/suggestion')->assertForbidden();
        $this->post('/admin/careers/suggestion', [])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_suggestion_is_shown_for_review_and_saves_nothing(): void
    {
        $this->fakeAnswer($this->answer());
        $careers = Career::count();
        $skills = Skill::count();
        $this->actingAs($this->admin);

        $this->get('/admin/careers/create')->assertSee('Suggest with AI');
        $this->post('/admin/careers/suggest', ['ai_title' => 'Accounting Associate'])
            ->assertRedirect('/admin/careers/suggestion');
        $this->get('/admin/careers/suggestion')->assertOk()
            ->assertSee('Records and checks financial transactions.')
            ->assertSee('Bookkeeping Basics')->assertDontSee('<b>Records', false);

        $this->assertSame($careers, Career::count());
        $this->assertSame($skills, Skill::count());
        $this->assertCount(2, session('career_suggestion.skills'), 'duplicates are removed');
        $this->assertSame(4, session('career_suggestion.skills.0.level'), 'levels are clamped');

        Http::assertSent(function ($request) {
            $body = $request->body();

            return $request->hasHeader('x-goog-api-key', 'fake-test-key')
                && ! str_contains($request->url(), 'fake-test-key')
                && $request['store'] === false
                && ! str_contains($body, '@example.com')
                && ! str_contains($body, 'Alex');
        });
    }

    public function test_admin_saves_only_approved_items_as_a_hidden_career(): void
    {
        $this->actingAs($this->admin)->post('/admin/careers/suggestion', [
            'title' => 'Accounting Associate',
            'description' => 'Edited by the Admin.',
            'skills' => [$this->row('Bookkeeping Basics'), $this->row('Not Wanted', false)],
        ])->assertSessionHasNoErrors();

        $career = Career::where('title', 'Accounting Associate')->firstOrFail();
        $this->assertFalse($career->is_active);
        $this->assertSame('Edited by the Admin.', $career->description);
        $this->assertSame(['Bookkeeping Basics'], $career->skills->pluck('name')->all());
        $this->assertNull(Skill::where('name', 'Not Wanted')->first());
        $this->assertTrue(AuditLog::where('action', 'career.ai_applied')->exists());
    }

    public function test_existing_career_text_is_kept_unless_replace_is_ticked_and_skills_are_reused(): void
    {
        $career = Career::with('skills')->firstOrFail();
        $skill = Skill::whereNotIn('id', $career->skills->pluck('id'))->firstOrFail();
        $skills = Skill::count();
        $before = $career->skills->count();
        $payload = ['career_id' => $career->id, 'description' => 'AI text', 'skills' => [$this->row(mb_strtoupper($skill->name))]];

        $this->actingAs($this->admin)->post('/admin/careers/suggestion', $payload)->assertSessionHasNoErrors();
        $this->assertSame($career->description, $career->fresh()->description);
        $this->assertSame($skills, Skill::count());
        $this->assertSame($before + 1, $career->skills()->count());

        $this->post('/admin/careers/suggestion', $payload + ['replace_text' => 1])->assertSessionHasNoErrors();
        $this->assertSame('AI text', $career->fresh()->description);
    }

    public function test_invalid_review_data_is_rejected(): void
    {
        $this->actingAs($this->admin)->post('/admin/careers/suggestion', [
            'title' => Career::firstOrFail()->title,
            'description' => '',
            'skills' => [['include' => 1, 'name' => 'X', 'category' => 'Y', 'level' => 7, 'required' => 1]],
        ])->assertSessionHasErrors(['title', 'description', 'skills.0.level']);

        $this->post('/admin/careers/suggestion', [
            'title' => 'Nothing Ticked', 'description' => 'Text', 'skills' => [$this->row('X', false)],
        ])->assertSessionHasErrors();
        $this->assertNull(Career::where('title', 'Nothing Ticked')->first());
    }

    public function test_api_failures_show_a_safe_message(): void
    {
        $this->actingAs($this->admin);

        foreach ([429 => 'usage limit', 403 => 'GEMINI_API_KEY', 500 => 'unavailable'] as $status => $message) {
            Http::swap(new \Illuminate\Http\Client\Factory);
            Http::fake(['*' => Http::response(['error' => ['message' => 'raw provider detail']], $status)]);

            $this->post('/admin/careers/suggest', ['ai_title' => 'Accounting Associate'])->assertSessionHasErrors();
            $shown = session('errors')->first();
            $this->assertStringContainsString($message, $shown);
            $this->assertStringNotContainsString('raw provider detail', $shown);
        }

        Http::swap(new \Illuminate\Http\Client\Factory);
        $this->fakeAnswer(['description' => 'x', 'learning_tips' => '', 'skills' => []]);
        $this->post('/admin/careers/suggest', ['ai_title' => 'asdfgh'])->assertSessionHasErrors();
        $this->assertNull(session('career_suggestion'));
    }
}
