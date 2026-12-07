<?php

namespace Database\Seeders;

use App\Models\Career;
use App\Models\Category;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** FICTIONAL demo data for local testing only. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data must not be seeded in production.');
        }

        $password = config('demo.password');
        $generated = blank($password);
        if ($generated) {
            $password = Str::password(12, symbols: false);
        } elseif (strlen($password) < 8) {
            throw new RuntimeException('DEMO_PASSWORD must be at least 8 characters.');
        }

        $this->account('Demo Admin', 'admin@example.com', $password, ['role' => User::ROLE_ADMIN]);

        // Complete profile, web developer direction.
        $alex = $this->account('Demo Student Alex', 'alex@example.com', $password);
        $this->student($alex, 'Aspiring web developer', ['PHP' => 3, 'JavaScript' => 3, 'HTML and CSS' => 4, 'SQL' => 2, 'Git' => 1, 'Teamwork' => 3],
            ['Building software'], ['Software Development'], 'Web Developer', 'Sample Library Tracker');

        if (! $alex->workExperiences()->exists()) {
            $alex->workExperiences()->create(['role' => 'Student Assistant', 'organization' => 'Sample Computer Laboratory',
                'start_date' => '2025-08-01', 'end_date' => '2025-12-15', 'description' => 'Fictional demo entry: helped classmates with lab software.']);
        }

        // Different skills and preferences.
        $bea = $this->account('Demo Student Bea', 'bea@example.com', $password);
        $this->student($bea, 'Design student who enjoys research', ['UI Design' => 3, 'User Research' => 2, 'Graphic Design' => 4, 'Communication' => 3, 'HTML and CSS' => 2],
            ['Visual design', 'Helping people'], ['Design'], 'UI/UX Designer', 'Sample Campus Map Redesign');

        $carlo = $this->account('Demo Student Carlo', 'carlo@example.com', $password);
        $this->student($carlo, 'Learning data analysis', ['Spreadsheets' => 3, 'Statistics' => 2, 'SQL' => 2, 'Python' => 1],
            ['Working with data'], ['Data and Analytics'], 'Data Analyst', 'Sample Attendance Dashboard');

        // A non-IT course.
        $mika = $this->account('Demo Student Mika', 'mika@example.com', $password);
        $this->student($mika, 'Nursing student interested in community health',
            ['Patient Care' => 3, 'Vital Signs Monitoring' => 3, 'First Aid' => 3, 'Communication' => 3, 'Health Education' => 2, 'Medical Records' => 1],
            ['Healthcare', 'Helping people'], ['Health Services'], 'Staff Nurse', 'Sample Community Health Drive',
            'BS Nursing', 'Volunteer', 'Sample Health Club Member');

        $nico = $this->account('Demo Student Nico', 'nico@example.com', $password);
        $this->student($nico, 'Civil engineering student interested in site work',
            ['Engineering Mathematics' => 3, 'Technical Drawing' => 3, 'Surveying' => 2, 'Construction Safety' => 3, 'CAD Software' => 2],
            ['Engineering and construction'], ['Engineering'], 'Junior Civil Engineer', 'Sample Footbridge Design Study',
            'BS Civil Engineering', 'Designer', 'Sample Engineering Society Member');

        $pia = $this->account('Demo Student Pia', 'pia@example.com', $password);
        $this->student($pia, 'Hospitality student who enjoys guest service',
            ['Customer Service' => 4, 'Front Office Operations' => 3, 'Communication' => 3, 'Food Safety' => 2, 'Event Planning' => 1],
            ['Hospitality and events', 'Helping people'], ['Hospitality'], 'Front Office Associate', 'Sample Welcome Desk Plan',
            'BS Hotel and Restaurant Management', 'Team Lead', 'Sample Hospitality Club Member');

        // Incomplete, inactive and pending accounts for testing.
        $this->account('Demo Student Dana (incomplete)', 'dana@example.com', $password);
        $this->account('Demo Student Eli (inactive)', 'eli@example.com', $password, ['is_active' => false]);
        $this->account('Demo Student Fae (pending)', 'fae@example.com', $password, ['is_active' => false, 'pending_approval' => true]);

        $this->command?->info('Demo accounts: admin@example.com, alex@/bea@/carlo@/mika@/nico@/pia@/dana@/eli@/fae@example.com');
        $this->command?->warn($generated
            ? "Generated password for NEW demo accounts (shown once): {$password}"
            : 'Password for new demo accounts: the DEMO_PASSWORD value in your .env');
    }

    private function account(string $name, string $email, string $password, array $extra = []): User
    {
        $user = User::firstOrNew(['email' => $email]);
        if (! $user->exists) {
            $user->forceFill($extra + ['name' => $name, 'password' => $password, 'role' => User::ROLE_STUDENT])->save();
        }

        return $user;
    }

    private function student(User $user, string $headline, array $skills, array $interests, array $areas, string $goal, string $project,
        string $program = 'BS Information Technology', string $role = 'Developer', string $club = 'Sample Tech Club Member'): void
    {
        if ($user->profile()->exists()) {
            return;
        }
        $user->profile()->create(['headline' => $headline, 'bio' => 'Fictional demo profile used for testing.',
            'program' => $program, 'year_level' => '3rd year', 'expected_graduation' => 2028]);
        $user->academicRecords()->create(['school' => 'Example State College', 'program' => $program, 'start_year' => 2024]);

        $made = $user->projects()->create(['title' => $project, 'description' => 'Fictional class project for demonstration.',
            'role' => $role, 'technologies' => implode(', ', array_slice(array_keys($skills), 0, 3)),
            'start_date' => '2026-02-01', 'end_date' => '2026-05-15', 'link' => 'https://example.com/demo']);

        $user->achievements()->create(['type' => 'certificate', 'title' => 'Sample Workshop Certificate', 'issuer' => 'Example Learning Center', 'date_awarded' => '2026-06-10']);
        $user->achievements()->create(['type' => 'extracurricular', 'title' => $club, 'issuer' => 'Example State College']);

        foreach ($skills as $name => $level) {
            $record = $user->studentSkills()->create(['skill_id' => Skill::where('name', $name)->value('id'), 'proficiency' => $level]);
            if ($level >= 3) {
                $made->skills()->attach($record->id);
            }
        }

        $ids = fn (string $type, array $names) => Category::where('type', $type)->whereIn('name', $names)->pluck('id')->all();
        $user->preference()->create(['interests' => $ids('interest', $interests), 'work_areas' => $ids('work_area', $areas)]);
        $user->careerGoals()->create(['career_id' => Career::where('title', $goal)->value('id'), 'status' => 'working']);
        $user->activities()->create(['title' => 'Finish a sample online lesson', 'status' => 'in_progress', 'due_date' => '2027-01-31']);
    }
}
