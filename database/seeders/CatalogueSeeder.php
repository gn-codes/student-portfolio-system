<?php

namespace Database\Seeders;

use App\Models\Career;
use App\Models\Category;
use App\Models\Skill;
use Illuminate\Database\Seeder;

/** Skills, interests, work areas and careers. Safe to run more than once. */
class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $skills = [
            'Programming' => ['PHP', 'JavaScript', 'Python', 'SQL', 'HTML and CSS', 'Git'],
            'Design' => ['UI Design', 'Graphic Design', 'User Research'],
            'Data' => ['Spreadsheets', 'Statistics', 'Data Visualization'],
            'Infrastructure' => ['Networking', 'Linux', 'Cybersecurity Basics'],
            'Health' => ['Patient Care', 'Vital Signs Monitoring', 'First Aid', 'Health Education', 'Medical Records'],
            'Engineering' => ['Technical Drawing', 'CAD Software', 'Engineering Mathematics', 'Surveying', 'Construction Safety'],
            'Hospitality' => ['Customer Service', 'Front Office Operations', 'Food and Beverage Service', 'Food Safety', 'Event Planning'],
            'Professional' => ['Communication', 'Teamwork', 'Technical Writing'],
        ];
        foreach ($skills as $category => $names) {
            foreach ($names as $name) {
                Skill::firstOrCreate(['name' => $name], ['category' => $category]);
            }
        }

        foreach (['interest' => ['Building software', 'Visual design', 'Working with data', 'Hardware and networks', 'Helping people', 'Writing', 'Healthcare', 'Engineering and construction', 'Hospitality and events',
                'Teaching and mentoring', 'Numbers and money', 'Serving the community', 'Media and storytelling'],
            'work_area' => ['Software Development', 'Design', 'Data and Analytics', 'IT Operations', 'Health Services', 'Engineering', 'Hospitality',
                'Education', 'Business and Finance', 'Public Service', 'Creative and Media']] as $type => $names) {
            foreach ($names as $name) {
                Category::firstOrCreate(compact('type', 'name'));
            }
        }

        // Courses are for information (and AI career drafting). Career matching does not use them.
        foreach (['BS Information Technology', 'BS Computer Science', 'BS Nursing', 'BS Civil Engineering',
            'BS Hotel and Restaurant Management', 'BS Accountancy'] as $name) {
            Category::firstOrCreate(['type' => 'course', 'name' => $name]);
        }

        // title => [work area, interests, description, [skill => [level, required]]]
        $careers = [
            'Web Developer' => ['Software Development', ['Building software'], 'Builds and maintains websites and web applications.',
                ['HTML and CSS' => [3, 1], 'JavaScript' => [3, 1], 'PHP' => [3, 1], 'SQL' => [2, 1], 'Git' => [2, 0]]],
            'UI/UX Designer' => ['Design', ['Visual design', 'Helping people'], 'Designs interfaces that are clear and easy to use.',
                ['UI Design' => [3, 1], 'User Research' => [3, 1], 'Graphic Design' => [2, 0], 'Communication' => [3, 1], 'HTML and CSS' => [1, 0]]],
            'Data Analyst' => ['Data and Analytics', ['Working with data'], 'Turns data into findings that support decisions.',
                ['SQL' => [3, 1], 'Spreadsheets' => [3, 1], 'Statistics' => [2, 1], 'Data Visualization' => [3, 1], 'Python' => [2, 0]]],
            'Network Technician' => ['IT Operations', ['Hardware and networks'], 'Sets up and troubleshoots computer networks.',
                ['Networking' => [3, 1], 'Linux' => [2, 1], 'Cybersecurity Basics' => [2, 1], 'Communication' => [2, 0]]],
            'IT Support Specialist' => ['IT Operations', ['Helping people', 'Hardware and networks'], 'Helps users solve hardware and software problems.',
                ['Communication' => [3, 1], 'Networking' => [2, 1], 'Teamwork' => [2, 1], 'Technical Writing' => [2, 0]]],
            'Technical Writer' => ['Software Development', ['Writing', 'Helping people'], 'Writes guides and documentation for technical products.',
                ['Technical Writing' => [4, 1], 'Communication' => [3, 1], 'HTML and CSS' => [1, 0], 'Git' => [1, 0]]],
        ];

        // Licensed roles also need the proper degree and licence; matching only compares skills and interests.
        $careers += [
            'Staff Nurse' => ['Health Services', ['Healthcare', 'Helping people'], 'Provides nursing care to patients. Requires a nursing degree and professional licence.',
                ['Patient Care' => [3, 1], 'Vital Signs Monitoring' => [3, 1], 'First Aid' => [3, 1], 'Communication' => [3, 1], 'Medical Records' => [2, 0]]],
            'Community Health Educator' => ['Health Services', ['Healthcare', 'Helping people'], 'Teaches communities how to prevent illness and stay healthy.',
                ['Health Education' => [3, 1], 'Communication' => [3, 1], 'Teamwork' => [2, 1], 'First Aid' => [2, 0]]],
        ];

        $careers += [
            'Junior Civil Engineer' => ['Engineering', ['Engineering and construction'], 'Helps plan and monitor construction work. Requires an engineering degree and professional licence.',
                ['Engineering Mathematics' => [3, 1], 'Technical Drawing' => [3, 1], 'Surveying' => [2, 1], 'Construction Safety' => [3, 1], 'CAD Software' => [2, 0]]],
            'CAD Technician' => ['Engineering', ['Engineering and construction', 'Visual design'], 'Prepares technical drawings using design software.',
                ['CAD Software' => [4, 1], 'Technical Drawing' => [3, 1], 'Engineering Mathematics' => [2, 0], 'Teamwork' => [2, 0]]],
            'Front Office Associate' => ['Hospitality', ['Hospitality and events', 'Helping people'], 'Welcomes guests and handles reservations and requests.',
                ['Customer Service' => [3, 1], 'Front Office Operations' => [3, 1], 'Communication' => [3, 1], 'Food Safety' => [1, 0]]],
            'Events Coordinator' => ['Hospitality', ['Hospitality and events'], 'Plans and runs events with venues, suppliers and clients.',
                ['Event Planning' => [3, 1], 'Communication' => [3, 1], 'Customer Service' => [3, 1], 'Teamwork' => [3, 1], 'Food and Beverage Service' => [2, 0]]],
        ];

        // A career not listed here applies to every course.
        $courseLinks = [
            'Web Developer' => ['BS Information Technology', 'BS Computer Science'],
            'Data Analyst' => ['BS Information Technology', 'BS Computer Science'],
            'Network Technician' => ['BS Information Technology'],
            'IT Support Specialist' => ['BS Information Technology'],
            'Staff Nurse' => ['BS Nursing'],
            'Community Health Educator' => ['BS Nursing'],
            'Junior Civil Engineer' => ['BS Civil Engineering'],
            'CAD Technician' => ['BS Civil Engineering'],
            'Front Office Associate' => ['BS Hotel and Restaurant Management'],
            'Events Coordinator' => ['BS Hotel and Restaurant Management'],
        ];

        foreach ($careers as $title => [$area, $interests, $description, $needs]) {
            $career = Career::firstOrCreate(['title' => $title], [
                'description' => $description,
                'learning_tips' => match ($area) {
                    'Health Services' => 'Join supervised training or community activities and record them in your portfolio.',
                    'Engineering' => 'Complete a supervised design or field exercise and record it in your portfolio.',
                    'Hospitality' => 'Practise through training, events or service activities and record them in your portfolio.',
                    default => 'Build a small project that shows these skills and add it to your portfolio.',
                },
                'work_area_id' => Category::where('type', 'work_area')->where('name', $area)->value('id'),
            ]);
            if ($career->wasRecentlyCreated) {
                $career->interests()->sync(Category::where('type', 'interest')->whereIn('name', $interests)->pluck('id'));
                foreach ($needs as $skill => [$level, $required]) {
                    $career->skills()->attach(Skill::where('name', $skill)->value('id'), ['required_level' => $level, 'is_required' => $required]);
                }
            }

            if (isset($courseLinks[$title])) {
                $career->courses()->syncWithoutDetaching(
                    Category::where('type', 'course')->whereIn('name', $courseLinks[$title])->pluck('id')->all()
                );
            }
        }
    }
}
