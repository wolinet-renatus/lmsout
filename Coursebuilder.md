# LMS OUT — Unified Zero-Leak Course Builder & Learning Engine Guide

> **Architecture Principle:** Instructors, administrators, and learners interact exclusively with native **Laravel + Bootstrap** interfaces (`/admin/courses/*`, `/instructor/courses/*`, `/student/courses/*`). **Wolinet AI**, **Sovereign Media Storage (RustFS + Adaptive HLS)**, and **Headless Academic Engine Services (Moodle REST Web Services)** run silently server-side with zero internal domains, tokens, or `pluginfile.php` links leaked to browsers.

---

## 1. System Architecture

```mermaid
flowchart LR
    UI["Course Builder UI<br/>(Stage 1 · Stage 2 · Stage 3)"] -->|"AI & Media Requests"| Ctrl["CourseBuilderController"]
    Ctrl -->|"Stage 1 Prompt Pills"| AI["GeminiService -> WolinetAiService"]
    Ctrl -->|"One-Prompt Create"| Action["GenerateFullCourseAction"]
    Action -->|"Text / PDF / URL Extract"| AI
    Action -->|"Cover + Media Uploads"| Vault["RustFsMediaService / FFmpeg HLS"]
    Action -->|"Save Course Graph"| DB[("LMSOUT Database")]
    Ctrl -->|"Save / Update"| DB
    Action -->|"Dispatch Async"| Jobs["SyncCourseToEngineJob<br/>ProvisionQuizToEngineJob"]
    Ctrl -->|"Dispatch Async"| Jobs
    Jobs -->|"Server-to-Server REST"| Bridge["MoodleBridgeService"]
    Bridge -->|"local_outsso\external\bridge_api"| Engine["Headless Academic Engine<br/>(page, quiz, assign, forum, data, checklist)"]
    Student["Student Course Access UI"] -->|"Native Interactive Players, Rubric & Gradebook"| SC["StudentCourseController"]
    SC -->|"Sync Mastery & Scores"| Bridge
```

### Zero-Leakage & Async Sync Rules
- **Instant Local Save:** Every create/update writes immediately to LMSOUT's primary database (`courses`, `course_topics`, `lessons`, `quizzes`, `quiz_questions`, `assignments`, `lesson_attachments`, `course_faqs`).
- **Silent Engine Sync:** `SyncCourseToEngineJob` and `ProvisionQuizToEngineJob` synchronize structure, questions, completion rules, and enrollment records asynchronously and store `moodle_course_id`, `moodle_cmid`, `moodle_quiz_id`, `engine_sync_status`, and `engine_synced_at` cleanly on the models.
- **Sovereign Media Routing:** Uploaded lesson videos transcode to adaptive HLS (`TranscodeLessonVideoToHlsJob`) on RustFS (`rustfs_media`). Rich-text media uploads (`uploadEditorMedia`) and lesson attachments resolve exclusively through Laravel streaming routes (`/api/video/stream`) or signed storage endpoints—never raw internal hostnames or Moodle `pluginfile.php` URLs.
- **Subtle Builder Status Pill:** When editing an existing course, the Course Builder header displays `Synced with Sovereign Engine ✓` or `Sovereign Engine Ready` (`#sovereignSyncBadge`).

---

## 2. Three-Stage Authoring Workflow (`/admin/courses/{id}/edit` & `/instructor/courses/{id}/edit`)

### Stage 1 — Unified "AI Course Builder (One-Prompt Full Course Draft)"

Located at the top of Step 1 (`Basics`) inside `#unifiedAiCourseBuilderCard` ([course-builder.blade.php](resources/views/instructor/course-builder.blade.php)):

1. **Auto-Prompt Suggestion Engine on Title Input**
   - Typing in `#course-title` triggers a debounced (`550ms`) request to `POST /admin/api/ai/suggest-prompts` (admin) or `POST /instructor/api/ai/suggest-prompts` (instructor), routed to `CourseBuilderController::suggestCoursePrompts()`.
   - Returns **3 tailored clickable Bootstrap pill badges** in `#aiPromptPills`:
     - **4-Week Practical Bootcamp** (`Bootcamp`)
     - **Academic Semester + Labs** (`Academic`)
     - **Self-Paced Certification** (`Certification`)
   - Clicking any pill populates `#aiCoursePrompt` cleanly; if the prompt textarea is empty on initial load/typing, the first suggested prompt is pre-filled automatically.
