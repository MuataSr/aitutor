<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\AssessmentQuestion;
use App\Models\Content;
use App\Models\Course;
use App\Models\LessonCompletion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SimulationSeeder extends Seeder
{
    /**
     * Run the database seeds for The Oracle Gradebook testing.
     *
     * Creates a course with 20 students in clear performance groups
     * to test AI risk prediction logic.
     */
    public function run(): void
    {
        $this->command->info('Starting Simulation Seeder...');

        // Clean existing data for this simulation
        $this->cleanup();

        // Create the course
        $course = $this->createCourse();
        $this->command->info("Created course: {$course->title}");

        // Create 20 students in performance groups
        $students = $this->createStudents();
        $this->command->info("Created " . count($students) . " students");

        // Enroll students in the course
        $this->enrollStudents($course, $students);
        $this->command->info('Enrolled students in course');

        // Create assessments
        $assessments = $this->createAssessments($course);
        $this->command->info('Created ' . count($assessments) . ' assessments');

        // Create questions for each assessment
        $this->createQuestions($assessments);
        $this->command->info('Created assessment questions');

        // Create assessment attempts based on student groups
        $this->createAttempts($course, $students, $assessments);
        $this->command->info('Created assessment attempts');

        // Create lesson completions for some students
        $this->createLessonCompletions($course, $students);
        $this->command->info('Created lesson completions');

        // Update user last_login_at to simulate activity patterns
        $this->updateActivityPatterns($students);

        $this->command->info('Simulation complete! Run "php artisan db:seed --class=SimulationSeeder" again to reset.');
    }

    protected function cleanup(): void
    {
        // Delete in reverse dependency order using DB facade
        DB::table('lesson_completions')->delete();
        DB::table('gradebook_snapshots')->delete();
        DB::table('intervention_recommendations')->delete();
        DB::table('risk_predictions')->delete();

        // Delete assessment attempts
        $assessmentIds = Assessment::where('title', 'LIKE', 'Intro to African American Lit%')->pluck('id');
        if ($assessmentIds->isNotEmpty()) {
            AssessmentAttempt::whereIn('assessment_id', $assessmentIds)->delete();
        }

        // Delete assessment questions and assessments
        if ($assessmentIds->isNotEmpty()) {
            AssessmentQuestion::whereIn('assessment_id', $assessmentIds)->delete();
        }
        Assessment::where('title', 'LIKE', 'Intro to African American Lit%')->delete();

        // Delete enrollments and course
        $courseIds = Course::where('title', 'LIKE', 'Intro to African American Lit%')->pluck('id');
        if ($courseIds->isNotEmpty()) {
            DB::table('course_enrollment')->whereIn('course_id', $courseIds)->delete();
        }
        Course::where('title', 'LIKE', 'Intro to African American Lit%')->delete();

        // Delete test students
        User::where('email', 'LIKE', 'student.%@test.com')->delete();
    }

    protected function createCourse(): Course
    {
        return Course::create([
            'title' => 'Introduction to African American Literature',
            'slug' => 'intro-aa-lit-' . Str::random(6),
            'description' => 'A comprehensive exploration of African American literary traditions from the 18th century to present day.',
            'user_id' => 1, // Assuming admin user exists
            'start_date' => now()->subDays(30),
            'status' => 'published', // Valid status: draft, published, archived
            'settings' => [
                'grading' => 'percentage',
                'passing_score' => 70,
                'allow_retakes' => true,
            ],
        ]);
    }

    protected function createStudents(): array
    {
        $students = [];

        // Group A: The Stars (5 students) - 90-100% scores
        $stars = ['Emma', 'Liam', 'Olivia', 'Noah', 'Ava'];
        foreach ($stars as $i => $name) {
            $students[] = $this->createStudent("star{$i}+1", $name . ' Thompson');
        }

        // Group B: The Middle (10 students) - 70-80% scores
        $middle = ['Sophia', 'Jackson', 'Isabella', 'Ethan', 'Mia', 'Lucas', 'Charlotte', 'Mason', 'Amelia', 'Logan'];
        foreach ($middle as $i => $name) {
            $students[] = $this->createStudent("middle{$i}+1", $name . ' Johnson');
        }

        // Group C: The Ghosts (3 students) - Haven't logged in for 14 days
        $ghosts = ['Zoe', 'Marcus', 'Destiny'];
        foreach ($ghosts as $i => $name) {
            $students[] = $this->createStudent("ghost{$i}+1", $name . ' Williams');
        }

        // Group D: The Struggling (2 students) - <50% scores
        $struggling = ['Jayden', 'Skyler'];
        foreach ($struggling as $i => $name) {
            $students[] = $this->createStudent("struggling{$i}+1", $name . ' Brown');
        }

        return $students;
    }

    protected function createStudent(string $suffix, string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => "student.{$suffix}@test.com",
            'password' => Hash::make('password'),
            // avatar field not in base users table
        ]);
    }

    protected function enrollStudents(Course $course, array $students): void
    {
        foreach ($students as $student) {
            DB::table('course_enrollment')->insert([
                'user_id' => $student->id,
                'course_id' => $course->id,
                'approved' => 'y',
                'privileges' => 0,
                'role' => 'student',
                'last_cid' => 0, // NOT NULL constraint - use 0 as default
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    protected function createAssessments(Course $course): array
    {
        $assessments = [
            [
                'title' => 'Quiz 1: Foundations & Early Texts',
                'description' => 'Covers slave narratives and early poetry',
                'type' => 'quiz',
                'settings' => ['time_limit' => 30, 'passing_score' => 70],
            ],
            [
                'title' => 'Quiz 2: Harlem Renaissance',
                'description' => 'Covers Hughes, Langston, and the Harlem Renaissance',
                'type' => 'quiz',
                'settings' => ['time_limit' => 30, 'passing_score' => 70],
            ],
            [
                'title' => 'Midterm Exam',
                'description' => 'Comprehensive exam covering units 1-5',
                'type' => 'exam',
                'settings' => ['time_limit' => 90, 'passing_score' => 70],
            ],
        ];

        $created = [];
        foreach ($assessments as $assessment) {
            $created[] = Assessment::create([
                'course_id' => $course->id,
                'title' => $assessment['title'],
                'description' => $assessment['description'],
                'type' => $assessment['type'],
                'settings' => $assessment['settings'],
            ]);
        }

        return $created;
    }

    protected function createQuestions(array $assessments): void
    {
        foreach ($assessments as $assessment) {
            // Create 5 multiple choice questions per assessment
            for ($i = 1; $i <= 5; $i++) {
                AssessmentQuestion::create([
                    'assessment_id' => $assessment->id,
                    'type' => 'multiple_choice',
                    'question_text' => "Sample question {$i} for {$assessment->title}",
                    'options' => [
                        ['label' => 'A', 'text' => 'Option A answer', 'is_correct' => false],
                        ['label' => 'B', 'text' => 'Option B answer', 'is_correct' => true],
                        ['label' => 'C', 'text' => 'Option C answer', 'is_correct' => false],
                        ['label' => 'D', 'text' => 'Option D answer', 'is_correct' => false],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'The correct answer is B because...',
                    'points' => 1,
                    'order' => $i,
                ]);
            }
        }
    }

    protected function createAttempts(Course $course, array $students, array $assessments): void
    {
        // Identify student groups by email prefix pattern
        $starEmails = collect($students)->filter(fn($s) => str_contains($s->email, 'star'))->pluck('id')->toArray();
        $middleEmails = collect($students)->filter(fn($s) => str_contains($s->email, 'middle'))->pluck('id')->toArray();
        $ghostEmails = collect($students)->filter(fn($s) => str_contains($s->email, 'ghost'))->pluck('id')->toArray();
        $strugglingEmails = collect($students)->filter(fn($s) => str_contains($s->email, 'struggling'))->pluck('id')->toArray();

        foreach ($students as $student) {
            foreach ($assessments as $index => $assessment) {
                $attempt = new AssessmentAttempt();
                $attempt->user_id = $student->id;
                $attempt->assessment_id = $assessment->id;

                // Score based on group membership
                if (in_array($student->id, $starEmails)) {
                    // Stars: 90-100%, improving trend (getting better)
                    $baseScore = 92 + ($index * 2); // 92, 94, 96
                    $attempt->score = min(100, $baseScore + rand(0, 5));
                    $attempt->feedback_summary = 'Excellent performance! Keep up the outstanding work.';
                } elseif (in_array($student->id, $middleEmails)) {
                    // Middle: 70-80%, stable
                    $baseScore = 72 + ($index * 1); // 72, 73, 74
                    $attempt->score = min(85, $baseScore + rand(0, 8));
                    $attempt->feedback_summary = 'Good progress. Room for improvement in detailed analysis.';
                } elseif (in_array($student->id, $ghostEmails)) {
                    // Ghosts: No attempts or very early then stopped
                    if ($index === 0) {
                        $attempt->score = 68; // Started then stopped
                        $attempt->feedback_summary = 'Initial attempt completed.';
                    } else {
                        continue; // No attempts for later assessments
                    }
                } elseif (in_array($student->id, $strugglingEmails)) {
                    // Struggling: <50%, declining
                    $baseScore = 42 - ($index * 5); // 42, 37, 32
                    $attempt->score = max(20, $baseScore + rand(-5, 5));
                    $attempt->feedback_summary = 'Significant improvement needed. Consider tutoring.';
                }

                $attempt->started_at = now()->subDays(rand(20, 25) - $index * 3);
                $attempt->completed_at = $attempt->started_at->addMinutes(rand(15, 25));
                $attempt->save();
            }
        }
    }

    protected function createLessonCompletions(Course $course, array $students): void
    {
        // Count total lessons in course
        $totalLessons = Content::where('course_id', $course->id)
            ->where('type', 'lesson')
            ->count();

        if ($totalLessons === 0) {
            // Create some lessons if none exist
            for ($i = 1; $i <= 10; $i++) {
                Content::create([
                    'course_id' => $course->id,
                    'title' => "Lesson {$i}: Topic Title",
                    'type' => 'lesson',
                    'order' => $i,
                    'duration_minutes' => rand(20, 45),
                ]);
            }
            $totalLessons = 10;
        }

        // Stars: 80-100% completion
        // Middle: 50-70% completion
        // Ghosts: 10-20% completion
        // Struggling: 20-40% completion

        foreach ($students as $student) {
            if (str_contains($student->email, 'star')) {
                $completed = (int) ($totalLessons * (0.8 + rand(0, 2) / 10));
            } elseif (str_contains($student->email, 'middle')) {
                $completed = (int) ($totalLessons * (0.5 + rand(0, 2) / 10));
            } elseif (str_contains($student->email, 'ghost')) {
                $completed = (int) ($totalLessons * 0.1);
            } else {
                $completed = (int) ($totalLessons * (0.2 + rand(0, 2) / 10));
            }

            $lessons = Content::where('course_id', $course->id)
                ->where('type', 'lesson')
                ->limit($completed)
                ->get();

            foreach ($lessons as $lesson) {
                DB::table('lesson_completions')->insert([
                    'user_id' => $student->id,
                    'content_id' => $lesson->id,
                    'completed_at' => now()->subDays(rand(1, 20)),
                    'time_spent_minutes' => rand(20, 45),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    protected function updateActivityPatterns(array $students): void
    {
        foreach ($students as $student) {
            if (str_contains($student->email, 'star')) {
                // Stars: Active today
                $student->update(['last_login_at' => now()->subHours(rand(1, 6))]);
            } elseif (str_contains($student->email, 'middle')) {
                // Middle: Active within last 3 days
                $student->update(['last_login_at' => now()->subDays(rand(1, 3))]);
            } elseif (str_contains($student->email, 'ghost')) {
                // Ghosts: Not active for 14+ days
                $student->update(['last_login_at' => now()->subDays(rand(14, 20))]);
            } else {
                // Struggling: Intermittent activity
                $student->update(['last_login_at' => now()->subDays(rand(5, 10))]);
            }
        }
    }
}
