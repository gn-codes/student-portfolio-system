<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Career;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Skill;
use App\Models\User;
use App\Services\CareerMatcher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['demo.password' => 'TestOnly-Password1']);
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->first();
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@example.com")->firstOrFail();
    }

    public function test_every_admin_page_renders(): void
    {
        $this->actingAs($this->admin);
        $career = Career::first();

        foreach (['/admin', '/admin/logs', '/admin/settings', '/admin/students', '/admin/students/create',
            '/admin/students/'.$this->user('alex')->id, '/admin/students/'.$this->user('alex')->id.'/edit',
            '/admin/careers', '/admin/careers/create', "/admin/careers/{$career->id}/edit",
            '/admin/skills', '/admin/skills/create', '/admin/skills/'.Skill::first()->id.'/edit',
            '/admin/categories', '/admin/categories/create', '/admin/categories/'.Category::first()->id.'/edit', '/account'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_students_and_guests_cannot_use_admin_urls(): void
    {
        $this->post('/admin/students', [])->assertRedirect('/login');

        $this->actingAs($this->user('alex'));
        foreach (['/admin', '/admin/students', '/admin/students/export', '/admin/logs'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/admin/students', ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        $this->post('/admin/students/'.$this->user('bea')->id.'/reset')->assertForbidden();
        $this->put('/admin/settings', ['self_registration' => 1])->assertForbidden();
        $this->delete('/admin/skills/'.Skill::first()->id)->assertForbidden();
    }

    public function test_account_creation_ignores_role_and_gives_a_working_setup_link(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/students', ['name' => 'New Student', 'email' => 'new@example.com', 'role' => 'admin']);
        $student = $this->user('new');
        $this->assertSame('student', $student->role);
        $link = session('reset_link');
        $response->assertRedirect("/admin/students/{$student->id}");
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.created']);

        $this->post('/logout');
        preg_match('#reset-password/([^?]+)\?#', $link, $m);
        $this->get($link)->assertOk();
        $data = ['token' => $m[1], 'email' => 'new@example.com', 'password' => 'Brand-New-Pass1', 'password_confirmation' => 'Brand-New-Pass1'];
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertTrue(Hash::check('Brand-New-Pass1', $student->fresh()->password));
        // The link works only once.
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_edit_search_toggle_and_reset_are_logged(): void
    {
        $this->actingAs($this->admin);
        $alex = $this->user('alex');

        $this->put("/admin/students/{$alex->id}", ['name' => 'Renamed Alex', 'email' => 'alex@example.com'])->assertSessionHasNoErrors();
        $this->get('/admin/students?q=Renamed')->assertSee('Renamed Alex')->assertDontSee('bea@example.com');
        $this->get('/admin/students?status=pending')->assertSee('fae@example.com')->assertDontSee('alex@example.com');
        $this->post("/admin/students/{$alex->id}/toggle");
        $this->assertFalse($alex->fresh()->is_active);
        $this->post("/admin/students/{$alex->id}/toggle");
        $this->assertTrue($alex->fresh()->is_active);
        $this->post("/admin/students/{$alex->id}/reset")->assertSessionHas('reset_link');

        foreach (['account.updated', 'account.deactivated', 'account.activated', 'account.password_reset'] as $action) {
            $this->assertDatabaseHas('audit_logs', ['action' => $action, 'user_id' => $this->admin->id]);
        }
        $this->assertStringNotContainsString('token', AuditLog::pluck('description')->implode(' '));
    }

    public function test_admin_accounts_cannot_be_managed_as_students(): void
    {
        $this->actingAs($this->admin);
        $this->get("/admin/students/{$this->admin->id}")->assertNotFound();
        $this->post("/admin/students/{$this->admin->id}/toggle")->assertNotFound();
    }

    public function test_registration_is_off_by_default_and_needs_approval_when_on(): void
    {
        $data = ['name' => 'Reg', 'email' => 'reg@example.com', 'password' => 'Register-Pass1', 'password_confirmation' => 'Register-Pass1', 'role' => 'admin', 'is_active' => 1];
        $this->get('/register')->assertNotFound();
        $this->post('/register', $data)->assertNotFound();

        Setting::create(['key' => 'self_registration', 'value' => '1']);
        $this->get('/register')->assertOk();
        $this->post('/register', $data)->assertRedirect('/login');
        $user = $this->user('reg');
        $this->assertSame(['student', false, true], [$user->role, $user->is_active, $user->pending_approval]);
        $this->post('/login', ['email' => 'reg@example.com', 'password' => 'Register-Pass1'])->assertSessionHasErrors('email');

        $this->actingAs($this->admin)->post("/admin/students/{$user->id}/toggle");
        $this->assertTrue($user->fresh()->is_active);
        $this->assertFalse($user->fresh()->pending_approval);
    }

    public function test_csv_export_neutralises_formulas_and_omits_passwords(): void
    {
        User::factory()->create(['name' => '=HYPERLINK("x")', 'email' => 'formula@example.com']);
        $csv = $this->actingAs($this->admin)->get('/admin/students/export')->assertOk()->streamedContent();

        $this->assertStringContainsString('\'=HYPERLINK', $csv);
        $this->assertStringContainsString('alex@example.com', $csv);
        $this->assertStringNotContainsString('admin@example.com', $csv);
        $this->assertStringNotContainsString('$2y$', $csv);
    }

    public function test_catalogue_crud_and_deletion_safeguards(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/skills', ['name' => 'Rust', 'category' => 'Programming'])->assertSessionHasNoErrors();
        $rust = Skill::where('name', 'Rust')->first();
        $this->post('/admin/categories', ['type' => 'interest', 'name' => 'Robotics'])->assertSessionHasNoErrors();
        $interest = Category::where('name', 'Robotics')->first();

        $this->post('/admin/careers', ['title' => 'Systems Developer', 'description' => 'Test', 'is_active' => 1, 'interests' => [$interest->id]])->assertSessionHasNoErrors();
        $career = Career::where('title', 'Systems Developer')->first();
        $this->assertSame([$interest->id], $career->interests->pluck('id')->all());

        $this->post("/admin/careers/{$career->id}/skills", ['skill_id' => $rust->id, 'required_level' => 3, 'is_required' => 1]);
        $this->assertCount(1, $career->skills()->get());
        $this->delete("/admin/skills/{$rust->id}")->assertSessionHasErrors();
        $this->delete("/admin/categories/{$interest->id}")->assertSessionHasErrors();
        $this->delete("/admin/careers/{$career->id}/skills/{$rust->id}");
        $this->delete("/admin/skills/{$rust->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($rust);

        $this->put("/admin/careers/{$career->id}", ['title' => 'Embedded Developer', 'description' => 'Test', 'is_active' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($career->fresh()->is_active);
        $this->delete("/admin/careers/{$career->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($career);

        $used = Career::where('title', 'Web Developer')->first();
        $this->delete("/admin/careers/{$used->id}")->assertSessionHasErrors();
        $this->assertDatabaseHas('audit_logs', ['action' => 'career.created']);
    }

    public function test_admin_can_edit_matching_rules(): void
    {
        $rules = ['required_weight' => 1, 'preferred_weight' => 1, 'band_strong' => 99, 'band_moderate' => 50, 'band_developing' => 25];
        $alex = $this->user('alex')->load('studentSkills', 'preference');
        $evaluate = fn () => (new CareerMatcher)->evaluate($alex, Career::with('skills', 'interests')->where('title', 'Web Developer')->first());
        $this->assertSame([94, 'Strong'], [$evaluate()['skill_score'], $evaluate()['band']]);

        $this->actingAs($this->user('bea'))->put('/admin/settings/rules', $rules)->assertForbidden();
        $this->actingAs($this->admin)->put('/admin/settings/rules', $rules)->assertSessionHasNoErrors();
        // Equal weights: 4.5 of 5 skills. A higher threshold lowers the band.
        $this->assertSame([90, 'Moderate'], [$evaluate()['skill_score'], $evaluate()['band']]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.matching_rules']);

        $this->put('/admin/settings/rules', ['preferred_weight' => 5, 'band_moderate' => 99] + $rules)
            ->assertSessionHasErrors(['preferred_weight', 'band_strong']);
    }

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        $before = [User::count(), Skill::count(), Career::count()];
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($before, [User::count(), Skill::count(), Career::count()]);
    }
}