2. **Unified Multimodal Input**
   - Combines `Course Prompt` (`#aiCoursePrompt`), `Optional Reference Document` (`#aiCourseDoc`: `.txt`, `.md`, `.csv`, `.html`, `.json`, `.pdf`), and `Optional Reference URL` (`#aiCourseRefUrl`: syllabus/paper/web article) inside one clean panel without tool-mode switching.
3. **Compact Inline Controls (`row g-2 align-items-end`)**
   - `Delivery Mode` (`online` default, `face_to_face`, `hybrid`)
   - `Pricing` (`free` default, `paid`)
   - `Price (TZS)` (`0` default, enabled when `paid`)
   - `Save Status` (`draft` default, `published` / `Submit for Approval`)
   - `Auto-generate AI course cover thumbnail (when Wolinet AI key is active)` (`#aiCourseGenerateCover`, checked by default)
4. **Execution Pipeline (`GenerateFullCourseAction`)**
   - **Generate Preview (`aiBuilder`):** Extracts document/URL context via `GenerateFullCourseAction::extractContext()` and calls `GeminiService::draftFullCourse()` so authors can preview modules/lessons/quizzes/assignments/FAQs and click **Apply Draft to Builder** (`applyAiCourseDraft()`) to populate Stages 1, 2, and 3 in place.
   - **Generate Full Course (`aiCreate` -> `GenerateFullCourseAction::execute()`):**
     1. Extracts uploaded PDF/text/CSV/HTML or fetches/OCRs `reference_url` via `WolinetAiService::runOcr()` / `browserFetch()`.
     2. Generates structured full-course JSON (HTML descriptions & comparison tables, interactive H5P flashcard configs, multi-format quizzes with explanations, rubric-equipped assignments, module XP & unlock thresholds, SEO metadata, and FAQs).
     3. Generates a cover thumbnail (`Wolinet Image Pro`, when active) saved to `public` storage and mirrored to `rustfs_media` when RustFS is enabled.
     4. Persists the full course tree in a DB transaction and dispatches `SyncCourseToEngineJob` + `ProvisionQuizToEngineJob`.
5. **Enhanced Course Description Editor**
   - Quill rich-text editor enhanced with **Insert Comparison Table (`rows x cols`)**, **Code Block**, **Upload Media/Audio/File to Sovereign Vault** (`uploadEditorMedia`), and **Generate with AI** (`generateDescription`).

---

### Stage 2 — Native Curriculum, Learning Tools & Rules (`2 Curriculum`)

Every module card in [course-builder.js](public/assets/front/js/instructor/course-builder.js) provides an expanded Bootstrap toolbar and three dedicated native modals:

#### Module Creation Toolbar
| Button | Created Type (`lesson_type` / model) | Native Builder Experience | Background Engine Mapping |
|---|---|---|---|
| **Rich Lesson** | `Lesson` (`rich_page`) | Opens `#richLessonModal` with rich HTML formatting, HTML table builder, code block, Sovereign Vault media upload, and **Draft Content with AI** | `page` module (`completion = 2`) |
| **Video (HLS)** | `Lesson` (`video`, `rustfs` / `url`) | Adaptive HLS video dropzone (transcodes to 360p/480p/720p on RustFS) or sovereign stream URL + study attachments | `page` module + RustFS HLS playback link |
| **Interactive (H5P)** | `Lesson` (`interactive` + `interactive_config`) | Opens `#interactiveActivityModal` for **Flashcards Deck**, **Drag & Drop Matching**, **Interactive Video Checkpoints**, **Branching Scenario**, or Interactive Library picker | `page` / `h5pactivity` + `core_grades_update_grades` |
| **Quiz** | `Quiz` + `QuizQuestion` | Supports **Multiple Choice**, **True / False**, **Matching Pairs**, **Short Answer**, and **Essay** with `marks`, `explanation`, `shuffle_questions`, `max_attempts`, and Question Bank randomization | `quiz` + Moodle XML import (`local_outsso_import_questions`) |
| **Assignment** | `Assignment` | Description, instructions, file dropzone, `max_score`, and interactive **Grading Rubric Grid Builder** (`criterion`, `points`, `description`) | `assign` (`moodle_cmid` stored) |
| **Discussion** | `Lesson` (`forum`) | Module Q&A prompt linked seamlessly into the native Course Forum tab | `forum` module |
| **Data Table / Board** | `Lesson` (`table` or `board`) | Editable column/row schema (`table`) or Kanban columns (`board`) | `data` module |
| **Checklist** | `Lesson` (`checklist`) | Interactive student to-do task list | `checklist` module |
| **Live Class** | `Lesson` (`live`) | Links scheduled live classroom sessions into branded theater view | `bigbluebuttonbn` / live classroom room |

