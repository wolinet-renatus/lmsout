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
     * from generic placeholder modules to an authentic OUT/IEMT Module -> Sub-Topic structure.
     */
    public function run(): void
    {
        $course = Course::find(3);
        if (!$course) {
            return;
        }

        DB::transaction(function () use ($course) {
            // Remove existing generic placeholder topics/lessons/quizzes/assignments on Course #3
            foreach ($course->topics()->get() as $oldTopic) {
                $oldTopic->lessons()->delete();
                foreach ($oldTopic->quizzes()->get() as $oldQuiz) {
                    $oldQuiz->questions()->delete();
                    $oldQuiz->delete();
                }
                $oldTopic->assignments()->delete();
                $oldTopic->delete();
            }

            // Module 1
            $m1 = CourseTopic::create([
                'course_id' => $course->id,
                'title' => 'Module 1: UI/UX Product Design Foundations & User Research',
                'description' => "Learning Outcomes:\n1. Differentiate user interface (UI) craft from user experience (UX) architecture.\n2. Conduct rapid stakeholder interviews, empathy mapping, and user-flow diagrams.\n3. Apply visual hierarchy, contrast, and 8pt spacing grids to digital products.",
                'is_free' => true,
                'price' => 0,
                'order' => 1,
                'xp_points' => 30,
            ]);

            Lesson::create([
                'course_topic_id' => $m1->id,
                'title' => 'Sub-Topic 1.1: UX Thinking, Empathy Maps & Information Architecture',
                'lesson_type' => 'rich_page',
                'description' => 'Core product-design thinking, user personas, and task-flow mapping.',
                'content_text' => '<h4>Learning Outcomes</h4><ul><li>Define UX research goals before opening Figma.</li><li>Map user journeys, friction points, and information architecture trees.</li></ul><h4>Core Concepts</h4><p>Great digital products balance <strong>desirability</strong> (human needs), <strong>viability</strong> (business goals), and <strong>feasibility</strong> (engineering constraints). Always start with a task flow before visual styling.</p>',
                'video_type' => 'rich_page',
                'duration' => '18',
                'completion_rule' => 'view',
                'xp_points' => 10,
                'is_preview' => true,
                'is_free' => true,
                'order' => 1,
            ]);

            Lesson::create([
                'course_topic_id' => $m1->id,
                'title' => 'Sub-Topic 1.2: Typography, Color Contrast & 8pt Spatial Grids',
                'lesson_type' => 'rich_page',
                'description' => 'WCAG AA contrast rules, modular type scales, and responsive grid systems.',
                'content_text' => '<h4>Visual Hierarchy & Accessibility</h4><ul><li>Use an <strong>8px baseline grid</strong> for consistent padding, gaps, and card rhythm.</li><li>Maintain at least <strong>4.5:1 contrast</strong> for body text (WCAG AA) and 3:1 for large headings/UI controls.</li></ul>',
                'video_type' => 'rich_page',
                'duration' => '20',
                'completion_rule' => 'view',
                'xp_points' => 10,
                'is_preview' => false,
                'is_free' => true,
                'order' => 2,
            ]);

            Assignment::create([
                'course_topic_id' => $m1->id,
                'title' => 'Practical Activity 1.1: Draft an Empathy Map & Onboarding User Flow',
                'description' => 'Create a 1-page empathy map and 5-step onboarding flow for a mobile banking or e-learning app.',
                'instructions' => 'Export your flow as PDF or share your Figma frame link with clear annotations for each decision branch.',
                'max_score' => 100,
                'completion_rule' => 'manual',
                'xp_points' => 20,
                'order' => 3,
            ]);

            $q1 = Quiz::create([
                'course_topic_id' => $m1->id,
                'title' => 'Module 1 Self-Assessment Quiz (Section A)',
                'description' => 'Check your understanding of UX research, WCAG contrast, and 8pt grids.',
                'passing_score' => 60,
                'time_limit' => 10,
                'xp_points' => 15,
                'order' => 4,
            ]);

            QuizQuestion::create([
                'quiz_id' => $q1->id,
                'question' => 'What is the minimum WCAG AA contrast ratio required for standard body text?',
                'type' => 'mcq',
                'options' => json_encode(['2.0:1', '3.0:1', '4.5:1', '7.0:1']),
                'correct_answer' => 2,
                'explanation' => 'WCAG 2.1 Level AA requires a minimum 4.5:1 contrast ratio for normal body text.',
                'marks' => 1,
                'order' => 1,
            ]);

            QuizQuestion::create([
                'quiz_id' => $q1->id,
                'question' => 'Why do product teams use an 8pt spatial grid?',
                'type' => 'mcq',
                'options' => json_encode([
                    'It enforces consistent spacing and scales cleanly across 1x, 2x, and 3x screens',
                    'It limits designs to 8 colors',
                    'It disables responsive breakpoints',
                    'It replaces typography',
                ]),
                'correct_answer' => 0,
                'explanation' => '8px increments divide cleanly across standard screen densities and keep spacing predictable.',
                'marks' => 1,
                'order' => 2,
            ]);

            // Module 2
            $m2 = CourseTopic::create([
                'course_id' => $course->id,
                'title' => 'Module 2: Figma Design Systems, Tokens & Auto Layout',
                'description' => "Learning Outcomes:\n1. Build responsive components using Figma Auto Layout and Constraints.\n2. Structure semantic design tokens (color, typography, radius, elevation) with Figma Variables.\n3. Publish reusable component variants for buttons, inputs, cards, and modals.",
                'is_free' => true,
                'price' => 0,
                'order' => 2,
                'xp_points' => 40,
            ]);

            Lesson::create([
                'course_topic_id' => $m2->id,
                'title' => 'Sub-Topic 2.1: Auto Layout, Constraints & Responsive Frames',
                'lesson_type' => 'rich_page',
                'description' => 'Mastering Hug, Fill, Fixed sizing and nested Auto Layout containers.',
                'content_text' => '<h4>Responsive Component Engineering</h4><p>Combine <strong>Fill Container</strong> on child text/inputs with <strong>Hug Contents</strong> on parent cards so components adapt gracefully from 375px mobile to 1440px desktop viewports.</p>',
                'video_type' => 'rich_page',
                'duration' => '25',
                'completion_rule' => 'view',
                'xp_points' => 15,
                'is_preview' => false,
                'is_free' => true,
                'order' => 1,
            ]);

            Lesson::create([
                'course_topic_id' => $m2->id,
                'title' => 'Sub-Topic 2.2: Design Tokens, Figma Variables & Component Variants',
                'lesson_type' => 'rich_page',
                'description' => 'Organizing primitive vs semantic tokens for Light/Dark modes and multi-brand themes.',
                'content_text' => '<h4>Two-Tier Token Architecture</h4><ul><li><strong>Primitives:</strong> Raw palette values (e.g., <code>blue-600</code>).</li><li><strong>Semantic Tokens:</strong> Intent-driven aliases (e.g., <code>surface-primary</code>, <code>text-danger</code>).</li></ul>',
                'video_type' => 'rich_page',
                'duration' => '25',
                'completion_rule' => 'view',
                'xp_points' => 15,
                'is_preview' => false,
                'is_free' => true,
                'order' => 2,
            ]);

            Lesson::create([
                'course_topic_id' => $m2->id,
                'title' => 'Key Terms & Module 2 Summary: Design Systems Glossary',
                'lesson_type' => 'rich_page',
                'description' => 'Essential vocabulary for Figma design systems and token governance.',
                'content_text' => '<h4>Key Terms and Definitions</h4><ul><li><strong>Design Token:</strong> A named variable storing a visual design attribute such as color, spacing, or font size.</li><li><strong>Component Variant:</strong> A grouped state or style variation (e.g., Primary, Disabled, Hover) inside a single component set.</li><li><strong>Auto Layout:</strong> Figma\'s flexbox-like layout engine for dynamic resizing.</li></ul>',
                'video_type' => 'rich_page',
                'duration' => '10',
                'completion_rule' => 'view',
                'xp_points' => 5,
                'is_preview' => false,
                'is_free' => true,
                'order' => 3,
            ]);

            // Module 3
            $m3 = CourseTopic::create([
                'course_id' => $course->id,
                'title' => 'Module 3: Interactive Prototyping, Usability Testing & Developer Handoff',
                'description' => "Learning Outcomes:\n1. Wire clickable micro-interactions and smart-animate transitions.\n2. Run 5-user moderated usability tests and synthesize findings.\n3. Prepare clean Dev Mode specs, redlines, and exportable SVG/image assets.",
                'is_free' => true,
                'price' => 0,
                'order' => 3,
                'xp_points' => 40,
            ]);

            Lesson::create([
                'course_topic_id' => $m3->id,
                'title' => 'Sub-Topic 3.1: Smart Animate, Interactive Flows & Usability Testing',
                'lesson_type' => 'rich_page',
                'description' => 'Connecting interactive prototypes and running structured usability test scripts.',
                'content_text' => '<h4>From Prototype to Validated Product</h4><p>Focus usability tests on real task completion rather than asking users if they "like" the colors. Measure task success rate, time-on-task, and confusion points.</p>',
                'video_type' => 'rich_page',
                'duration' => '22',
                'completion_rule' => 'view',
                'xp_points' => 15,
                'is_preview' => false,
                'is_free' => true,
                'order' => 1,
            ]);

            Lesson::create([
                'course_topic_id' => $m3->id,
                'title' => 'Self-Assessment Section B: Practical UI/UX Skills Checklist',
                'lesson_type' => 'workspace_checklist',
                'description' => 'Verify every hands-on Figma skill before submitting your final capstone.',
                'content_text' => '',
                'interactive_config' => [
                    'kind' => 'checklist',
                    'items' => [
                        ['label' => 'Constructed responsive Auto Layout cards and navigation bars', 'done' => false],
                        ['label' => 'Defined semantic color & typography variables', 'done' => false],
                        ['label' => 'Built interactive prototype with clear user-flow transitions', 'done' => false],
                        ['label' => 'Prepared clean Dev Mode annotations for engineering handoff', 'done' => false],
                    ],
                ],
                'video_type' => 'rich_page',
                'duration' => '10',
                'completion_rule' => 'view',
                'xp_points' => 5,
                'is_preview' => false,
                'is_free' => true,
                'order' => 2,
            ]);

            Assignment::create([
                'course_topic_id' => $m3->id,
                'title' => 'Practical Activity 3.1: Capstone Design System & Handoff Package',
                'description' => 'Deliver a complete 5-screen responsive Figma prototype backed by reusable tokens and components.',
                'instructions' => 'Submit your Figma file link (view access) plus a brief PDF summary of 3 usability improvements you made after testing.',
                'max_score' => 100,
                'completion_rule' => 'manual',
                'xp_points' => 30,
                'order' => 3,
            ]);

            $course->update([
                'objectives' => json_encode([
                    'Design user-centered product flows backed by empathy maps and information architecture',
                    'Build scalable Figma Design Systems with Variables, Tokens, and Auto Layout',
                    'Prototype micro-interactions and conduct structured usability tests',
                    'Deliver clean developer handoff specifications in Figma Dev Mode',
                ]),
            ]);
        });
    }
}
