<?php

namespace Tests\Feature;

use App\Models\Career;
use App\Models\Category;
use App\Models\Skill;
use App\Models\User;
use App\Services\CareerMatcher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['demo.password' => 'TestOnly-Password1']);
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@example.com")->firstOrFail();
    }

    public function test_every_student_page_renders_for_complete_and_empty_profiles(): void
    {
        foreach (['alex', 'dana'] as $name) {
            $this->actingAs($this->user($name));
            foreach (['/student', '/student/profile', '/student/calibrate', '/student/matches', '/student/careers', '/student/preview', '/student/resume', '/student/experience', '/student/experience/create', '/account',
                '/student/academics', '/student/skills', '/student/projects', '/student/achievements', '/student/goals', '/student/activities',
                '/student/academics/create', '/student/skills/create', '/student/projects/create', '/student/achievements/create', '/student/goals/create', '/student/activities/create'] as $url) {
                $this->get($url)->assertOk();
            }
        }

        $alex = $this->user('alex');
        $this->actingAs($alex);
        foreach (['academics' => $alex->academicRecords(), 'skills' => $alex->studentSkills(), 'projects' => $alex->projects(),
            'achievements' => $alex->achievements(), 'goals' => $alex->careerGoals(), 'activities' => $alex->activities()] as $path => $relation) {
            $this->get("/student/{$path}/".$relation->value('id').'/edit')->assertOk();
        }
    }

    public function test_portfolio_records_can_be_created_updated_and_deleted(): void
    {
        $dana = $this->user('dana');
        $this->actingAs($dana);
        $skill = Skill::first()->id;
        $career = Career::first()->id;
        $cases = [
            'academics' => [['school' => 'Example School', 'program' => 'BSIT', 'start_year' => 2024], ['school' => 'Changed School'], 'academicRecords'],
            'skills' => [['skill_id' => $skill, 'proficiency' => 2], ['proficiency' => 4], 'studentSkills'],
            'projects' => [['title' => 'P', 'description' => 'D'], ['title' => 'P2'], 'projects'],
            'achievements' => [['type' => 'award', 'title' => 'A'], ['title' => 'A2'], 'achievements'],
            'goals' => [['career_id' => $career, 'status' => 'exploring'], ['status' => 'achieved'], 'careerGoals'],
            'activities' => [['title' => 'T', 'status' => 'planned'], ['status' => 'completed'], 'activities'],
        ];

        foreach ($cases as $path => [$data, $change, $relation]) {
            $this->post("/student/{$path}", $data + ['user_id' => $this->user('alex')->id])->assertSessionHasNoErrors();
            $record = $dana->{$relation}()->sole();
            $this->put("/student/{$path}/{$record->id}", array_merge($data, $change))->assertSessionHasNoErrors();
            foreach ($change as $field => $value) {
                $this->assertEquals($value, $record->fresh()->{$field}, "{$path}.{$field}");
            }
            $this->delete("/student/{$path}/{$record->id}")->assertSessionHasNoErrors();
            $this->assertSame(0, $dana->{$relation}()->count(), $path);
        }
    }

    public function test_students_cannot_reach_each_others_records(): void
    {
        $alex = $this->user('alex');
        $project = $alex->projects()->first();
        $project->update(['file_path' => 'uploads/x.pdf', 'file_name' => 'x.pdf']);
        Storage::disk('local')->put('uploads/x.pdf', 'private');

        $this->actingAs($this->user('bea'));
        foreach (['academics' => $alex->academicRecords(), 'skills' => $alex->studentSkills(), 'projects' => $alex->projects(),
            'achievements' => $alex->achievements(), 'goals' => $alex->careerGoals(), 'activities' => $alex->activities()] as $path => $relation) {
            $id = $relation->value('id');
            $this->get("/student/{$path}/{$id}/edit")->assertNotFound();
            $this->put("/student/{$path}/{$id}", [])->assertNotFound();
            $this->delete("/student/{$path}/{$id}")->assertNotFound();
        }
        $this->get("/student/files/projects/{$project->id}")->assertNotFound();
        $this->post('/student/projects', ['title' => 'T', 'description' => 'D', 'skills' => [$alex->studentSkills()->value('id')]])
            ->assertSessionHasErrors('skills.0');

        $this->actingAs($alex)->get("/student/files/projects/{$project->id}")->assertOk()->assertDownload('x.pdf');
    }

    public function test_admin_cannot_open_student_private_pages_or_reports(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get('/student')->assertForbidden();
        $this->get('/student/reports/portfolio')->assertForbidden();
    }

    public function test_input_validation_and_safe_uploads(): void
    {
        $this->actingAs($this->user('alex'));
        $this->post('/student/skills', ['skill_id' => Skill::where('name', 'PHP')->value('id'), 'proficiency' => 9])
            ->assertSessionHasErrors(['skill_id', 'proficiency']);
        $this->post('/student/projects', ['title' => '', 'description' => '', 'link' => 'javascript:alert(1)', 'start_date' => '2026-05-01', 'end_date' => '2026-01-01'])
            ->assertSessionHasErrors(['title', 'description', 'link', 'end_date']);
        $this->post('/student/projects', ['title' => 'T', 'description' => 'D', 'attachment' => UploadedFile::fake()->create('shell.php', 1, 'application/x-php')])
            ->assertSessionHasErrors('attachment');
        $this->post('/student/achievements', ['type' => 'certificate', 'title' => 'T', 'attachment' => UploadedFile::fake()->create('big.pdf', 3000, 'application/pdf')])
            ->assertSessionHasErrors('attachment');

        $this->post('/student/achievements', ['type' => 'certificate', 'title' => 'Uploaded', 'attachment' => UploadedFile::fake()->create('cert.pdf', 20, 'application/pdf')])
            ->assertSessionHasNoErrors();
        $record = $this->user('alex')->achievements()->where('title', 'Uploaded')->sole();
        Storage::disk('local')->assertExists($record->file_path);
        $this->delete("/student/achievements/{$record->id}");
        Storage::disk('local')->assertMissing($record->file_path);
    }

    public function test_matching_formula_and_skill_gap(): void
    {
        $matcher = new CareerMatcher;
        $alex = $this->user('alex')->load('studentSkills', 'preference');
        $result = $matcher->evaluate($alex, Career::with('skills', 'interests')->where('title', 'Web Developer')->first());

        // Skills: HTML 2 + JS 2 + PHP 2 + SQL 2 (all met) + Git 1 x 1/2 = 8.5 of 9.
        $this->assertSame(94, $result['skill_score']);
        // (3 x 8.5/9 + 2 x 1 + 1 x 1) / 6
        $this->assertSame(97, $result['score']);
        $this->assertSame('Strong', $result['band']);
        $this->assertSame(['Git'], array_column($result['partial'], 'name'));
        $this->assertSame([], $result['missing']);
        $this->assertSame('Web Developer', $matcher->matches($this->user('alex'))->first()['career']->title);
        $this->assertSame('UI/UX Designer', $matcher->matches($this->user('bea'))->first()['career']->title);
        $this->assertSame('Data Analyst', $matcher->matches($this->user('carlo'))->first()['career']->title);
    }

    public function test_non_it_student_gets_health_career_matches(): void
    {
        $matches = (new CareerMatcher)->matches($this->user('mika'));

        $this->assertSame('Staff Nurse', $matches->first()['career']->title);
        $this->assertSame('Strong', $matches->first()['band']);
        $this->assertSame('BS Nursing', $this->user('mika')->profile->program);
        $this->actingAs($this->user('mika'))->get('/student')->assertOk()->assertSee('Staff Nurse');
    }

    public function test_engineering_and_hospitality_students_get_matches_in_their_field(): void
    {
        foreach (['nico' => 'Junior Civil Engineer', 'pia' => 'Front Office Associate'] as $name => $career) {
            $top = (new CareerMatcher)->matches($this->user($name))->first();
            $this->assertSame([$career, 'Strong'], [$top['career']->title, $top['band']], $name);
        }
    }

    public function test_calibration_changes_scores(): void
    {
        $alex = $this->user('alex');
        $this->actingAs($alex);
        $design = Category::where('name', 'Design')->value('id');
        $score = fn () => (new CareerMatcher)->matches($alex->fresh())->firstWhere(fn ($m) => $m['career']->title === 'UI/UX Designer')['score'];
        $before = $score();

        $this->put('/student/calibrate', ['work_areas' => [$design], 'weight_skills' => 0, 'weight_interests' => 0, 'weight_work_area' => 5])->assertRedirect('/student/matches');
        $this->assertGreaterThan($before, $score());
        $this->assertSame(100, $score());

        $this->put('/student/calibrate', ['weight_skills' => 0, 'weight_interests' => 0, 'weight_work_area' => 0])->assertSessionHasErrors();
        $this->put('/student/calibrate', ['interests' => [$design], 'weight_skills' => 9, 'weight_interests' => 1, 'weight_work_area' => 1])
            ->assertSessionHasErrors(['interests.0', 'weight_skills']);
    }

    public function test_incomplete_profile_gets_guidance_instead_of_scores(): void
    {
        $this->actingAs($this->user('dana'))->get('/student/matches')
            ->assertSee('To improve your recommendations')->assertDontSee('Suggested actions');
        $this->assertFalse((new CareerMatcher)->hasEnoughData($this->user('dana')));
    }

    public function test_public_portfolio_respects_visibility(): void
    {
        $alex = $this->user('alex');
        $this->actingAs($alex)->put('/student/profile', ['headline' => 'Hello', 'visibility' => 'public']);
        $token = $alex->profile()->first()->public_token;
        $this->post('/logout');

        $this->get("/p/{$token}")->assertOk()->assertSee('Sample Library Tracker')->assertDontSee('alex@example.com')->assertDontSee('Career');
        $alex->forceFill(['is_active' => false])->save();
        $this->get("/p/{$token}")->assertNotFound();
        $alex->forceFill(['is_active' => true])->save();

        $this->actingAs($alex)->put('/student/profile', ['visibility' => 'private']);
        $this->get("/p/{$token}")->assertNotFound();
    }

    public function test_pdf_reports_download_only_when_logged_in(): void
    {
        $this->get('/student/reports/portfolio')->assertRedirect('/login');

        foreach (['alex', 'dana'] as $name) {
            $this->actingAs($this->user($name));
            foreach (['portfolio', 'career'] as $report) {
                $response = $this->get("/student/reports/{$report}")->assertOk();
                $this->assertSame('application/pdf', $response->headers->get('content-type'));
                $this->assertStringStartsWith('%PDF', $response->getContent());
            }
        }
    }

    public function test_deactivated_student_is_logged_out_and_password_change_works(): void
    {
        $alex = $this->user('alex');
        $this->actingAs($alex)->put('/password', ['current_password' => 'wrong', 'password' => 'Another-Pass1', 'password_confirmation' => 'Another-Pass1'])
            ->assertSessionHasErrors('current_password');
        $this->put('/password', ['current_password' => 'TestOnly-Password1', 'password' => 'Another-Pass1', 'password_confirmation' => 'Another-Pass1'])
            ->assertSessionHasNoErrors();
        $this->get('/student')->assertOk();

        $alex->forceFill(['is_active' => false])->save();
        $this->get('/student')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_career_catalogue_is_open_to_incomplete_profiles_and_hides_inactive_careers(): void
    {
        Career::where('title', 'Technical Writer')->update(['is_active' => false]);

        $this->actingAs($this->user('dana'))->get('/student/careers')->assertOk()
            ->assertSee('Web Developer')->assertSee('Required')->assertSee('Preferred')->assertDontSee('Technical Writer');
    }

    public function test_dashboard_shows_goal_and_activity_progress(): void
    {
        $this->actingAs($this->user('alex'))->get('/student')
            ->assertSee('Career goal progress')->assertSee('Working towards it')->assertSee('0 of 1 completed');
        $this->user('alex')->activities()->first()->update(['status' => 'completed']);
        $this->get('/student')->assertSee('1 of 1 completed');
    }

    public function test_hidden_items_and_sections_never_reach_the_public_portfolio(): void
    {
        $alex = $this->user('alex');
        $this->actingAs($alex);
        $project = $alex->projects()->sole();
        $php = $alex->studentSkills()->whereRelation('skill', 'name', 'PHP')->sole();
        $certificate = $alex->achievements()->where('type', 'certificate')->sole();

        $this->put('/student/profile', ['visibility' => 'public', 'headline' => 'Secret headline', 'bio' => 'Secret bio', 'program' => 'Secret program',
            'show_about' => 0, 'show_program' => 0, 'show_academics' => 0])->assertSessionHasNoErrors();
        $this->put("/student/skills/{$php->id}", ['skill_id' => $php->skill_id, 'proficiency' => 3, 'is_public' => 0])->assertSessionHasNoErrors();
        $this->put("/student/achievements/{$certificate->id}", ['type' => 'certificate', 'title' => $certificate->title, 'is_public' => 0])->assertSessionHasNoErrors();
        $token = $alex->profile()->first()->public_token;

        // Preview shows the same filtering as the public link.
        $this->get('/student/preview')->assertSee('Skills demonstrated')->assertDontSee('Secret')->assertDontSee('Sample Workshop Certificate');
        $this->post('/logout');
        $this->get("/p/{$token}")->assertOk()->assertSee('JavaScript')->assertSee('Sample Tech Club Member')
            ->assertDontSee('PHP: Intermediate')->assertDontSee('Skills demonstrated: PHP')->assertDontSee('Sample Workshop Certificate')
            ->assertDontSee('Secret')->assertDontSee('Example State College, ')->assertDontSee('Educational background');

        // A hidden project disappears, including as evidence next to a public skill.
        $this->actingAs($alex)->put("/student/projects/{$project->id}", ['title' => $project->title, 'description' => 'D', 'is_public' => 0,
            'skills' => $project->skills()->pluck('student_skills.id')->all()])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->get("/p/{$token}")->assertSee('JavaScript')->assertDontSee('Sample Library Tracker');

        // The student's own PDF still includes everything.
        $this->actingAs($alex)->get('/student/reports/portfolio')->assertOk();
    }

    public function test_project_skills_are_saved_shown_and_do_not_change_scores(): void
    {
        $alex = $this->user('alex');
        $this->actingAs($alex);
        $web = Career::where('title', 'Web Developer')->first();
        $score = fn () => (new CareerMatcher)->evaluate($alex->fresh()->load('preference'), $web)['score'];
        $before = $score();
        $sql = $alex->studentSkills()->whereRelation('skill', 'name', 'SQL')->sole();

        $this->post('/student/projects', ['title' => 'Query Practice', 'description' => 'D', 'skills' => [$sql->id]])->assertSessionHasNoErrors();
        $this->assertSame(['Query Practice'], $sql->projects()->pluck('title')->all());
        $this->assertSame($before, $score());
        $this->get('/student/matches')->assertSee('Project evidence')->assertSee('Query Practice')->assertSee('You meet 4 of 5 listed skills');

        $this->delete('/student/projects/'.$alex->projects()->where('title', 'Query Practice')->value('id'));
        $this->assertSame(0, $sql->projects()->count());
    }

    public function test_completion_checklist_lists_what_is_missing(): void
    {
        $this->actingAs($this->user('dana'))->get('/student')->assertSee('0%')->assertSee('To do')->assertSee('Add your school and program.');
        $this->actingAs($this->user('alex'))->get('/student')->assertSee('100%')->assertDontSee('To do</span>', false)->assertSee('have no project as evidence yet');
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'alex@example.com', 'password' => 'bad']);
        }
        $this->post('/login', ['email' => 'alex@example.com', 'password' => 'bad'])->assertTooManyRequests();
    }

    public function test_password_and_logout_are_on_the_settings_page_and_the_menu_links_to_it(): void
    {
        $this->get('/account')->assertRedirect('/login');
        $this->actingAs(\App\Models\User::where('email', 'alex@example.com')->firstOrFail());

        $this->get('/account')->assertOk()->assertSee('Change password')->assertSee('Same as device')
            ->assertSee('action="'.route('logout').'"', false);
        $this->get('/student')->assertSee('href="'.route('account').'"', false)
            ->assertDontSee('action="'.route('logout').'"', false);
        $this->get('/password')->assertRedirect('/account');
    }
}
