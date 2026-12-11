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
class AiWorkAreaTest extends TestCase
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

    private function draft(array $extra = []): array
    {
        return array_merge([
            'description' => 'Teaches and guides students.',
            'learning_tips' => 'Observe classes.',
            'work_area' => 'education',
            'interests' => ['Teaching and mentoring', 'Helping people', 'Classroom Games', 'Storytelling Arts', 'Origami', 'teaching and mentoring'],
            'skills' => [['name' => 'Communication', 'category' => 'Professional', 'level' => 3, 'required' => true]],
        ], $extra);
    }

    private function fake(array $answer): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['steps' => [
            ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($answer)]]],
        ]])]);
    }

    private function approve(array $extra = []): array
    {
        return array_merge(['title' => 'Classroom Teacher', 'description' => 'Teaches.', 'learning_tips' => 'Observe.',
            'skills' => [['include' => 1, 'name' => 'Communication', 'category' => 'Professional', 'level' => 3, 'required' => 1]]], $extra);
    }

    public function test_the_prompt_lists_existing_work_areas_and_interests(): void
    {
        $this->fake($this->draft());
        $this->actingAs($this->admin)->post('/admin/careers/suggest', ['ai_title' => 'Classroom Teacher']);

        Http::assertSent(fn ($r) => str_contains($r['input'], 'Existing work areas:') && str_contains($r['input'], 'Business and Finance')
            && str_contains($r['input'], 'Existing interests:') && str_contains($r['input'], 'Teaching and mentoring')
            && str_contains($r['input'], 'at most 2 new ones'));
    }

    public function test_review_shows_suggested_work_area_and_interests_and_nothing_is_saved_yet(): void
    {
        $this->fake($this->draft());
        $categories = Category::count();
        $education = Category::where(['type' => 'work_area', 'name' => 'Education'])->firstOrFail();

        $this->actingAs($this->admin)->post('/admin/careers/suggest', ['ai_title' => 'Classroom Teacher']);
        $page = $this->get('/admin/careers/suggestion')->assertOk()->assertSee('Career field and interests')
            ->assertSee('Create "Classroom Games" and use it', false)
            ->assertDontSee('Storytelling Arts')->assertDontSee('Origami'); // at most 3 interests are taken from the answer

        $this->assertMatchesRegularExpression('/<option value="'.$education->id.'"\s+selected>/', $page->getContent());
        $this->assertSame($categories, Category::count());
        $this->assertSame(0, Career::where('title', 'Classroom Teacher')->count());
    }

    public function test_only_approved_work_area_and_interests_are_saved_and_the_career_stays_hidden(): void
    {
        $this->fake($this->draft());
        $education = Category::where(['type' => 'work_area', 'name' => 'Education'])->firstOrFail();
        $teaching = Category::where(['type' => 'interest', 'name' => 'Teaching and mentoring'])->firstOrFail();
        $this->actingAs($this->admin)->post('/admin/careers/suggest', ['ai_title' => 'Classroom Teacher']);

        $this->post('/admin/careers/suggestion', $this->approve([
            'work_area_id' => $education->id, 'interests' => [$teaching->id],
            'new_interests' => [['name' => 'Classroom Games'], ['name' => 'Storytelling Arts', 'include' => 1]],
        ]))->assertSessionHasNoErrors();

        $career = Career::where('title', 'Classroom Teacher')->firstOrFail();
        $this->assertFalse($career->is_active);
        $this->assertSame($education->id, $career->work_area_id);
        $this->assertEqualsCanonicalizing(['Teaching and mentoring', 'Storytelling Arts'], $career->interests->pluck('name')->all());
        $this->assertDatabaseMissing('categories', ['name' => 'Classroom Games']);
    }

    public function test_a_new_work_area_is_created_only_when_ticked(): void
    {
        $this->fake($this->draft(['work_area' => 'Agriculture']));
        $this->actingAs($this->admin)->post('/admin/careers/suggest', ['ai_title' => 'Farm Technician']);
        $this->get('/admin/careers/suggestion')->assertSee('Create "Agriculture" and use it', false);

        $this->post('/admin/careers/suggestion', $this->approve(['title' => 'Farm Technician', 'new_work_area' => 'Agriculture']))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('categories', ['name' => 'Agriculture']);
        $this->assertNull(Career::where('title', 'Farm Technician')->firstOrFail()->work_area_id);

        $this->post('/admin/careers/suggest', ['ai_title' => 'Crop Technician']);
        $this->post('/admin/careers/suggestion', $this->approve(['title' => 'Crop Technician', 'new_work_area' => 'Agriculture', 'add_new_work_area' => 1]));
        $area = Category::where(['type' => 'work_area', 'name' => 'Agriculture'])->firstOrFail();
        $this->assertSame($area->id, Career::where('title', 'Crop Technician')->firstOrFail()->work_area_id);
    }

    public function test_wrong_kinds_of_ids_are_rejected(): void
    {
        $this->fake($this->draft());
        $interest = Category::where('type', 'interest')->firstOrFail();
        $area = Category::where('type', 'work_area')->firstOrFail();
        $this->actingAs($this->admin)->post('/admin/careers/suggest', ['ai_title' => 'Classroom Teacher']);

        $this->post('/admin/careers/suggestion', $this->approve(['work_area_id' => $interest->id]))->assertSessionHasErrors('work_area_id');
        $this->post('/admin/careers/suggestion', $this->approve(['interests' => [$area->id]]))->assertSessionHasErrors('interests.0');
        $this->post('/admin/careers/suggestion', $this->approve(['new_interests' => [['name' => 'a'], ['name' => 'b'], ['name' => 'c']]]))->assertSessionHasErrors('new_interests');
        $this->assertSame(0, Career::where('title', 'Classroom Teacher')->count());
    }

    public function test_an_existing_career_keeps_its_work_area(): void
    {
        $this->fake($this->draft());
        $career = Career::where('title', 'Technical Writer')->firstOrFail();
        $before = $career->work_area_id;
        $education = Category::where(['type' => 'work_area', 'name' => 'Education'])->firstOrFail();

        $this->actingAs($this->admin)->post('/admin/careers/suggest', ['career_id' => $career->id]);
        $this->get('/admin/careers/suggestion')->assertOk()->assertSee('already has the career field');
        $this->post('/admin/careers/suggestion', $this->approve(['career_id' => $career->id, 'work_area_id' => $education->id]))->assertSessionHasNoErrors();

        $this->assertSame($before, $career->fresh()->work_area_id);
    }

    public function test_other_careers_scores_are_unchanged_and_a_blank_ai_answer_still_works(): void
    {
        $alex = User::where('email', 'alex@example.com')->firstOrFail();
        $before = app(CareerMatcher::class)->matches($alex)->map(fn ($m) => [$m['career']->title, $m['score']])->all();

        $this->fake(['description' => 'Teaches.', 'learning_tips' => '', 'skills' => [['name' => 'Communication', 'category' => 'Professional', 'level' => 3, 'required' => true]]]);
        $this->actingAs($this->admin)->post('/admin/careers/suggest', ['ai_title' => 'Classroom Teacher']);
        $this->get('/admin/careers/suggestion')->assertOk();
        $this->post('/admin/careers/suggestion', $this->approve())->assertSessionHasNoErrors();

        $after = app(CareerMatcher::class)->matches($alex->fresh())->map(fn ($m) => [$m['career']->title, $m['score']])->all();
        $this->assertSame($before, $after, 'the new career is hidden and no other score moves');
    }

    public function test_demo_catalogue_has_work_areas_and_interests_beyond_technology(): void
    {
        foreach (['Education', 'Business and Finance', 'Public Service', 'Creative and Media'] as $name) {
            $this->assertDatabaseHas('categories', ['type' => 'work_area', 'name' => $name]);
        }
        $this->assertDatabaseHas('categories', ['type' => 'interest', 'name' => 'Numbers and money']);
    }
}