#### Rules, Completion & Conditional Learning Paths (`#rulesCompletionModal`)
Available on **every Module header** and **every Lesson / Quiz / Assignment item** via the sliders icon (`fa-sliders`):
- **Completion Tracking (`completion_rule`):**
  - Module: `all_items`, `any_item`, `manual`
  - Activity: `manual` (student checkbox), `view` (automatic on view/watch), `pass_grade` (quiz pass score), `min_score` (activity score), `submit` (assignment submission)
- **Conditional Access (`unlock_rule` on `course_topics`):**
  - *No Lock — Available Immediately*
  - *Unlock after completing previous Module* (`previous_topic`)
  - *Unlock only after minimum Quiz Score %* (`min_quiz_score` with configurable threshold e.g. `70%`)
- **Gamification XP (`xp_points`):** Customizable XP points per module and per activity (`default: 20` per topic, `10` per lesson, `25` per quiz, `30` per assignment).

---

### Stage 3 — Additional Settings & AI Auto-Fill (`3 Additional`)

Located at Step 3 (`Additional Settings`) in [course-builder.blade.php](resources/views/instructor/course-builder.blade.php):
- Clicking **AI Auto-Fill Tags, SEO, FAQs & Objectives** (`runAiFillAdditionalSettings()`) posts `mode: 'additional_bundle'` to `aiStudio` using the course title and current Stage 2 module titles.
- Automatically populates:
  - `Course Tags` (`#course_tags_input`)
  - `SEO Title` (`#seo_title_input`)
  - `SEO Tags` (`#seo_tags_input`)
  - `SEO Description` (`#seo_description_input`)
  - `Course Requirements` (`textarea[name="requirements"]`)
  - `Learning Objectives` (`textarea[name="objectives"]`)
  - `Course FAQs` (`#courseFaqsList`, when empty)

---

## 3. Student Learning Workspace (`/student/courses/{id}/access`)

Updated in [StudentCourseController.php](app/Http/Controllers/Student/StudentCourseController.php), [course-access.blade.php](resources/views/student/course-access.blade.php), [lesson-content.blade.php](resources/views/student/course-access/partials/lesson-content.blade.php), and [assignment-content.blade.php](resources/views/student/course-access/partials/assignment-content.blade.php):

1. **Native Interactive Activity Renderers:**
   - **Flashcards & Drag-Drop:** Interactive Bootstrap card-flip deck with **Complete & Record Score** button posting `{ completed: true, score: 100 }` silently to `student.courses.lesson.moodle_sync`.
   - **Visual Student Checklist:** Live checkbox task tracker unlocking completion once all tasks are checked.
   - **Collaborative Data Table & Sticky Board:** Responsive Bootstrap table with inline editable cells & dynamic row insertion, and multi-column Kanban idea board.
   - **Discussion Activity Card:** Quick-launch button switching directly into the native **Forum** tab.
   - **Rich Content & Assignments:** Formatted HTML tables inside `.lesson-rich-content`, plus a structured **Grading Rubric** table with `Max Score` on Assignment views.
2. **Conditional Module Enforcement:**
   - `StudentCourseController::isItemAccessible()` checks preceding topic completion and minimum quiz scores whenever `CourseTopic::$unlock_rule` is configured (even on paid-in-full enrollments), returning `HTTP 403` on locked endpoints until prerequisites are met.
3. **Unified Gradebook & XP Tab (`#tab-gradebook`):**
   - Header tab alongside **Curriculum** and **Forum** displaying overall completion `%`, earned vs. total Gamification XP, verifiable certificate clearance status, and a per-activity Gradebook table covering interactive labs, quizzes, and assignments.

---

## 4. Database Schema Additions

Migration: [2026_12_08_000001_enhance_course_builder_learning_tools_and_rules.php](database/migrations/2026_12_08_000001_enhance_course_builder_learning_tools_and_rules.php)

| Table | Added Columns |
|---|---|
| `course_topics` | `completion_rule` (`string(32)`, default `all_items`), `unlock_rule` (`json`, nullable), `xp_points` (`unsignedInteger`, default `20`) |
| `lessons` | `interactive_config` (`json`, nullable), `completion_rule` (`string(32)`, default `manual`), `xp_points` (`unsignedInteger`, default `10`) |
| `quizzes` | `completion_rule` (`string(32)`, default `pass_grade`), `xp_points` (`unsignedInteger`, default `25`) |
| `assignments` | `max_score` (`unsignedInteger`, default `100`), `completion_rule` (`string(32)`, default `submit`), `xp_points` (`unsignedInteger`, default `30`), `moodle_cmid` (`unsignedBigInteger`, nullable), `engine_sync_status` (`string(32)`, nullable) |

