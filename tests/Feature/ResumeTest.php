<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResumeTest extends TestCase
{
    use RefreshDatabase;

    private User $alex;

    protected function setUp(): void
    {
        parent::setUp();
        config(['demo.password' => 'TestOnly-Password1']);
        $this->seed(DatabaseSeeder::class);
        $this->alex = $this->user('alex');
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@example.com")->firstOrFail();
    }

    private function everything(User $user): array
    {
        return [
            'education' => $user->academicRecords()->pluck('id')->all(),
            'experience' => $user->workExperiences()->pluck('id')->all(),
            'skills' => $user->studentSkills()->pluck('id')->all(),
            'projects' => $user->projects()->pluck('id')->all(),
            'achievements' => $user->achievements()->pluck('id')->all(),
        ];
    }

    private function payload(array $extra = []): array
    {
        return $extra + ['template' => 'classic', 'headline' => 'Aspiring web developer', 'summary' => 'Fictional summary.'] + $this->everything($this->alex);
    }

    public function test_guests_and_admin_cannot_use_the_builder(): void
    {
        $this->get('/student/resume')->assertRedirect('/login');
        $this->actingAs($this->user('admin'));
        foreach (['/student/resume', '/student/resume/preview', '/student/resume/pdf', '/student/experience'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->put('/student/resume', $this->payload())->assertForbidden();
    }

    public function test_first_visit_suggests_profile_text_and_saves_nothing(): void
    {
        $this->actingAs($this->alex)->get('/student/resume')->assertOk()
            ->assertSee('Aspiring web developer')->assertSee('Fictional demo profile used for testing.')
            ->assertSee('Save your resume to see the preview');
        $this->assertNull($this->alex->fresh()->resume);
        $this->get('/student/resume/pdf')->assertNotFound();
    }

    public function test_save_preview_and_pdf_use_only_own_selected_records(): void
    {
        $this->actingAs($this->alex)->put('/student/resume', $this->payload(['phone' => '0900 000 0000', 'links' => 'https://example.com/me']))
            ->assertRedirect('/student/resume')->assertSessionHasNoErrors();

        $preview = $this->get('/student/resume/preview')->assertOk();
        $preview->assertSee('Demo Student Alex')->assertSee('Sample Library Tracker')->assertSee('Student Assistant')
            ->assertSee('Example State College')->assertSee('PHP (Intermediate)')->assertSee('0900 000 0000')->assertSee('https://example.com/me')
            ->assertDontSee('alex@example.com')->assertDontSee('Sample Campus Map Redesign')->assertDontSee('Bea');

        $pdf = $this->get('/student/resume/pdf')->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('pdf', $pdf->headers->get('content-type'));
    }

    public function test_unticked_items_are_left_out_and_email_only_when_chosen(): void
    {
        $project = $this->alex->projects()->firstOrFail();
        $this->actingAs($this->alex)->put('/student/resume', $this->payload(['projects' => [], 'experience' => [], 'show_email' => 1]))
            ->assertSessionHasNoErrors();

        $this->get('/student/resume/preview')->assertDontSee($project->title)->assertDontSee('Student Assistant')
            ->assertDontSee('>Projects<', false)->assertSee('alex@example.com');
    }

    public function test_records_of_other_students_are_rejected(): void
    {
        $bea = $this->user('bea');
        $foreign = Project::where('user_id', $bea->id)->firstOrFail();

        $this->actingAs($this->alex)->put('/student/resume', $this->payload(['projects' => [$foreign->id]]))
            ->assertSessionHasErrors('projects.0');
        $this->assertNull($this->alex->fresh()->resume);

        // And no way to read another student's resume: the URLs take no id.
        $this->actingAs($bea)->put('/student/resume', $this->everything($bea) + ['template' => 'modern', 'summary' => 'Bea only']);
        $this->actingAs($this->alex)->put('/student/resume', $this->payload());
        $this->get('/student/resume/preview')->assertDontSee('Bea only');
    }

    public function test_input_is_validated_and_output_is_escaped(): void
    {
        $this->actingAs($this->alex);
        foreach ([
            ['template' => 'fancy'], ['links' => 'javascript:alert(1)'], ['links' => "https://a.example\nhttps://b.example\nhttps://c.example\nhttps://d.example"],
            ['phone' => '<script>'], ['summary' => str_repeat('x', 1501)],
        ] as $bad) {
            $this->put('/student/resume', $this->payload($bad))->assertSessionHasErrors();
        }
        $this->assertNull($this->alex->fresh()->resume);

        $this->put('/student/resume', $this->payload(['summary' => '<script>alert(1)</script>']))->assertSessionHasNoErrors();
        $this->get('/student/resume/preview')->assertDontSee('<script>alert(1)', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_every_template_renders_and_downloads(): void
    {
        $this->actingAs($this->alex);
        foreach (['classic', 'modern', 'compact'] as $template) {
            $this->put('/student/resume', $this->payload(['template' => $template]))->assertSessionHasNoErrors();
            $this->get('/student/resume/preview')->assertOk()->assertSee('Demo Student Alex');
            $this->get('/student/resume/pdf')->assertOk();
        }
    }

    public function test_a_student_with_nothing_saved_still_gets_a_valid_resume(): void
    {
        $this->actingAs($this->user('dana'))->put('/student/resume', ['template' => 'classic'])->assertSessionHasNoErrors();
        $this->get('/student/resume/preview')->assertOk()->assertSee('Demo Student Dana');
        $this->get('/student/resume/pdf')->assertOk();
    }

    public function test_experience_is_private_to_its_owner_and_validated(): void
    {
        $this->actingAs($this->alex)->post('/student/experience', ['role' => 'Intern', 'organization' => 'Example Corp (Demo)',
            'start_date' => '2026-01-01', 'end_date' => '2026-03-01', 'user_id' => $this->user('bea')->id])->assertSessionHasNoErrors();
        $mine = $this->alex->workExperiences()->where('role', 'Intern')->firstOrFail();
        $this->assertSame($this->alex->id, $mine->user_id);

        $this->post('/student/experience', ['role' => '', 'organization' => 'X'])->assertSessionHasErrors('role');
        $this->post('/student/experience', ['role' => 'A', 'organization' => 'B', 'start_date' => '2026-05-01', 'end_date' => '2026-01-01'])
            ->assertSessionHasErrors('end_date');

        $this->actingAs($this->user('bea'))->get("/student/experience/{$mine->id}/edit")->assertNotFound();
        $this->put("/student/experience/{$mine->id}", ['role' => 'Hacked', 'organization' => 'X'])->assertNotFound();
        $this->delete("/student/experience/{$mine->id}")->assertNotFound();

        $this->actingAs($this->alex)->delete("/student/experience/{$mine->id}")->assertRedirect();
        $this->assertNull($mine->fresh());
    }
}
