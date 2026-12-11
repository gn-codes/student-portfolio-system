<?php

namespace Tests\Feature;

use App\Models\Career;
use App\Models\Category;
use App\Models\User;
use App\Services\CareerMatcher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The Gemini API is always faked here: no test makes a real request. */
class AiCourseTest extends TestCase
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

    private function fake(array $answer): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['steps' => [
            ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($answer)]]],
        ]])]);
    }

    private function ideas(): array
    {
        return ['careers' => [
            ['title' => 'Accounting Associate', 'reason' => '<b>Records</b> transactions.'],
            ['title' => 'Bookkeeper', 'reason' => 'Keeps books for small businesses.'],
            ['title' => 'bookkeeper', 'reason' => 'duplicate'],
            ['title' => 'Staff Nurse', 'reason' => 'Cares for patients.'],
        ]];
    }

    private function draft(): array
    {
        return [
            'description' => 'Records and checks financial transactions.',
            'learning_tips' => 'Practise bookkeeping with sample data.',
            'skills' => [
                ['name' => 'Bookkeeping Basics', 'category' => 'Business', 'level' => 2, 'required' => true],
                ['name' => 'Spreadsheets', 'category' => 'Data', 'level' => 2, 'required' => false],
            ],
        ];
    }

    private function approve(array $extra = []): array
    {
        return array_merge(['title' => 'Accounting Associate', 'description' => 'Records transactions.', 'learning_tips' => 'Practise.',
            'skills' => [['include' => 1, 'name' => 'Bookkeeping Basics', 'category' => 'Business', 'level' => 2, 'required' => 1]]], $extra);
    }

    public function test_only_admin_can_start_from_a_course_and_it_needs_a_key(): void
    {
        $this->post('/admin/careers/course-ideas', ['course_name' => 'BS Accountancy'])->assertRedirect('/login');
        $this->actingAs(User::where('email', 'alex@example.com')->firstOrFail());
        $this->post('/admin/careers/course-ideas', ['course_name' => 'BS Accountancy'])->assertForbidden();
        $this->get('/admin/careers/course-ideas')->assertForbidden();

        config(['services.gemini.key' => '']);
        $this->actingAs($this->admin)->get('/admin/careers/create')->assertOk()->assertDontSee('Start from a course');
        $this->post('/admin/careers/course-ideas', ['course_name' => 'BS Accountancy'])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_career_ideas_for_a_course_are_listed_and_nothing_is_saved(): void
    {
        $this->fake($this->ideas());
        $careers = Career::count();
        $categories = Category::count();

        $this->actingAs($this->admin)->get('/admin/careers/create')->assertOk()->assertSee('Start from a course')->assertSee('BS Nursing');
        $this->post('/admin/careers/course-ideas', ['course_name' => 'BS Accountancy'])->assertRedirect('/admin/careers/course-ideas');
        $this->get('/admin/careers/course-ideas')->assertOk()->assertSee('Careers for BS Accountancy')->assertSee('Accounting Associate')
            ->assertSee('Keeps books for small businesses.')->assertSee('Already in the catalogue')->assertDontSee('<b>Records', false)
            ->assertSee('Draft my own career');

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_contains($r['input'], '"BS Accountancy"') && str_contains($r['input'], 'Staff Nurse')
            && str_contains($r['input'], 'do not assume technology') && ! str_contains($r['input'], '@example.com'));
        $this->assertSame($careers, Career::count());
        $this->assertSame($categories, Category::count(), 'a typed course is not saved at this step');
        $this->assertDatabaseHas('audit_logs', ['action' => 'career.ai_course_ideas']);
    }

    public function test_the_same_idea_is_not_listed_twice_and_existing_ones_are_flagged(): void
    {
        $this->fake($this->ideas());
        $this->actingAs($this->admin)->post('/admin/careers/course-ideas', ['course_name' => 'BS Accountancy']);
        $page = $this->get('/admin/careers/course-ideas');
        $this->assertSame(1, substr_count(strtolower($page->getContent()), '<strong>bookkeeper</strong>'));
        $this->assertSame(1, substr_count($page->getContent(), 'Already in the catalogue'));
    }

    public function test_a_course_is_required_and_bad_answers_show_a_plain_message(): void
    {
        $this->actingAs($this->admin)->post('/admin/careers/course-ideas', [])->assertSessionHasErrors();
        $this->post('/admin/careers/course-ideas', ['course_id' => 99999])->assertSessionHasErrors('course_id');
        $interest = Category::where('type', 'interest')->firstOrFail();
        $this->post('/admin/careers/course-ideas', ['course_id' => $interest->id])->assertSessionHasErrors('course_id');
        Http::assertNothingSent();

        $this->fake(['careers' => []]);
        $this->post('/admin/careers/course-ideas', ['course_name' => 'Not a course'])->assertSessionHasErrors();
        $this->get('/admin/careers/course-ideas')->assertRedirect('/admin/careers');
    }

    public function test_drafting_for_a_course_stays_hidden_and_links_only_ticked_courses(): void
    {
        $accountancy = Category::where('name', 'BS Accountancy')->firstOrFail();
        $nursing = Category::where('name', 'BS Nursing')->firstOrFail();
        $this->fake($this->draft());

        $this->actingAs($this->admin)->post('/admin/careers/suggest', ['ai_title' => 'Accounting Associate', 'course_id' => $accountancy->id])
            ->assertRedirect('/admin/careers/suggestion');
        Http::assertSent(fn ($r) => str_contains($r['input'], '"BS Accountancy"') && str_contains($r['input'], 'every industry'));

        $this->get('/admin/careers/suggestion')->assertOk()->assertSee('Related courses')->assertSee('BS Nursing');
        $this->assertSame(0, Career::where('title', 'Accounting Associate')->count());

        $this->post('/admin/careers/suggestion', $this->approve(['courses' => [$accountancy->id, $nursing->id]]))->assertSessionHasNoErrors();
        $career = Career::where('title', 'Accounting Associate')->firstOrFail();
        $this->assertFalse($career->is_active, 'AI careers are never published automatically');
        $this->assertEqualsCanonicalizing([$accountancy->id, $nursing->id], $career->courses->pluck('id')->all());
    }

    public function test_a_career_can_apply_to_every_course_and_a_typed_course_is_saved_only_when_approved(): void
    {
        $this->fake($this->draft());
        $this->actingAs($this->admin)->post('/admin/careers/suggest', ['ai_title' => 'Accounting Associate', 'course_name' => 'BS Entrepreneurship']);
        $this->get('/admin/careers/suggestion')->assertOk()->assertSee('Also add the new course "BS Entrepreneurship"', false);
        $this->assertDatabaseMissing('categories', ['name' => 'BS Entrepreneurship']);

        // Nothing ticked: the career applies to every course and the typed course is not created.
        $this->post('/admin/careers/suggestion', $this->approve(['new_course' => 'BS Entrepreneurship']))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('categories', ['name' => 'BS Entrepreneurship']);
        $this->assertSame(0, Career::where('title', 'Accounting Associate')->firstOrFail()->courses()->count());

        $this->post('/admin/careers/suggest', ['ai_title' => 'Business Assistant', 'course_name' => 'BS Entrepreneurship']);
        $this->post('/admin/careers/suggestion', $this->approve(['title' => 'Business Assistant', 'add_new_course' => 1, 'new_course' => 'BS Entrepreneurship']))
            ->assertSessionHasNoErrors();
        $course = Category::where(['type' => 'course', 'name' => 'BS Entrepreneurship'])->firstOrFail();
        $this->assertSame([$course->id], Career::where('title', 'Business Assistant')->firstOrFail()->courses->pluck('id')->all());
    }

    public function test_invalid_course_ids_are_rejected_on_approval(): void
    {
        $this->fake($this->draft());
        $interest = Category::where('type', 'interest')->firstOrFail();
        $this->actingAs($this->admin)->post('/admin/careers/suggest', ['ai_title' => 'Accounting Associate']);
        $this->post('/admin/careers/suggestion', $this->approve(['courses' => [$interest->id]]))->assertSessionHasErrors('courses.0');
        $this->assertSame(0, Career::where('title', 'Accounting Associate')->count());
    }

    public function test_courses_do_not_change_career_match_scores(): void
    {
        $alex = User::where('email', 'alex@example.com')->firstOrFail();
        $before = app(CareerMatcher::class)->matches($alex)->map(fn ($m) => [$m['career']->title, $m['score'], $m['band']])->all();

        $nursing = Category::where('name', 'BS Nursing')->firstOrFail();
        Career::all()->each(fn ($c) => $c->courses()->syncWithoutDetaching([$nursing->id]));
        Career::query()->first()->courses()->detach();

        $after = app(CareerMatcher::class)->matches($alex->fresh())->map(fn ($m) => [$m['career']->title, $m['score'], $m['band']])->all();
        $this->assertSame($before, $after);
    }

    public function test_admin_manages_courses_and_links_them_to_careers_by_hand(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/categories', ['type' => 'course', 'name' => 'BS Education'])->assertSessionHasNoErrors();
        $course = Category::where(['type' => 'course', 'name' => 'BS Education'])->firstOrFail();

        $career = Career::where('title', 'Technical Writer')->firstOrFail();
        $this->get("/admin/careers/{$career->id}/edit")->assertOk()->assertSee('Related courses')->assertSee('BS Education');
        $this->put("/admin/careers/{$career->id}", ['title' => $career->title, 'description' => $career->description, 'is_active' => 1,
            'courses' => [$course->id]])->assertSessionHasNoErrors();
        $this->assertSame([$course->id], $career->courses()->pluck('categories.id')->all());

        $this->delete("/admin/categories/{$course->id}")->assertSessionHasErrors();
        $this->assertDatabaseHas('categories', ['id' => $course->id]);

        $this->put("/admin/careers/{$career->id}", ['title' => $career->title, 'description' => $career->description, 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $career->courses()->count());
        $this->get('/admin/careers')->assertOk()->assertSee('Courses');
    }

    public function test_demo_catalogue_has_courses_and_some_careers_apply_to_every_course(): void
    {
        $web = Career::where('title', 'Web Developer')->firstOrFail();
        $this->assertContains('BS Information Technology', $web->courses->pluck('name')->all());
        $this->assertSame(0, Career::where('title', 'Technical Writer')->firstOrFail()->courses()->count());
    }

    public function test_students_see_related_courses_without_any_effect_on_scores(): void
    {
        $alex = User::where('email', 'alex@example.com')->firstOrFail();
        $page = $this->actingAs($alex)->get('/student/careers')->assertOk()->assertSee('Applies to every course');
        $page->assertSee('Courses: BS Computer Science, BS Information Technology');

        $hidden = Career::create(['title' => 'Hidden Draft', 'description' => 'x', 'is_active' => false]);
        $this->get('/student/careers')->assertDontSee($hidden->title);
        $this->get('/student/matches')->assertOk();
    }

    public function test_a_typed_name_of_an_existing_course_uses_that_course(): void
    {
        $this->fake($this->draft());
        $accountancy = Category::where('name', 'BS Accountancy')->firstOrFail();
        $this->actingAs($this->admin)->post('/admin/careers/suggest', ['ai_title' => 'Accounting Associate', 'course_name' => 'bs accountancy']);
        $this->get('/admin/careers/suggestion')->assertOk()->assertDontSee('Also add the new course');

        $this->post('/admin/careers/suggestion', $this->approve(['courses' => [$accountancy->id]]));
        $this->assertSame(1, Category::where('type', 'course')->whereRaw('LOWER(name) = ?', ['bs accountancy'])->count());
    }
}