*(Builds on existing headless schema in [2026_12_07_000003_add_headless_engine_and_lesson_attachments.php](database/migrations/2026_12_07_000003_add_headless_engine_and_lesson_attachments.php) and [2026_12_07_000004_add_engine_sync_columns_to_course_categories_and_courses.php](database/migrations/2026_12_07_000004_add_engine_sync_columns_to_course_categories_and_courses.php).)*

---

## 5. Key Endpoints & Modified Files

### Routes ([routes/admin.php](routes/admin.php) & [routes/instructor.php](routes/instructor.php))
| Method | Admin URI | Instructor URI | Controller Method |
|---|---|---|---|
| `POST` | `/admin/api/ai/suggest-prompts` | `/instructor/api/ai/suggest-prompts` | `CourseBuilderController::suggestCoursePrompts` |
| `POST` | `/admin/courses/ai-suggest-prompts` | `/instructor/courses/ai-suggest-prompts` | `CourseBuilderController::suggestCoursePrompts` |
| `POST` | `/admin/courses/upload-editor-media` | `/instructor/courses/upload-editor-media` | `CourseBuilderController::uploadEditorMedia` |
| `POST` | `/admin/courses/ai-builder` | `/instructor/courses/ai-builder` | `CourseBuilderController::aiCourseBuilder` |
| `POST` | `/admin/courses/ai-create` | `/instructor/courses/ai-create` | `CourseBuilderController::aiCourseCreate` |
| `POST` | `/admin/courses/ai-studio` | `/instructor/courses/ai-studio` | `CourseBuilderController::aiStudio` |

### Core Files
- **Action & AI Services:** [app/Actions/GenerateFullCourseAction.php](app/Actions/GenerateFullCourseAction.php), [app/Services/GeminiService.php](app/Services/GeminiService.php)
- **Controllers & Validation:** [app/Http/Controllers/Instructor/CourseBuilderController.php](app/Http/Controllers/Instructor/CourseBuilderController.php), [app/Http/Requests/StoreCourseRequest.php](app/Http/Requests/StoreCourseRequest.php), [app/Http/Controllers/Student/StudentCourseController.php](app/Http/Controllers/Student/StudentCourseController.php)
- **Models:** [app/Models/CourseTopic.php](app/Models/CourseTopic.php), [app/Models/Lesson.php](app/Models/Lesson.php), [app/Models/Quiz.php](app/Models/Quiz.php), [app/Models/Assignment.php](app/Models/Assignment.php)
- **Engine Bridge:** [app/Services/MoodleBridgeService.php](app/Services/MoodleBridgeService.php), [services/out-moodle/local/outsso/classes/external/bridge_api.php](services/out-moodle/local/outsso/classes/external/bridge_api.php), [services/out-moodle/local/outsso/db/services.php](services/out-moodle/local/outsso/db/services.php)
- **Views & Frontend JS:** [resources/views/instructor/course-builder.blade.php](resources/views/instructor/course-builder.blade.php), [public/assets/front/js/instructor/course-builder.js](public/assets/front/js/instructor/course-builder.js), [resources/views/student/course-access.blade.php](resources/views/student/course-access.blade.php), [resources/views/student/course-access/partials/lesson-content.blade.php](resources/views/student/course-access/partials/lesson-content.blade.php), [resources/views/student/course-access/partials/assignment-content.blade.php](resources/views/student/course-access/partials/assignment-content.blade.php)
- **Feature Tests:** [tests/Feature/ZeroLeakHeadlessCourseEngineTest.php](tests/Feature/ZeroLeakHeadlessCourseEngineTest.php) (`test_unified_stage1_stage2_stage3_course_builder_and_native_student_tools`)

---

## 6. Verification & Sample Usage

### Running Tests
```bash
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=8889 DB_DATABASE=lmsout_ci DB_USERNAME=root DB_PASSWORD=root \
  vendor/bin/phpunit tests/Feature
```
Last verified run: **`OK (58 tests, 894 assertions)`**.

### Sample One-Prompt Course Builder Prompt
> *"Design a 4-week Applied Cloud Engineering course for university undergraduates covering cloud networking, Linux & containers, CI/CD pipelines, and observability. Include structured rich lessons with comparison tables, interactive flashcard drills, weekly auto-graded quizzes (MCQ, matching, short answer) with 70% module unlock rules, a collaborative troubleshooting table, and a rubric-graded capstone deployment project."*
