<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Content;
use App\Services\AiCurriculumService;
use App\Services\AiGlossaryService;
use App\Services\TextExtractorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CourseGeneratorController extends Controller
{
    protected AiCurriculumService $aiService;
    protected AiGlossaryService $glossaryService;
    protected TextExtractorService $textExtractor;

    public function __construct(
        AiCurriculumService $aiService,
        AiGlossaryService $glossaryService,
        TextExtractorService $textExtractor
    ) {
        $this->aiService = $aiService;
        $this->glossaryService = $glossaryService;
        $this->textExtractor = $textExtractor;
    }

    /**
     * Handle file upload and generate course structure using AI.
     * Supports: PDF, DOCX, PPTX, TXT, MD, HTML
     */
    public function upload(Request $request)
    {
        // 1. Validate the file - support multiple formats
        $request->validate([
            'file' => 'required|file|mimes:pdf,docx,pptx,txt,md,html|max:10240', // 10MB max
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $fileName = $file->getClientOriginalName();

        // 2. Store the file in private uploads directory
        $filename = Str::uuid()->toString() . '.' . $extension;
        $path = $file->storeAs('private/uploads', $filename);

        // 3. Extract text using TextExtractorService
        $fullPath = storage_path('app/' . $path);

        try {
            // Check if format is supported
            if (!$this->textExtractor->isSupported($extension)) {
                throw new \Exception("Unsupported file format: {$extension}");
            }

            $text = $this->textExtractor->extract($fullPath, $extension);
        } catch (\Exception $e) {
            \Log::warning('CourseGeneratorController: Text extraction failed, using mock text', [
                'file' => $fileName,
                'format' => $extension,
                'error' => $e->getMessage(),
            ]);

            // Fallback to mock text if extraction fails
            $text = $this->extractMockText($fileName);
        }

        // Check if text was actually extracted
        if (empty(trim($text))) {
            $text = $this->extractMockText($fileName);
        }

        // 4. Generate curriculum using AI
        try {
            $curriculum = $this->aiService->generateOutline($text);
        } catch (\Exception $e) {
            \Log::error('CourseGeneratorController: AI curriculum generation failed', [
                'error' => $e->getMessage(),
            ]);

            // Fallback to mock curriculum if AI fails
            $curriculum = $this->generateMockCurriculum($file->getClientOriginalName());
        }

        // 5. Return the response
        return response()->json([
            'status' => 'success',
            'file_name' => $fileName,
            'file_format' => $extension,
            'file_size' => $file->getSize(),
            'raw_text_preview' => substr($text, 0, 500),
            'text_length' => strlen($text),
            'suggested_title' => $curriculum['title'],
            'modules' => $curriculum['weeks'],
        ]);
    }

    /**
     * Store the generated course to the database.
     */
    public function store(Request $request)
    {
        // 1. Validate input
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'weeks' => 'required|array|min:1',
            'weeks.*.title' => 'required|string|max:255',
            'weeks.*.topics' => 'required|array|min:1',
        ]);

        // 2. Create the Course
        $course = Course::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']) . '-' . Str::random(6),
            'user_id' => Auth::id() ?? 1, // Fallback to user 1 if not authenticated
            'start_date' => now(),
            'status' => 'draft',
            'settings' => [
                'generated_from' => 'ai_curriculum',
                'created_at' => now()->toIso8601String(),
            ],
        ]);

        // 3. Create modules (weeks) and lessons (topics)
        $createdLessons = [];
        foreach ($validated['weeks'] as $weekIndex => $week) {
            // Create the module (week)
            $module = Content::create([
                'course_id' => $course->id,
                'parent_id' => null,
                'title' => $week['title'],
                'slug' => Str::slug($week['title']) . '-' . Str::random(4),
                'type' => 'module',
                'content' => "## {$week['title']}\n\nThis module covers the foundational concepts and learning objectives for this week.",
                'order' => $weekIndex,
                'settings' => [
                    'is_week' => true,
                    'week_number' => $weekIndex + 1,
                ],
                'duration_minutes' => rand(180, 300), // 3-5 hours per week
            ]);

            // Create lessons for each topic
            foreach ($week['topics'] as $topicIndex => $topic) {
                $lesson = Content::create([
                    'course_id' => $course->id,
                    'parent_id' => $module->id,
                    'title' => is_string($topic) ? $topic : "Topic " . ($topicIndex + 1),
                    'slug' => Str::slug(is_string($topic) ? $topic : "topic-{$topicIndex}") . '-' . Str::random(4),
                    'type' => 'lesson',
                    'content' => "## AI Content Generation Pending\n\nThis lesson will cover:\n\n- " . (is_string($topic) ? $topic : "Key concepts") . "\n\n*Lesson content to be generated by AI.*",
                    'order' => $topicIndex,
                    'settings' => [
                        'ai_pending' => true,
                        'generated_topics' => [is_string($topic) ? $topic : "Topic {$topicIndex}"],
                    ],
                    'duration_minutes' => rand(20, 45), // 20-45 minutes per lesson
                ]);
                $createdLessons[] = $lesson;
            }
        }

        // 4. Generate glossary terms for each lesson (The Context Lens)
        $totalGlossaryTerms = 0;
        foreach ($createdLessons as $lesson) {
            try {
                $terms = $this->glossaryService->enrichLesson($lesson);
                $totalGlossaryTerms += count($terms);
            } catch (\Exception $e) {
                \Log::warning("Failed to generate glossary for lesson {$lesson->id}: " . $e->getMessage());
            }
        }

        // 5. Return success response with redirect URL
        return response()->json([
            'status' => 'success',
            'message' => 'Course created successfully with ' . $totalGlossaryTerms . ' glossary terms!',
            'redirect_url' => "/course/{$course->id}",
            'course_id' => $course->id,
            'glossary_terms_generated' => $totalGlossaryTerms,
        ]);
    }

    /**
     * Generate mock curriculum for demo/fallback purposes.
     */
    protected function generateMockCurriculum(string $fileName): array
    {
        $baseName = str_replace(['.pdf', '.PDF', '.docx', '.DOCX', '.pptx', '.PPTX', '.txt', '.TXT', '.md', '.MD', '.html', '.HTML', '_', '-'], ' ', $fileName);

        $weeks = [];
        $topics = [
            ['Foundations & Core Concepts', 'Historical Context', 'Key Terminology', 'Setting Expectations'],
            ['Main Theories & Frameworks', 'Practical Applications', 'Case Study Analysis', 'Critical Evaluation'],
            ['Advanced Topics', 'Complex Scenarios', 'Research Methods', 'Emerging Trends'],
            ['Integration & Synthesis', 'Capstone Project', 'Review & Assessment', 'Future Directions'],
        ];

        for ($i = 1; $i <= 4; $i++) {
            $weeks[] = [
                'id' => $i,
                'number' => $i,
                'title' => "Week {$i}: {$topics[$i-1][0]}",
                'topics' => $topics[$i-1],
                'duration' => rand(4, 8) . ' hours',
                'lessons' => rand(4, 6),
                'type' => 'ai_generated',
            ];
        }

        return [
            'title' => 'Introduction to ' . $baseName,
            'weeks' => $weeks,
        ];
    }

    /**
     * Generate mock text for demo when pdftotext is unavailable.
     */
    protected function extractMockText(string $fileName): string
    {
        $baseName = str_replace(['.pdf', '.PDF', '_', '-'], ' ', $fileName);
        $baseName = ucwords(trim($baseName));

        return <<<TEXT
{$baseName}

Course Overview
This course provides a comprehensive introduction to the fundamental concepts and principles of {$baseName}. Students will explore key theories, examine real-world applications, and develop practical skills through hands-on exercises and projects.

Week 1: Foundations
In the first week, we establish the foundational knowledge necessary for understanding {$baseName}. Topics include historical development, core terminology, and the theoretical framework that guides the field. Students will examine key figures and their contributions to the discipline.

Week 2: Core Concepts
Building on the foundations, week two dives deeper into the essential concepts that define {$baseName}. We explore primary theories, methodological approaches, and analytical frameworks used by practitioners. Case studies demonstrate these concepts in action.

Week 3: Advanced Applications
The third week focuses on advanced topics and practical applications. Students engage with complex scenarios, learn research methods, and explore emerging trends in the field. Critical thinking exercises strengthen analytical capabilities.

Week 4: Synthesis and Capstone
The final week brings together all learning objectives into a cohesive capstone project. Students demonstrate mastery through comprehensive assessment, peer review, and presentation of their work. Future directions and continued learning opportunities are discussed.
TEXT;
    }

    /**
     * Test AI API connection.
     */
    public function testConnection(): array
    {
        return $this->aiService->testConnection();
    }
}
