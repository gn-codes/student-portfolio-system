<?php

namespace Tests\Feature;

use App\Models\Career;
use App\Models\User;
use App\Services\CareerMatcher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The Gemini API is always faked here: no test makes a real request. */
class AiJobsLearningTest extends TestCase
{
    use RefreshDatabase;

    private User $alex;

    private Career $career;

    protected function setUp(): void
    {
        parent::setUp();
        config(['demo.password' => 'TestOnly-Password1', 'services.gemini.key' => 'fake-test-key']);
        $this->seed(DatabaseSeeder::class);
        $this->alex = User::where('email', 'alex@example.com')->firstOrFail();
        $this->career = Career::where('is_active', true)->orderBy('title')->firstOrFail();
        Http::preventStrayRequests();
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@example.com")->firstOrFail();
    }

    private function fake(array $answer): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['steps' => [
            ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($answer)]]],
        ]])]);
    }

    private function jobAnswer(): array
    {
        return [
            'titles' => ['Junior Web Developer', '<b>Entry-Level PHP Developer</b>', 'junior web developer', 'Visit https://example.org now'],
            'related' => ['Web Development Trainee'],
            'keywords' => ['laravel', 'php junior'],
            'levels' => ['Entry level', 'Fresh graduate'],
            'setups' => ['Hybrid', 'Remote'],
        ];
    }

    private function learningAnswer(): array
    {
        return [
            'tools' => [
                ['name' => 'Laravel', 'kind' => 'Framework', 'topics' => ['Routing', 'Eloquent'], 'priority' => 'high', 'why' => 'Needed for this career.'],
                ['name' => '<script>x</script>Docker', 'kind' => 'Tool', 'topics' => [], 'priority' => 'weird', 'why' => 'Helps deployment.'],
            ],
            'skills' => [['name' => 'Git', 'priority' => 'recommended', 'why' => 'Teams use it.']],
            'projects' => [['title' => 'Task tracker', 'description' => 'A small CRUD app.', 'level' => 'Beginner', 'priority' => 'optional', 'why' => 'Practise the basics.']],
        ];
    }

    public function test_hidden_without_a_key_and_closed_to_guests_and_admin(): void
    {
        $this->get("/student/jobs/{$this->career->id}")->assertRedirect('/login');
        $this->get('/student/learning')->assertRedirect('/login');
        $this->actingAs($this->user('admin'))->get('/student/learning')->assertForbidden();
        $this->post("/student/jobs/{$this->career->id}", ['consent' => 1])->assertForbidden();

        config(['services.gemini.key' => '']);
        $this->actingAs($this->alex)->get('/student/matches')->assertDontSee('Find Job Opportunities');
        $this->get('/student')->assertDontSee('Learning Advisor');
        $this->get("/student/jobs/{$this->career->id}")->assertNotFound();
        $this->get('/student/learning')->assertNotFound();
        $this->post('/student/learning', ['career_id' => $this->career->id, 'consent' => 1])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_matches_page_offers_both_actions_when_ai_is_set_up(): void
    {
        $this->actingAs($this->alex)->get('/student/matches')->assertOk()
            ->assertSee('Find Job Opportunities')->assertSee('What to learn');
        $this->get('/student')->assertSee('Learning Advisor');
    }

    public function test_job_ideas_need_consent_enough_data_and_an_active_career(): void
    {
        $this->actingAs($this->alex)->get("/student/jobs/{$this->career->id}")->assertOk()->assertSee('What will be sent')
            ->assertSee('search ideas, not actual vacancies', false);
        $this->post("/student/jobs/{$this->career->id}")->assertSessionHasErrors('consent');

        // A student with no profile data gets sent back to Matches; nothing is sent.
        $this->actingAs($this->user('dana'))->post("/student/jobs/{$this->career->id}", ['consent' => 1])->assertRedirect('/student/matches');

        $inactive = Career::create(['title' => 'Hidden Role', 'description' => 'x', 'is_active' => false]);
        $this->actingAs($this->alex)->get("/student/jobs/{$inactive->id}")->assertNotFound();
        $this->get('/student/jobs/99999')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_job_ideas_send_only_masked_text_and_change_nothing(): void
    {
        $this->fake($this->jobAnswer());
        $this->alex->profile->update(['bio' => 'Contact someone@example.org']);
        $scores = app(CareerMatcher::class)->matches($this->alex)->pluck('score', 'career.id');
        $skillCount = $this->alex->studentSkills()->count();

        $this->actingAs($this->alex)->post("/student/jobs/{$this->career->id}", ['consent' => 1, 'user_id' => 999])
            ->assertRedirect("/student/jobs/{$this->career->id}");
        $page = $this->get("/student/jobs/{$this->career->id}")->assertOk();
        $page->assertSee('Junior Web Developer')->assertSee('Entry-Level PHP Developer')->assertSee('Web Development Trainee')
            ->assertSee('Fresh graduate')->assertSee('Remote')->assertSee('data-copy="laravel"', false)
            ->assertDontSee('<b>Entry', false)->assertDontSee('Visit https');
        $this->assertSame(1, substr_count($page->getContent(), '<span>Junior Web Developer</span>'), 'duplicates are removed');

        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            $sent = $request['input'];

            return str_contains($sent, $this->career->title)
                && str_contains($sent, 'BS Information Technology')
                && str_contains($sent, 'Skills missing:')
                && str_contains($sent, 'Do not name companies')
                && ! str_contains($sent, 'Demo Student Alex') && ! str_contains($sent, 'alex@example.com')
                && ! str_contains($sent, 'someone@example.org')
                && ! str_contains($sent, 'Example State College')
                && ! str_contains($sent, 'Sample Computer Laboratory')
                && str_contains($sent, 'Student Assistant')
                && $request->hasHeader('x-goog-api-key', 'fake-test-key')
                && $request['store'] === false;
        });

        $this->assertEquals($scores, app(CareerMatcher::class)->matches($this->alex->fresh())->pluck('score', 'career.id'));
        $this->assertSame($skillCount, $this->alex->studentSkills()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'jobs.ai_ideas']);
        $this->assertDatabaseMissing('audit_logs', ['description' => 'Junior Web Developer']);
    }

    public function test_different_careers_send_different_context(): void
    {
        $this->fake($this->jobAnswer());
        $others = Career::where('is_active', true)->orderBy('title')->take(2)->get();
        $this->actingAs($this->alex);
        foreach ($others as $career) {
            $this->post("/student/jobs/{$career->id}", ['consent' => 1])->assertRedirect();
        }
        $sent = Http::recorded()->map(fn ($pair) => $pair[0]['input'])->values();
        $this->assertCount(2, $sent);
        $this->assertStringContainsString("Selected career: {$others[0]->title}", $sent[0]);
        $this->assertStringContainsString("Selected career: {$others[1]->title}", $sent[1]);
        $this->assertStringNotContainsString("Selected career: {$others[1]->title}", $sent[0]);
    }

    public function test_search_links_only_go_to_fixed_job_sites_with_suggested_text(): void
    {
        $this->fake($this->jobAnswer());
        $this->actingAs($this->alex)->post("/student/jobs/{$this->career->id}", ['consent' => 1]);
        $open = fn (array $q) => $this->get("/student/jobs/{$this->career->id}/open?".http_build_query($q));

        $open(['title' => 'Junior Web Developer', 'platform' => 'indeed', 'location' => 'Cavite'])
            ->assertRedirect('https://ph.indeed.com/jobs?q=Junior%20Web%20Developer&l=Cavite');
        $open(['title' => 'laravel', 'platform' => 'linkedin', 'location' => ''])
            ->assertRedirect('https://www.linkedin.com/jobs/search/?keywords=laravel&location=Philippines');
        $open(['title' => 'laravel', 'platform' => 'jobstreet', 'location' => '<i>Metro Manila</i>'])
            ->assertRedirect('https://ph.jobstreet.com/jobs?keywords=laravel&where=Metro%20Manila');
        $open(['title' => 'php junior', 'platform' => 'jooble', 'location' => 'a&b=c'])
            ->assertRedirect('https://ph.jooble.org/SearchResult?ukw=php%20junior&rgns=a%26b%3Dc');

        // Not one of the suggestions, or not a known site: no redirect to anywhere else.
        $open(['title' => 'Something else', 'platform' => 'indeed'])->assertRedirect("/student/jobs/{$this->career->id}");
        $open(['title' => 'laravel', 'platform' => 'evil.example'])->assertSessionHasErrors('platform');

        // Another student has no suggestions for this career.
        $this->actingAs($this->user('bea'));
        $open(['title' => 'laravel', 'platform' => 'indeed'])->assertRedirect("/student/jobs/{$this->career->id}");
    }

    public function test_unusable_job_answer_shows_a_plain_message(): void
    {
        $this->fake(['titles' => ['<p></p>'], 'related' => [], 'keywords' => [], 'levels' => [], 'setups' => []]);
        $this->actingAs($this->alex)->post("/student/jobs/{$this->career->id}", ['consent' => 1])->assertSessionHasErrors();
        $this->get("/student/jobs/{$this->career->id}")->assertDontSee('Recommended job titles');
    }

    public function test_job_requests_are_rate_limited(): void
    {
        $this->fake($this->jobAnswer());
        $this->actingAs($this->alex);
        foreach (range(1, 5) as $ignored) {
            $this->post("/student/jobs/{$this->career->id}", ['consent' => 1])->assertRedirect();
        }
        $this->post("/student/jobs/{$this->career->id}", ['consent' => 1])->assertStatus(429);
    }

    public function test_learning_advisor_works_for_any_career_and_changes_nothing(): void
    {
        $this->fake($this->learningAnswer());
        $low = app(CareerMatcher::class)->matches($this->alex)->sortBy('score')->first();
        $career = $low['career'];
        $skillCount = $this->alex->studentSkills()->count();
        $activities = $this->alex->activities()->count();

        $this->actingAs($this->alex)->get('/student/learning')->assertOk()->assertSee('Career I want to pursue');
        $this->get("/student/learning?career={$career->id}")->assertOk()->assertSee('What will be sent');
        $this->post('/student/learning', ['career_id' => $career->id])->assertSessionHasErrors('consent');
        $this->post('/student/learning', ['career_id' => 99999, 'consent' => 1])->assertSessionHasErrors('career_id');

        $this->post('/student/learning', ['career_id' => $career->id, 'consent' => 1])->assertRedirect("/student/learning?career={$career->id}");
        $page = $this->get("/student/learning?career={$career->id}")->assertOk();
        $page->assertSee('High priority')->assertSee('Recommended')->assertSee('Optional')->assertSee('Laravel')->assertSee('Routing, Eloquent')
            ->assertSee('Needed for this career.')->assertSee('Task tracker')->assertDontSee('<script>x', false)->assertSee('Docker');

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_contains($r['input'], "Selected career: {$career->title}")
            && str_contains($r['input'], 'Do not recommend specific courses')
            && ! str_contains($r['input'], 'alex@example.com') && ! str_contains($r['input'], 'Example State College'));

        $this->assertSame($skillCount, $this->alex->studentSkills()->count());
        $this->assertSame($activities, $this->alex->activities()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'learning.ai_advice']);
    }

    public function test_student_can_add_a_suggestion_to_own_activities_once(): void
    {
        $this->fake($this->learningAnswer());
        $this->actingAs($this->alex)->post('/student/learning', ['career_id' => $this->career->id, 'consent' => 1]);

        $add = fn (string $group, int $index) => $this->post('/student/learning/activity', ['career_id' => $this->career->id, 'group' => $group, 'index' => $index]);
        $add('tools', 0)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('development_activities', ['user_id' => $this->alex->id, 'title' => 'Learn: Laravel', 'status' => 'planned']);
        $this->assertStringContainsString('Routing; Eloquent', $this->alex->activities()->where('title', 'Learn: Laravel')->value('notes'));

        $add('tools', 0);
        $this->assertSame(1, $this->alex->activities()->where('title', 'Learn: Laravel')->count());

        $add('projects', 0);
        $this->assertDatabaseHas('development_activities', ['user_id' => $this->alex->id, 'title' => 'Build: Task tracker']);

        // Only items that were really suggested can be added, and only for oneself.
        $add('tools', 7)->assertSessionHasErrors();
        $add('nope', 0)->assertSessionHasErrors('group');
        $this->actingAs($this->user('bea'));
        $add('tools', 0)->assertSessionHasErrors();
        $this->assertSame(0, $this->user('bea')->activities()->where('title', 'Learn: Laravel')->count());
    }

    public function test_learning_requests_need_data_and_are_rate_limited(): void
    {
        $this->actingAs($this->user('dana'))->post('/student/learning', ['career_id' => $this->career->id, 'consent' => 1])->assertSessionHasErrors();
        Http::assertNothingSent();

        $this->fake($this->learningAnswer());
        $this->actingAs($this->alex);
        foreach (range(1, 5) as $ignored) {
            $this->post('/student/learning', ['career_id' => $this->career->id, 'consent' => 1])->assertRedirect();
        }
        $this->post('/student/learning', ['career_id' => $this->career->id, 'consent' => 1])->assertStatus(429);
    }

    public function test_learning_search_links_use_only_fixed_sites_and_suggested_names(): void
    {
        $this->fake($this->learningAnswer());
        $this->actingAs($this->alex)->post('/student/learning', ['career_id' => $this->career->id, 'consent' => 1]);
        $open = fn (array $q) => $this->get('/student/learning/open?'.http_build_query(array_merge(['career_id' => $this->career->id, 'group' => 'tools', 'index' => 0], $q)));

        $open(['platform' => 'youtube'])->assertRedirect('https://www.youtube.com/results?search_query=Laravel%20tutorial%20for%20beginners');
        $open(['platform' => 'google'])->assertRedirect('https://www.google.com/search?q=Laravel%20tutorial%20for%20beginners');
        $open(['platform' => 'coursera'])->assertRedirect('https://www.coursera.org/search?query=Laravel%20tutorial%20for%20beginners');
        $open(['platform' => 'udemy'])->assertRedirect('https://www.udemy.com/courses/search/?q=Laravel%20tutorial%20for%20beginners');
        $open(['platform' => 'youtube', 'group' => 'projects'])
            ->assertRedirect('https://www.youtube.com/results?search_query=Task%20tracker%20tutorial');

        $open(['platform' => 'evil.example'])->assertSessionHasErrors('platform');
        $open(['platform' => 'youtube', 'index' => 9])->assertSessionHasErrors();
        $this->get('/student/learning?career='.$this->career->id)->assertSee('Search to learn')->assertSee('not an endorsement', false);

        // Another student has no suggestions, so nothing opens for them.
        $this->actingAs($this->user('bea'));
        $open(['platform' => 'youtube'])->assertSessionHasErrors();
    }

    public function test_timeout_setting_has_a_safe_default(): void
    {
        $this->assertGreaterThanOrEqual(10, config('services.gemini.timeout'));
        $this->assertLessThanOrEqual(180, config('services.gemini.timeout'));
    }

    public function test_brief_google_overload_is_retried(): void
    {
        $ok = ['steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($this->jobAnswer())]]]]];
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()->push([], 503)->push($ok)]);

        $this->actingAs($this->alex)->post("/student/jobs/{$this->career->id}", ['consent' => 1])->assertSessionHasNoErrors();
        Http::assertSentCount(2);
    }

    public function test_lasting_google_overload_is_reported_after_two_retries(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([], 503)]);

        $this->actingAs($this->alex)->post("/student/jobs/{$this->career->id}", ['consent' => 1])->assertSessionHasErrors();
        Http::assertSentCount(3);
    }

    public function test_a_rejected_request_is_not_retried(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([], 403)]);

        $this->actingAs($this->alex)->post("/student/jobs/{$this->career->id}", ['consent' => 1])->assertSessionHasErrors();
        Http::assertSentCount(1);
    }
}
