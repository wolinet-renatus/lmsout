<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseTopic;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OutCourse3CurriculumSeeder extends Seeder
{
    /**
     * Upgrade Course #3 ("Mastering UI/UX Product Design & Figma Design Systems")
     * as a flagship Online Modular Course with:
     * - Module 1: FREE Introduction Module (open to all enrolled learners)
     * - Modules 2–4: Mixture of Paid-per-Module (with Free Preview Sub-Topics) & Free Open Workshop Module
     * - Full coverage of all 8 SCLMS / Moodle-backed activity types:
     *   Sub-Topic (Rich), Sub-Topic Video (HLS), Interactive (H5P Flashcards),
     *   Self-Assessment Quiz, Practical Activity (Rubric), Discussion Forum,
     *   Data Table & Collaborative Board, and Practical Skills Checklist.
     */
    public function run(): void
    {
        $course = Course::where('title', 'like', '%Mastering UI/UX Product Design%')->orderBy('id')->first()
            ?? Course::find(3);

        if (! $course) {
            return;
        }

        DB::transaction(function () use ($course) {
            // Ensure course is configured as an Online Modular Paid course (with free intro + pay-per-module)
            $course->update([
                'title' => 'Mastering UI/UX Product Design & Figma Design Systems',
                'course_type' => 'academic',
                'delivery_mode' => 'online',
                'pricing_model' => 'paid',
                'regular_price' => 80000,
                'sale_price' => 65000,
                'price_currency' => 'TZS',
                'duration_label' => '4 Weeks • Online Modular Short Course',
                'description' => '<p><strong>Master modern UI/UX product design and scalable Figma Design Systems from research to developer handoff.</strong></p>'
                    . '<p>Start immediately with <strong>Module 1 (Free Introduction)</strong> and unlock individual paid modules as you progress — or enroll in the full bundle. Every module combines rich sub-topics, adaptive HLS video walkthroughs, interactive H5P flashcards, editable data tables &amp; collaborative boards, peer discussion forums, hands-on rubric assignments, skills checklists, and self-assessment quizzes.</p>',
                'objectives' => json_encode([
                    'Conduct user research, empathy mapping, and information architecture before designing interfaces',
                    'Engineer responsive Figma components using Auto Layout, Constraints, and multi-brand Design Tokens',
                    'Prototype interactive user flows with Smart Animate and run 5-user moderated usability tests',
                    'Deliver production-ready Figma Dev Mode specifications, accessibility checks, and design system governance',
                ]),
                'status' => 'published',
            ]);

            // Clear previous topics on re-seed to remain 100% idempotent
            foreach ($course->topics()->get() as $oldTopic) {
                $oldTopic->lessons()->delete();
                foreach ($oldTopic->quizzes()->get() as $oldQuiz) {
                    $oldQuiz->questions()->delete();
                    $oldQuiz->delete();
                }
                $oldTopic->assignments()->delete();
                $oldTopic->delete();
            }

            foreach ($this->buildModules() as $idx => $mod) {
                $topic = CourseTopic::create([
                    'course_id' => $course->id,
                    'title' => $mod['title'],
                    'description' => $mod['description'],
                    'is_free' => (bool) $mod['is_free'],
                    'price' => (float) $mod['price'],
                    'completion_rule' => 'all_items',
                    'xp_points' => $mod['xp_points'] ?? 40,
                    'order' => $idx + 1,
                ]);

                $order = 1;
                foreach ($mod['lessons'] as $l) {
                    $lessonType = $l['lesson_type'] ?? 'rich_page';
                    $isVideo = $lessonType === 'video';
                    Lesson::create([
                        'course_topic_id' => $topic->id,
                        'title' => $l['title'],
                        'lesson_type' => $lessonType,
                        'description' => $l['description'] ?? '',
                        'content_text' => $l['content_text'] ?? '',
                        'interactive_config' => $l['interactive_config'] ?? null,
                        'video_type' => $isVideo ? 'rustfs' : $lessonType,
                        'video_path' => $isVideo ? ($l['video_path'] ?? 'courses/videos/sovereign/lmsout-overview.mp4') : null,
                        'storage_disk' => 'rustfs_media',
                        'hls_status' => $isVideo ? 'ready' : null,
                        'duration' => (string) ($l['duration'] ?? 15),
                        'completion_rule' => $lessonType === 'interactive' ? 'min_score' : 'view',
                        'xp_points' => $l['xp_points'] ?? 10,
                        'is_preview' => (bool) ($l['is_preview'] ?? false),
                        'is_free' => (bool) ($l['is_free'] ?? $mod['is_free']),
                        'order' => $order++,
                    ]);
                }

                if (! empty($mod['assignment'])) {
                    $a = $mod['assignment'];
                    Assignment::create([
                        'course_topic_id' => $topic->id,
                        'title' => $a['title'],
                        'description' => $a['description'],
                        'instructions' => $a['instructions'],
                        'accepted_submission_types' => ['file', 'text', 'url'],
                        'rubric' => $a['rubric'] ?? null,
                        'max_score' => $a['max_score'] ?? 100,
                        'completion_rule' => 'submit',
                        'xp_points' => 30,
                        'order' => $order++,
                    ]);
                }

                if (! empty($mod['quiz'])) {
                    $q = $mod['quiz'];
                    $quiz = Quiz::create([
                        'course_topic_id' => $topic->id,
                        'title' => $q['title'],
                        'description' => $q['description'],
                        'passing_score' => $q['passing_score'] ?? 60,
                        'time_limit' => $q['time_limit'] ?? 15,
                        'shuffle_questions' => true,
                        'max_attempts' => 3,
                        'completion_rule' => 'pass_grade',
                        'xp_points' => 25,
                        'order' => $order++,
                    ]);

                    foreach ($q['questions'] as $qIdx => $item) {
                        QuizQuestion::create([
                            'quiz_id' => $quiz->id,
                            'question' => $item['question'],
                            'type' => $item['type'] ?? 'multiple-choice',
                            'options' => $item['options'] ?? [],
                            'correct_answer' => (int) ($item['correct_answer'] ?? 0),
                            'explanation' => $item['explanation'] ?? null,
                            'marks' => (int) ($item['marks'] ?? 1),
                            'order' => $qIdx + 1,
                        ]);
                    }
                }
            }
        });
    }

    private function buildModules(): array
    {
        return [
            // MODULE 1: FREE INTRODUCTION MODULE
            [
                'title' => 'Module 1: Introduction to UI/UX Product Design & User Research (Free Intro)',
                'description' => "Free Introduction Module — open to all learners.\nLearning Outcomes:\n1. Differentiate UI craft from UX architecture and product strategy.\n2. Conduct rapid user interviews, empathy mapping, and onboarding user flows.\n3. Apply WCAG AA contrast and 8pt spatial grids in Figma.",
                'is_free' => true,
                'price' => 0,
                'xp_points' => 50,
                'lessons' => [
                    [
                        'title' => 'Sub-Topic 1.1: UX Thinking, Empathy Maps & Information Architecture',
                        'lesson_type' => 'rich_page',
                        'is_preview' => true,
                        'is_free' => true,
                        'duration' => 18,
                        'description' => 'Product-design thinking, user personas, and task-flow mapping before opening Figma.',
                        'content_text' => '<h4>Learning Outcomes</h4><ul><li>Define clear user goals and pain points before visual styling.</li><li>Map end-to-end task flows and information architecture hierarchies.</li></ul>'
                            . '<h4>Desirability, Viability &amp; Feasibility</h4><p>Great digital products balance <strong>desirability</strong> (human needs), <strong>viability</strong> (business sustainability), and <strong>feasibility</strong> (engineering reality). Start every feature with a simple 5-step user flow before creating high-fidelity screens.</p>',
                    ],
                    [
                        'title' => 'Sub-Topic 1.2: Video Walkthrough — Visual Hierarchy, 8pt Grids & Figma Tour',
                        'lesson_type' => 'video',
                        'is_preview' => true,
                        'is_free' => true,
                        'duration' => 12,
                        'description' => 'Adaptive HLS video walkthrough of Figma frames, 8pt spacing rhythm, and WCAG AA contrast.',
                    ],
                    [
                        'title' => 'Interactive Game 1.1: UI/UX Principles & Accessibility Flashcards',
                        'lesson_type' => 'interactive',
                        'is_free' => true,
                        'duration' => 10,
                        'description' => 'Flip each H5P flashcard to verify your recall of WCAG contrast, 8pt grids, and UX research.',
                        'interactive_config' => [
                            'activity_type' => 'flashcards',
                            'cards' => [
                                ['front' => 'What is the minimum WCAG AA contrast ratio for normal body text?', 'back' => '4.5:1 (and 3:1 for large headings & UI controls).'],
                                ['front' => 'Why do product teams build layouts on an 8pt spatial grid?', 'back' => '8px increments scale cleanly across 1x, 2x, and 3x screens and keep spacing consistent.'],
                                ['front' => 'What is the difference between UI and UX?', 'back' => 'UX covers the full user journey, flows, and usability; UI focuses on visual hierarchy, typography, color, and interactive controls.'],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Module 1 Discussion Forum: Critique an Everyday Mobile App',
                        'lesson_type' => 'forum',
                        'is_free' => true,
                        'duration' => 10,
                        'description' => 'Share one mobile app you use daily and identify one UX friction point you would redesign.',
                        'interactive_config' => [
                            'activity_type' => 'forum',
                            'prompt' => 'Pick one app you used this week (banking, e-learning, transport, or e-commerce). Describe one clear UX delight and one friction point you would improve first.',
                        ],
                    ],
                ],
                'assignment' => [
                    'title' => 'Practical Activity 1.1: Empathy Map & 5-Step Onboarding User Flow',
                    'description' => 'Create a 1-page empathy map and 5-step onboarding flow for a student mobile app.',
                    'instructions' => 'Upload a PDF or share your Figma frame link showing the user persona, 4 empathy quadrants (Says, Thinks, Does, Feels), and a 5-step onboarding task flow.',
                    'max_score' => 100,
                    'rubric' => [
                        ['criterion' => 'User Empathy Depth', 'points' => 40, 'description' => 'Realistic persona with clear user goals and pain points.'],
                        ['criterion' => 'Clarity of 5-Step User Flow', 'points' => 60, 'description' => 'Logical screens, decision branches, and error states.'],
                    ],
                ],
                'quiz' => [
                    'title' => 'Module 1 Self-Assessment Quiz (Section A)',
                    'description' => 'Verify your foundation in UX research, WCAG AA accessibility, and 8pt grids.',
                    'passing_score' => 60,
                    'time_limit' => 12,
                    'questions' => [
                        [
                            'question' => 'What is the minimum WCAG 2.1 Level AA contrast ratio required for standard body text?',
                            'type' => 'multiple-choice',
                            'options' => ['2.0:1', '3.0:1', '4.5:1', '7.0:1'],
                            'correct_answer' => 2,
                            'explanation' => 'WCAG 2.1 AA requires at least 4.5:1 contrast for normal body text.',
                        ],
                        [
                            'question' => 'You should always finalize brand colors and drop shadows before mapping the user task flow.',
                            'type' => 'true-false',
                            'options' => ['True', 'False'],
                            'correct_answer' => 1,
                            'explanation' => 'False. Information architecture and user flows come first so visual styling supports real user tasks.',
                        ],
                    ],
                ],
            ],

            // MODULE 2: PAID MODULE (TZS 35,000) WITH FREE PREVIEW SUB-TOPIC
            [
                'title' => 'Module 2: Figma Auto Layout, Design Tokens & Component Systems',
                'description' => "Paid Module (TZS 35,000) — includes Sub-Topic 2.1 as a Free Preview.\nBuild responsive Auto Layout components, semantic Figma Variables, and scalable multi-state component sets.",
                'is_free' => false,
                'price' => 35000,
                'xp_points' => 60,
                'lessons' => [
                    [
                        'title' => 'Sub-Topic 2.1: Auto Layout (Hug, Fill, Fixed) & Responsive Frames (Free Preview)',
                        'lesson_type' => 'rich_page',
                        'is_preview' => true,
                        'is_free' => true,
                        'duration' => 22,
                        'description' => 'Free preview lesson on mastering Hug Contents, Fill Container, and nested responsive frames.',
                        'content_text' => '<h4>Responsive Component Engineering</h4><p>Combine <strong>Fill Container</strong> on child labels/inputs with <strong>Hug Contents</strong> on parent cards so components adapt automatically from 375px mobile screens to 1440px desktop dashboards without manual resizing.</p>',
                    ],
                    [
                        'title' => 'Sub-Topic 2.2: Video Lab — Multi-Brand Figma Variables & Component Variants',
                        'lesson_type' => 'video',
                        'is_preview' => false,
                        'is_free' => false,
                        'duration' => 20,
                        'description' => 'Step-by-step HLS video building Primitive -> Semantic tokens and Light/Dark variable modes.',
                    ],
                    [
                        'title' => 'Interactive Data Table 2.1: Design Token Naming Matrix (Primitive vs Semantic)',
                        'lesson_type' => 'table',
                        'is_free' => false,
                        'duration' => 15,
                        'description' => 'Editable token reference table — add your own semantic surface, border, and status tokens.',
                        'interactive_config' => [
                            'activity_type' => 'table',
                            'columns' => ['Semantic Token', 'Light Mode Primitive', 'Dark Mode Primitive', 'UI Usage'],
                            'rows' => [
                                ['surface/canvas', 'neutral/50 (#F8FAFC)', 'neutral/950 (#020617)', 'App page background'],
                                ['surface/card', 'white (#FFFFFF)', 'neutral/900 (#0F172A)', 'Course & dashboard cards'],
                                ['brand/primary', 'royal/600 (#013BA6)', 'sky/400 (#38BDF8)', 'Primary CTA buttons & active states'],
                                ['status/danger', 'red/600 (#DC2626)', 'red/400 (#F87171)', 'Validation & destructive alerts'],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Self-Assessment Section B: Figma Component Architecture Checklist',
                        'lesson_type' => 'checklist',
                        'is_free' => false,
                        'duration' => 10,
                        'description' => 'Verify every responsive component rule before publishing your library.',
                        'interactive_config' => [
                            'activity_type' => 'checklist',
                            'items' => [
                                'All buttons, badges, and cards use Auto Layout (zero fixed text-box clipping)',
                                'Semantic variables mapped cleanly for Light and Dark modes',
                                'Interactive states defined: Default, Hover, Focus, Disabled, Loading',
                                'Component properties exposed for icon visibility and label text overrides',
                            ],
                        ],
                    ],
                ],
                'assignment' => [
                    'title' => 'Practical Activity 2.1: Reusable Button, Input & Course Card Component Set',
                    'description' => 'Design a tokenized Figma component set with variants and responsive Auto Layout.',
                    'instructions' => 'Submit a Figma link (view access) containing: (1) Color & Spacing Variables table, (2) Button component with Primary/Secondary/Disabled variants, and (3) Responsive Course Card that reflows cleanly from 320px to 600px.',
                    'max_score' => 100,
                    'rubric' => [
                        ['criterion' => 'Auto Layout Responsiveness', 'points' => 40, 'description' => 'Cards and controls resize cleanly with Hug/Fill rules.'],
                        ['criterion' => 'Semantic Token Governance', 'points' => 35, 'description' => 'Variables structured cleanly without hardcoded hex values.'],
                        ['criterion' => 'Variant & State Coverage', 'points' => 25, 'description' => 'Complete hover, focus, and disabled states.'],
                    ],
                ],
                'quiz' => [
                    'title' => 'Module 2 Self-Assessment Quiz: Auto Layout & Design Tokens',
                    'description' => 'Test your mastery of two-tier design tokens and Figma Auto Layout sizing modes.',
                    'passing_score' => 70,
                    'time_limit' => 15,
                    'questions' => [
                        [
                            'question' => 'Why should UI components bind to semantic tokens (e.g., surface/card) rather than raw primitive hex values?',
                            'type' => 'multiple-choice',
                            'options' => [
                                'Semantic tokens let teams switch themes (Light/Dark or rebrand) without editing every component manually',
                                'Semantic tokens reduce image file sizes',
                                'Figma does not support hex codes',
                                'Semantic tokens disable Auto Layout',
                            ],
                            'correct_answer' => 0,
                            'explanation' => 'Decoupling semantic intent from raw color palettes makes theming and maintenance instant across large systems.',
                        ],
                        [
                            'question' => 'Which Auto Layout resizing setting makes a text field stretch automatically to match its parent container width?',
                            'type' => 'multiple-choice',
                            'options' => ['Fixed width', 'Hug contents', 'Fill container', 'Clip content'],
                            'correct_answer' => 2,
                            'explanation' => 'Fill container instructs a child element to expand or shrink to fill the parent Auto Layout frame.',
                        ],
                    ],
                ],
            ],

            // MODULE 3: FREE OPEN WORKSHOP MODULE
            [
                'title' => 'Module 3: Interactive Prototyping & Usability Testing Workshop (Free Module)',
                'description' => "Free Open Workshop Module — wire Smart Animate micro-interactions, run 5-user usability tests, and synthesize findings on a collaborative board.",
                'is_free' => true,
                'price' => 0,
                'xp_points' => 50,
                'lessons' => [
                    [
                        'title' => 'Sub-Topic 3.1: Smart Animate, Interactive Flows & Usability Test Scripts',
                        'lesson_type' => 'rich_page',
                        'is_preview' => true,
                        'is_free' => true,
                        'duration' => 20,
                        'description' => 'Designing realistic prototypes and writing unbiased task-based usability scripts.',
                        'content_text' => '<h4>Testing Behavior, Not Opinions</h4><p>Instead of asking users "Do you like this button?", give them a realistic scenario (e.g., "Enroll in Module 2 and find your receipt") and observe where they hesitate. Testing with just <strong>5 representative users</strong> uncovers roughly 85% of major usability bottlenecks.</p>',
                    ],
                    [
                        'title' => 'Interactive Game 3.1: Nielsen Usability Heuristics Flashcards',
                        'lesson_type' => 'interactive',
                        'is_free' => true,
                        'duration' => 10,
                        'description' => 'Match classic usability heuristics to real interface improvements.',
                        'interactive_config' => [
                            'activity_type' => 'flashcards',
                            'cards' => [
                                ['front' => 'Visibility of System Status', 'back' => 'Always inform users what is happening (e.g., upload progress bar, saved badge, loading spinner).'],
                                ['front' => 'Error Prevention', 'back' => 'Disable invalid actions or ask for confirmation before irreversible deletes rather than only showing error messages afterward.'],
                                ['front' => 'Recognition Rather Than Recall', 'back' => 'Keep visible labels, recent options, and clear icons so users do not have to memorize codes or hidden steps.'],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Collaborative Board 3.1: Usability Test Synthesis (Keep / Fix Now / Test Next)',
                        'lesson_type' => 'board',
                        'is_free' => true,
                        'duration' => 15,
                        'description' => 'Organize real usability test observations into prioritized engineering and design actions.',
                        'interactive_config' => [
                            'activity_type' => 'board',
                            'prompt' => 'Sort your 5-user usability test findings into Keep, Fix Now, and Test Next.',
                            'columns' => ['Keep (Worked Well)', 'Fix Now (High Friction)', 'Test Next (Iteration)'],
                            'notes' => [
                                ['column' => 'Keep (Worked Well)', 'text' => '5/5 learners found the free Module 1 preview immediately'],
                                ['column' => 'Fix Now (High Friction)', 'text' => '3/5 users missed the secondary filter button on mobile'],
                                ['column' => 'Test Next (Iteration)', 'text' => 'Sticky bottom CTA bar on small mobile viewports'],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Module 3 Discussion Forum: Biggest Usability Surprise',
                        'lesson_type' => 'forum',
                        'is_free' => true,
                        'duration' => 10,
                        'description' => 'Share a moment when a real user interacted with a design differently than you expected.',
                        'interactive_config' => [
                            'activity_type' => 'forum',
                            'prompt' => 'Describe one assumption you had about a screen layout that changed after watching a real user try to complete a task.',
                        ],
                    ],
                ],
            ],

            // MODULE 4: PAID CAPSTONE & DEVELOPER HANDOFF MODULE (TZS 45,000) WITH FREE PREVIEW TOPIC
            [
                'title' => 'Module 4: Figma Dev Mode, Design System Governance & Capstone Handoff',
                'description' => "Paid Capstone Module (TZS 45,000) — includes Sub-Topic 4.1 as a Free Preview.\nPrepare spotless developer handoff specs, accessibility audits, and your portfolio capstone design system.",
                'is_free' => false,
                'price' => 45000,
                'xp_points' => 70,
                'lessons' => [
                    [
                        'title' => 'Sub-Topic 4.1: Figma Dev Mode, Redlines & Clean Asset Exports (Free Preview)',
                        'lesson_type' => 'rich_page',
                        'is_preview' => true,
                        'is_free' => true,
                        'duration' => 18,
                        'description' => 'Free preview guide to marking frames Ready for Dev, naming layers cleanly, and exporting SVGs.',
                        'content_text' => '<h4>Engineering-Friendly Handoff</h4><ul><li>Mark finalized flows <strong>Ready for Dev</strong> so engineers never build from exploratory scratch frames.</li><li>Annotate responsive breakpoints, empty states, loading skeletons, and error messages explicitly.</li><li>Export icons as clean 24&times;24 outlined SVGs and photos as optimized WebP/AVIF.</li></ul>',
                    ],
                    [
                        'title' => 'Sub-Topic 4.2: Video Walkthrough — Auditing a Design System Before Release',
                        'lesson_type' => 'video',
                        'is_preview' => false,
                        'is_free' => false,
                        'duration' => 16,
                        'description' => 'HLS video walkthrough of a live design-to-code handoff review with frontend engineers.',
                    ],
                    [
                        'title' => 'Final Handoff Skills Checklist: Production-Ready Design System',
                        'lesson_type' => 'checklist',
                        'is_free' => false,
                        'duration' => 10,
                        'description' => 'Complete every quality gate before submitting your final capstone.',
                        'interactive_config' => [
                            'activity_type' => 'checklist',
                            'items' => [
                                'All text & interactive controls pass WCAG AA contrast verification',
                                'Every screen includes Empty, Loading, and Error state specs',
                                'All finalized frames marked Ready for Dev with clean layer naming',
                                'Clickable 5-screen prototype tested with at least 3 users',
                            ],
                        ],
                    ],
                ],
                'assignment' => [
                    'title' => 'Capstone Practical 4.1: End-to-End 5-Screen Product & Design System Handoff',
                    'description' => 'Deliver a complete 5-screen responsive Figma prototype backed by tokens, components, usability notes, and Dev Mode annotations.',
                    'instructions' => 'Submit your public Figma file URL (view access) plus a concise PDF summarizing: (1) Design token architecture, (2) 3 usability fixes from testing, and (3) Developer handoff checklist.',
                    'max_score' => 100,
                    'rubric' => [
                        ['criterion' => 'Design System Quality & Tokens', 'points' => 35, 'description' => 'Reusable components, Auto Layout, and semantic variables.'],
                        ['criterion' => 'Interactive Prototype & Usability Fixes', 'points' => 35, 'description' => 'Smooth user flows validated with concrete user feedback.'],
                        ['criterion' => 'Developer Handoff Clarity', 'points' => 30, 'description' => 'Clean Dev Mode specs, states, and WCAG AA accessibility.'],
                    ],
                ],
                'quiz' => [
                    'title' => 'Module 4 Final Competency Quiz: Dev Mode & System Governance',
                    'description' => 'Final mastery check covering developer handoff, empty/error states, and design governance.',
                    'passing_score' => 70,
                    'time_limit' => 15,
                    'questions' => [
                        [
                            'question' => 'Which additional UI states should always accompany a "happy path" screen during developer handoff?',
                            'type' => 'multiple-choice',
                            'options' => [
                                'Empty state, loading state, and error state',
                                'Only the desktop hero banner',
                                'Unlabeled wireframe drafts',
                                'Print-only grayscale versions',
                            ],
                            'correct_answer' => 0,
                            'explanation' => 'Engineers must handle empty data, slow network loading, and API errors — specifying them prevents broken UX.',
                        ],
                        [
                            'question' => 'Marking finalized Figma sections as "Ready for Dev" helps engineers distinguish approved specs from work-in-progress explorations.',
                            'type' => 'true-false',
                            'options' => ['True', 'False'],
                            'correct_answer' => 0,
                            'explanation' => 'True. Ready-for-Dev markers eliminate guesswork and prevent engineers from building outdated frames.',
                        ],
                    ],
                ],
            ],
        ];
    }
}
