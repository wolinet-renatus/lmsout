<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseLanguage;
use App\Models\CourseTopic;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OutDigitalLiteracyModuleSeeder extends Seeder
{
    /**
     * Seed the complete official OUT / IEMT Short-Course Manual:
     * "Digital Literacy and Practical Skills" (6 Modules, 33 Sub-Topics)
     * aligned with Module -> Sub-Topic structure plus full interactive learning:
     * Flashcards / Drag-and-Drop Games, Collaborative Data Tables, Strategy Boards,
     * Discussion Forums, Practical Skills Checklists, Rubric Assignments, and
     * Multi-Type Self-Assessment Quizzes synced with the Sovereign Moodle Engine.
     */
    public function run(): void
    {
        $instructorId = User::where('role', 'instructor')->value('id') ?? 2;
        $category = CourseCategory::where('name', 'Education & Teaching')->first()
            ?? CourseCategory::first();
        $language = CourseLanguage::where('name', 'like', '%English%')->first()
            ?? CourseLanguage::first();

        DB::transaction(function () use ($instructorId, $category, $language) {
            // Upgrade the existing seeded Digital Literacy course in place (no duplicates)
            $course = Course::whereIn('title', [
                'Digital Literacy and Practical Skills',
                'Module 1: Digital Literacy and Essential Computer Skills',
                'Digital Literacy and Essential Computer Skills',
            ])->orderBy('id')->first();

            $coursePayload = [
                'title' => 'Digital Literacy and Practical Skills',
                'instructor_id' => $course?->instructor_id ?? $instructorId,
                'course_type' => 'academic',
                'delivery_mode' => 'online',
                'duration_label' => '6 Weeks • Self-Paced Short Course',
                'description' => '<p><strong>The Open University of Tanzania (OUT) — Institute of Educational and Management Technologies (IEMT)</strong></p>'
                    . '<p>This comprehensive 6-module short course equips learners with essential digital literacy, ethical technology practices, digital study strategies, digital financial literacy, cybersecurity habits, and communication skills for higher education, employment, and entrepreneurship in Tanzania and beyond.</p>'
                    . '<p>Each module follows the official OUT/IEMT <strong>Module &rarr; Sub-Topic</strong> manual structure and blends structured lessons, interactive H5P flashcards &amp; games, editable data tables, discussion forums, practical skills checklists, graded hands-on assignments, and self-assessment quizzes.</p>',
                'visibility' => 'public',
                'public_course' => 1,
                'difficulty' => 'beginner',
                'pricing_model' => 'free',
                'regular_price' => 0,
                'sale_price' => 0,
                'price_currency' => 'TZS',
                'course_category_id' => $category?->id,
                'course_language_id' => $language?->id,
                'category' => $category?->name ?? 'Education & Teaching',
                'language' => $language?->name ?? 'English',
                'tags' => 'Digital Literacy, Computer Skills, OUT, IEMT, AI Ethics, Tanzania E-Services, Digital Finance, Cybersecurity, Study Skills',
                'objectives' => json_encode([
                    'Operate computers, operating systems, files, email, Microsoft Office, and Google Workspace confidently for study and work',
                    'Practice ethical digital citizenship, copyright compliance (COSOTA), responsible Generative AI prompting, and Tanzania e-services (RITA, NIDA, NECTA, TCU, HESLB, e-Mrejesho)',
                    'Apply lifelong digital learning habits, Cornell/SQ3R note-taking, online libraries, and SMART career planning',
                    'Build personal budgets using spreadsheets (=SUM), compare savings options (mobile money, banks, VICOBA, UTT AMIS), and avoid digital financial scams',
                    'Protect accounts and mobile devices using strong passwords, 2FA, phishing detection, safe Wi-Fi habits, and incident response',
                    'Strengthen self-awareness, structured decision-making, digital teamwork, peer-pressure management, and emotional resilience (RESET model)',
                ]),
                'requirements' => json_encode([
                    'Access to a desktop computer, laptop, tablet, or smartphone',
                    'Basic reading comprehension in English (no prior computer experience required)',
                ]),
                'status' => 'published',
            ];

            if ($course) {
                $course->update($coursePayload);
            } else {
                $course = Course::create($coursePayload);
            }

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

            foreach ($this->buildSixModules() as $mIdx => $moduleDef) {
                $topic = CourseTopic::create([
                    'course_id' => $course->id,
                    'title' => $moduleDef['title'],
                    'description' => $moduleDef['description'],
                    'is_free' => true,
                    'price' => 0,
                    'completion_rule' => 'all_items',
                    'xp_points' => $moduleDef['xp_points'] ?? 50,
                    'order' => $mIdx + 1,
                ]);

                $order = 1;
                foreach ($moduleDef['lessons'] as $lessonDef) {
                    $lessonType = $lessonDef['lesson_type'] ?? 'rich_page';
                    Lesson::create([
                        'course_topic_id' => $topic->id,
                        'title' => $lessonDef['title'],
                        'lesson_type' => $lessonType,
                        'description' => $lessonDef['description'] ?? '',
                        'content_text' => $lessonDef['content_text'] ?? '',
                        'interactive_config' => $lessonDef['interactive_config'] ?? null,
                        'video_type' => $lessonType,
                        'duration' => (string) ($lessonDef['duration'] ?? 15),
                        'completion_rule' => $lessonType === 'interactive' ? 'min_score' : 'view',
                        'xp_points' => $lessonDef['xp_points'] ?? 10,
                        'is_preview' => (bool) ($lessonDef['is_preview'] ?? false),
                        'is_free' => true,
                        'order' => $order++,
                    ]);
                }

                if (! empty($moduleDef['assignment'])) {
                    $a = $moduleDef['assignment'];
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

                if (! empty($moduleDef['quiz'])) {
                    $q = $moduleDef['quiz'];
                    $quiz = Quiz::create([
                        'course_topic_id' => $topic->id,
                        'title' => $q['title'],
                        'description' => $q['description'],
                        'passing_score' => $q['passing_score'] ?? 60,
                        'time_limit' => $q['time_limit'] ?? 20,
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
                            'correct_answer_text' => $item['correct_answer_text'] ?? null,
                            'explanation' => $item['explanation'] ?? null,
                            'marks' => (int) ($item['marks'] ?? 1),
                            'order' => $qIdx + 1,
                        ]);
                    }
                }
            }
        });
    }

    private function buildSixModules(): array
    {
        return [
            $this->moduleOne(),
            $this->moduleTwo(),
            $this->moduleThree(),
            $this->moduleFour(),
            $this->moduleFive(),
            $this->moduleSix(),
        ];
    }

    private function moduleOne(): array
    {
        return [
            'title' => 'Module 1: Digital Literacy and Essential Computer Skills',
            'description' => 'Master computer fundamentals, operating systems, file & folder management, smart internet search & email, MS Office & Google Workspace, online collaboration, digital productivity tools, and safe device usage.',
            'xp_points' => 100,
            'lessons' => [
                [
                    'title' => 'Sub-Topic 1.1: Computer Fundamentals & Basic Terminology',
                    'lesson_type' => 'rich_page',
                    'is_preview' => true,
                    'duration' => 20,
                    'description' => 'Four basic computer functions, hardware vs software, device categories, and CPU/RAM/storage basics.',
                    'content_text' => '<h4>Learning Outcomes</h4><ul><li>Explain the four core functions of a computer: Input, Processing, Storage, and Output.</li><li>Distinguish between hardware, system software, and application software.</li></ul>'
                        . '<h5>Four Basic Functions of a Computer</h5><ul><li><strong>Input:</strong> Entering data via keyboard, mouse, microphone, touchscreen, or scanner.</li><li><strong>Processing:</strong> Transforming raw data into meaningful information via the CPU.</li><li><strong>Storage:</strong> Keeping active data in RAM (temporary) and permanent files on SSD, HDD, USB, or Cloud.</li><li><strong>Output:</strong> Presenting results via monitor, speakers, projector, or printer.</li></ul>'
                        . '<h5>Practical Activity 1.1.7: Know Your Device</h5><p>Inspect your computer or smartphone and list 3 input parts, 2 output parts, the operating system version, and available storage capacity.</p>',
                ],
                [
                    'title' => 'Sub-Topic 1.2: Operating Systems & Desktop Environments',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'How an OS bridges hardware and user, 7 core OS functions, and desktop window management.',
                    'content_text' => '<h4>What Is an Operating System (OS)?</h4><p>An OS (Windows, macOS, Linux, Android, iOS) manages hardware resources and gives users a graphical interface to run applications.</p>'
                        . '<h5>Seven Core OS Functions</h5><ol><li>Processor (CPU) scheduling</li><li>Memory (RAM) management</li><li>File and folder management</li><li>Hardware driver &amp; peripheral control</li><li>Graphical interface &amp; multitasking</li><li>User accounts &amp; security permissions</li><li>Network &amp; internet connectivity</li></ol>',
                ],
                [
                    'title' => 'Sub-Topic 1.3: File & Folder Management and 3-2-1 Backups',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'File extensions (.docx, .pdf, .xlsx, .pptx), structured study folders, shortcuts, and reliable backups.',
                    'content_text' => '<h4>Files, Folders &amp; Naming Discipline</h4><p>A <strong>file</strong> stores data under a filename and extension (<code>.docx</code>, <code>.pdf</code>, <code>.xlsx</code>, <code>.pptx</code>, <code>.mp4</code>). A <strong>folder</strong> organizes related files into a predictable hierarchy such as <code>OUT_Digital_Literacy/Module_1/Assignments/</code>.</p>'
                        . '<h5>Backup Best Practice</h5><p>Keep critical coursework in more than one location (laptop + external USB or cloud storage like Google Drive/OneDrive) so hardware failure or theft never erases your work.</p>',
                ],
                [
                    'title' => 'Sub-Topic 1.4: Internet, Smart Search & Professional Email',
                    'lesson_type' => 'rich_page',
                    'duration' => 25,
                    'description' => 'Web browser vs search engine, search operators, source verification, and formal email structure.',
                    'content_text' => '<h4>Browser vs. Search Engine</h4><p>A <strong>web browser</strong> (Chrome, Edge, Safari, Firefox) renders web pages; a <strong>search engine</strong> (Google, Bing, Google Scholar) indexes and locates pages.</p>'
                        . '<h5>Academic Search Operators</h5><ul><li>Exact phrase: <code>"digital literacy Tanzania"</code></li><li>Official site filter: <code>site:out.ac.tz</code> or <code>site:necta.go.tz</code></li><li>Document filter: <code>filetype:pdf</code></li></ul>'
                        . '<h5>Professional Email Anatomy</h5><p>Clear <strong>Subject</strong>, respectful <strong>Salutation</strong>, concise <strong>Body</strong>, named <strong>Attachment</strong>, and formal <strong>Sign-off</strong>.</p>',
                ],
                [
                    'title' => 'Sub-Topic 1.5: Microsoft Office & Google Workspace',
                    'lesson_type' => 'rich_page',
                    'duration' => 25,
                    'description' => 'Word/Docs formatting, Excel/Sheets formulas (=SUM, =AVERAGE), and PowerPoint/Slides design.',
                    'content_text' => '<h4>Core Productivity Tool Pairs</h4><ul><li><strong>Word Processing (MS Word / Google Docs):</strong> Headings, styles, tables, page numbers, spell check, and PDF export.</li><li><strong>Spreadsheets (MS Excel / Google Sheets):</strong> Cells, rows, columns, charts, and formulas (<code>=SUM(B2:B6)</code>, <code>=AVERAGE(B2:B6)</code>, <code>=MAX()</code>, <code>=MIN()</code>).</li><li><strong>Presentations (MS PowerPoint / Google Slides):</strong> Clean layouts, short bullet points (6&times;6 rule), readable typography, and clear visuals.</li></ul>',
                ],
                [
                    'title' => 'Sub-Topic 1.6: Online Collaboration & Virtual Meetings',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Shared cloud documents, version history, inline comments, and virtual classroom etiquette.',
                    'content_text' => '<h4>Real-Time Teamwork</h4><p>Cloud platforms (Google Drive, Microsoft 365, SCLMS Forums) allow multiple learners to co-author documents, track version history, and leave review comments.</p>'
                        . '<h5>Virtual Meeting Etiquette</h5><ul><li>Mute your microphone when not speaking.</li><li>Test audio and bandwidth 5 minutes early.</li><li>Keep chat contributions focused and respectful.</li></ul>',
                ],
                [
                    'title' => 'Sub-Topic 1.7: Digital Productivity Tools & Study Routines',
                    'lesson_type' => 'rich_page',
                    'duration' => 15,
                    'description' => 'Digital calendars, task boards, note apps, cloud sync, and Pomodoro focus blocks.',
                    'content_text' => '<h4>Five Categories of Productivity Tools</h4><ol><li>Calendars &amp; reminders (Google Calendar, Outlook)</li><li>Task managers (Google Tasks, Trello, Notion)</li><li>Digital notebooks (OneNote, Google Keep)</li><li>Cloud sync &amp; backup (Drive, OneDrive)</li><li>Focus timers (Pomodoro: 25 min deep work / 5 min break)</li></ol>',
                ],
                [
                    'title' => 'Sub-Topic 1.8: Effective, Safe & Responsible Device Use',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Device care, software updates, strong passwords, 2FA, ergonomic posture, and screen breaks.',
                    'content_text' => '<h4>Protecting Your Device &amp; Wellbeing</h4><ul><li>Use unique 12+ character passwords and enable <strong>Two-Factor Authentication (2FA)</strong>.</li><li>Install OS and antivirus updates promptly and avoid unverified USB drives.</li><li>Follow the <strong>20-20-20 rule</strong>: every 20 minutes, look 20 feet away for 20 seconds to prevent eye strain.</li></ul>',
                ],
                [
                    'title' => 'Interactive Game: Computer & File Extension Flashcards',
                    'lesson_type' => 'interactive',
                    'duration' => 10,
                    'description' => 'Flip each card to test your instant recall of hardware, shortcuts, and file extensions.',
                    'interactive_config' => [
                        'activity_type' => 'flashcards',
                        'cards' => [
                            ['front' => 'What are the 4 basic functions of a computer?', 'back' => 'Input -> Processing -> Storage -> Output.'],
                            ['front' => 'What is the difference between a Browser and a Search Engine?', 'back' => 'A browser (Chrome/Firefox) opens web pages; a search engine (Google/Bing) indexes and locates them.'],
                            ['front' => 'What does Ctrl + Z (or Cmd + Z) do?', 'back' => 'Undoes the most recent action in most desktop applications.'],
                            ['front' => 'Which spreadsheet formula adds values from B2 to B6?', 'back' => '=SUM(B2:B6)'],
                            ['front' => 'What file extension identifies a portable fixed-layout document?', 'back' => '.pdf (Portable Document Format)'],
                            ['front' => 'What is Two-Factor Authentication (2FA)?', 'back' => 'A second verification step (OTP code or authenticator app) beyond your password.'],
                        ],
                    ],
                ],
                [
                    'title' => 'Interactive Data Table: Essential Shortcuts & File Types',
                    'lesson_type' => 'table',
                    'duration' => 10,
                    'description' => 'Editable quick-reference table — add your own favorite shortcuts or tools.',
                    'interactive_config' => [
                        'activity_type' => 'table',
                        'columns' => ['Shortcut / Extension', 'Category', 'Purpose / Action'],
                        'rows' => [
                            ['Ctrl + C / Ctrl + V', 'Keyboard Shortcut', 'Copy and Paste selected text or files'],
                            ['Ctrl + S', 'Keyboard Shortcut', 'Save current document immediately'],
                            ['Ctrl + Z', 'Keyboard Shortcut', 'Undo last edit'],
                            ['.docx / .pdf', 'Document File', 'Editable Word document / Shareable fixed PDF'],
                            ['.xlsx', 'Spreadsheet File', 'Microsoft Excel workbook with formulas'],
                            ['.pptx', 'Presentation File', 'Microsoft PowerPoint slide deck'],
                        ],
                    ],
                ],
                [
                    'title' => 'Module 1 Discussion Forum: Your Study Folder & Productivity Setup',
                    'lesson_type' => 'forum',
                    'duration' => 10,
                    'description' => 'Share how you organize your coursework folders and which productivity tool helps you most.',
                    'interactive_config' => [
                        'activity_type' => 'forum',
                        'prompt' => 'Describe the folder structure you created for your OUT studies and share one keyboard shortcut or productivity app that saves you time every week.',
                    ],
                ],
                [
                    'title' => 'Self-Assessment Section B: Practical Digital Skills Checklist',
                    'lesson_type' => 'checklist',
                    'duration' => 15,
                    'description' => 'Tick off every hands-on skill you can perform independently.',
                    'interactive_config' => [
                        'activity_type' => 'checklist',
                        'items' => [
                            'Identify computer hardware components (input, processing, storage, output)',
                            'Open, switch between (Alt+Tab / Cmd+Tab), and close applications cleanly',
                            'Create and organize study folders with clear naming conventions',
                            'Search for credible academic information online using specific keywords & operators',
                            'Compose and send a professional email with subject, greeting, and attachment',
                            'Prepare a formatted document in MS Word or Google Docs and export to PDF',
                            'Create a spreadsheet and calculate totals using =SUM and =AVERAGE',
                            'Participate in an online meeting with proper microphone & chat etiquette',
                        ],
                    ],
                ],
            ],
            'assignment' => [
                'title' => 'Practical Portfolio 1: Folder Hierarchy, Academic Search & Spreadsheet (=SUM)',
                'description' => 'Submit evidence of your folder organization, verified official site search, and spreadsheet calculation.',
                'instructions' => "Complete these 3 hands-on tasks:\n1. Create a folder named with your full name and save a formatted document titled 'My Learning Goals.pdf'.\n2. Locate the official OUT (out.ac.tz) or NECTA (necta.go.tz) website and list 2 clues that confirm it is authentic.\n3. In Excel or Google Sheets, enter 5 subjects and marks, then compute Total (=SUM) and Average (=AVERAGE).\nUpload a PDF or screenshots of your work.",
                'max_score' => 100,
                'rubric' => [
                    ['criterion' => 'Folder & Document Organization', 'points' => 30, 'description' => 'Clean folder hierarchy and properly formatted PDF document.'],
                    ['criterion' => 'Source Verification Accuracy', 'points' => 30, 'description' => 'Correct official domain and 2 valid authenticity checks.'],
                    ['criterion' => 'Spreadsheet Formulas (=SUM / =AVERAGE)', 'points' => 40, 'description' => 'Accurate formulas used rather than manual totals.'],
                ],
            ],
            'quiz' => [
                'title' => 'Module 1 Self-Assessment Quiz (Section A)',
                'description' => 'Verify your mastery of computer fundamentals, OS, files, internet/email, and Office tools.',
                'passing_score' => 60,
                'time_limit' => 20,
                'questions' => [
                    [
                        'question' => 'Which sequence correctly represents the four basic functions of a computer?',
                        'type' => 'multiple-choice',
                        'options' => [
                            'Input -> Processing -> Storage -> Output',
                            'Output -> Storage -> Input -> Printing',
                            'Booting -> Browsing -> Downloading -> Closing',
                            'Hardware -> Cable -> Screen -> Keyboard',
                        ],
                        'correct_answer' => 0,
                        'explanation' => 'Every computer accepts input, processes data via the CPU, stores data/results, and produces output.',
                    ],
                    [
                        'question' => 'A web browser and a search engine are the exact same software.',
                        'type' => 'true-false',
                        'options' => ['True', 'False'],
                        'correct_answer' => 1,
                        'explanation' => 'False. A browser (Chrome, Firefox, Safari) opens web pages; a search engine (Google, Bing) indexes and searches the web.',
                    ],
                    [
                        'question' => 'Which Excel / Google Sheets formula adds the numbers in cells B2 through B6?',
                        'type' => 'multiple-choice',
                        'options' => ['=ADD(B2:B6)', '=SUM(B2:B6)', '=TOTAL(B2-B6)', '=COUNT(B2:B6)'],
                        'correct_answer' => 1,
                        'explanation' => '=SUM(B2:B6) calculates the arithmetic sum of cells B2 through B6.',
                    ],
                    [
                        'question' => 'Which keyboard shortcut undoes the last action in most desktop applications?',
                        'type' => 'multiple-choice',
                        'options' => ['Ctrl + S', 'Ctrl + Z', 'Ctrl + P', 'Ctrl + X'],
                        'correct_answer' => 1,
                        'explanation' => 'Ctrl + Z (Cmd + Z on macOS) undoes the most recent action.',
                    ],
                    [
                        'question' => 'What is the best practice during an online class when you are not speaking?',
                        'type' => 'multiple-choice',
                        'options' => [
                            'Keep your microphone muted to prevent background noise',
                            'Leave your microphone unmuted at maximum volume',
                            'Share your account password in the public chat',
                            'Disconnect your internet connection',
                        ],
                        'correct_answer' => 0,
                        'explanation' => 'Muting your microphone keeps the virtual classroom clear for everyone.',
                    ],
                ],
            ],
        ];
    }

    private function moduleTwo(): array
    {
        return [
            'title' => 'Module 2: Ethical Technology Use and Digital Services',
            'description' => 'Digital citizenship (THINK test), privacy & Tanzania PDPC Act 2022, combating misinformation, copyright (COSOTA), responsible Generative AI, Tanzania e-services (RITA, NIDA, NECTA, TCU, HESLB, e-Mrejesho), and digital work tools (BRELA, TRA).',
            'xp_points' => 100,
            'lessons' => [
                [
                    'title' => 'Sub-Topic 2.1: Digital Citizenship & The THINK Test',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Responsible online behavior, empathy, and evaluating messages before posting.',
                    'content_text' => '<h4>Before You Post — Apply the THINK Test</h4><ul><li><strong>T — True:</strong> Have you verified it is accurate?</li><li><strong>H — Helpful:</strong> Does it inform or assist others?</li><li><strong>I — Inspiring / Ethical:</strong> Does it uphold integrity and respect?</li><li><strong>N — Necessary:</strong> Does it genuinely need to be shared publicly?</li><li><strong>K — Kind:</strong> Does it respect human dignity?</li></ul>',
                ],
                [
                    'title' => 'Sub-Topic 2.2: Privacy, Digital Footprint & Tanzania PDPC Act (2022)',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Managing your permanent digital footprint and understanding Tanzania Personal Data Protection principles.',
                    'content_text' => '<h4>Your Digital Footprint</h4><p>Every post, comment, photo, and location tag leaves a trail that future employers, universities, and institutions can inspect.</p>'
                        . '<h5>Personal Data Protection (Tanzania PDPC Act, 2022)</h5><p>Protect your NIDA number, bank/mobile-money PINs, and personal documents. Only share sensitive data on verified <code>.go.tz</code> or official institutional portals.</p>',
                ],
                [
                    'title' => 'Sub-Topic 2.3: Cyberbullying, Misinformation & Disinformation',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Spotting fake news, fact-checking claims, and responding safely to online harassment.',
                    'content_text' => '<h4>Misinformation vs. Disinformation</h4><p><strong>Misinformation</strong> is false information shared unintentionally; <strong>Disinformation</strong> is deliberately fabricated to deceive or manipulate.</p>'
                        . '<h5>3-Step Fact-Check</h5><ol><li>Check the original source and date.</li><li>Cross-verify with at least two credible news or official portals.</li><li>Pause before forwarding viral WhatsApp or social media claims.</li></ol>',
                ],
                [
                    'title' => 'Sub-Topic 2.4: Copyright (COSOTA), Plagiarism & Academic Integrity',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Respecting intellectual property in Tanzania, avoiding plagiarism, and citing sources properly.',
                    'content_text' => '<h4>Copyright &amp; COSOTA</h4><p>In Tanzania, the <strong>Copyright Society of Tanzania (COSOTA)</strong> safeguards creators\' intellectual property. Always credit authors, use licensed or Creative Commons media, and paraphrase with proper citations rather than copying text verbatim.</p>',
                ],
                [
                    'title' => 'Sub-Topic 2.5: Generative AI — Effective Prompting, Verification & Ethics',
                    'lesson_type' => 'rich_page',
                    'duration' => 25,
                    'description' => 'Using AI as a study co-pilot, verifying AI hallucinations, and preserving academic honesty.',
                    'content_text' => '<h4>Using Generative AI Responsibly</h4><ul><li><strong>Prompt Clearly:</strong> Specify role, context, constraints, and desired output format.</li><li><strong>Always Verify:</strong> AI models can fabricate statistics, legal citations, or references ("hallucinations").</li><li><strong>Never Submit Raw AI Output as Your Own:</strong> Use AI to brainstorm, outline, or explain concepts — write and verify your final academic work yourself.</li></ul>',
                ],
                [
                    'title' => 'Sub-Topic 2.6: Tanzania E-Services & Essential USSD Shortcodes',
                    'lesson_type' => 'rich_page',
                    'duration' => 25,
                    'description' => 'Accessing RITA, NIDA, NECTA, TCU, HESLB, e-Mrejesho (*152*00#), and TCRA consumer codes.',
                    'content_text' => '<h4>Official Tanzania Public E-Services</h4><ul><li><strong>NIDA:</strong> National Identification Authority (NIN lookup &amp; status)</li><li><strong>RITA:</strong> Birth, marriage, and death certificates</li><li><strong>NECTA, TCU &amp; HESLB:</strong> Exam results, university admissions, and student loans</li><li><strong>e-Mrejesho &amp; Government Services:</strong> Dial <code>*152*00#</code> for verified government USSD services</li><li><strong>Essential Consumer Codes:</strong> <code>*106#</code> (check SIM cards registered under your NIDA), <code>15040</code> (report fraud/scam SMS &amp; numbers to TCRA)</li></ul>',
                ],
                [
                    'title' => 'Sub-Topic 2.7: Digital Tools for Work & Self-Employment (BRELA, TRA)',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Online business registration via BRELA ORS, TIN & tax compliance via TRA, and digital portfolios.',
                    'content_text' => '<h4>Digital Entrepreneurship &amp; Career Readiness</h4><p>Graduates and entrepreneurs can register business names and companies online through <strong>BRELA ORS</strong>, obtain a Taxpayer Identification Number (TIN) via <strong>TRA</strong>, and market skills professionally using LinkedIn, WhatsApp Business, and digital portfolios.</p>',
                ],
                [
                    'title' => 'Interactive Data Table: Tanzania E-Services & Official Shortcodes',
                    'lesson_type' => 'table',
                    'duration' => 10,
                    'description' => 'Reference directory of verified Tanzania public digital portals and USSD codes.',
                    'interactive_config' => [
                        'activity_type' => 'table',
                        'columns' => ['Institution / Code', 'Service Provided', 'Official Channel / Note'],
                        'rows' => [
                            ['*106#', 'Check SIM cards registered under your NIDA', 'Dial free from any Tanzanian mobile line'],
                            ['15040', 'Report scam/fraud SMS & phone numbers', 'Forward suspicious message to TCRA 15040'],
                            ['*152*00#', 'Unified Tanzania e-Government USSD menu', 'Verify public services & e-Mrejesho'],
                            ['BRELA ORS', 'Business name & company registration', 'ors.brela.go.tz'],
                            ['TRA Portal', 'TIN application & tax returns', 'tra.go.tz'],
                            ['HESLB / TCU', 'Higher education loans & university admission', 'Official .go.tz / .ac.tz portals only'],
                        ],
                    ],
                ],
                [
                    'title' => 'Interactive Game: Digital Ethics & AI Verification Flashcards',
                    'lesson_type' => 'interactive',
                    'duration' => 10,
                    'description' => 'Test your judgment on copyright, AI ethics, and official Tanzanian consumer codes.',
                    'interactive_config' => [
                        'activity_type' => 'flashcards',
                        'cards' => [
                            ['front' => 'Which USSD code checks all SIM cards registered under your NIDA?', 'back' => '*106#'],
                            ['front' => 'Where should you forward fraudulent mobile money scam SMS in Tanzania?', 'back' => 'Shortcode 15040 (TCRA fraud reporting).'],
                            ['front' => 'What does COSOTA protect in Tanzania?', 'back' => 'Copyright and intellectual property rights of creators.'],
                            ['front' => 'What is an AI "hallucination"?', 'back' => 'A confident-sounding but fabricated fact, quote, or citation generated by an AI model.'],
                        ],
                    ],
                ],
                [
                    'title' => 'Module 2 Discussion Forum: Responsible AI in University Coursework',
                    'lesson_type' => 'forum',
                    'duration' => 10,
                    'description' => 'Discuss where AI helps learning and where it crosses into academic dishonesty.',
                    'interactive_config' => [
                        'activity_type' => 'forum',
                        'prompt' => 'Give one example of an ethical way to use Generative AI while studying at OUT, and one example that would violate academic integrity.',
                    ],
                ],
            ],
            'assignment' => [
                'title' => 'Practical Activity 2: E-Service Verification & Ethical AI Prompt Log',
                'description' => 'Document one official Tanzanian e-service workflow and demonstrate a verified, ethical AI study prompt.',
                'instructions' => "1. Pick one Tanzanian e-service (BRELA, TRA, NIDA, RITA, or HESLB) and outline the official portal URL and 3 steps to use it safely.\n2. Write a structured study prompt for an AI assistant, verify one factual claim from its output against an official source, and explain what you corrected or confirmed.",
                'max_score' => 100,
                'rubric' => [
                    ['criterion' => 'Official E-Service Accuracy', 'points' => 50, 'description' => 'Verified .go.tz URL and accurate step-by-step workflow.'],
                    ['criterion' => 'Prompt Quality & Fact Verification', 'points' => 50, 'description' => 'Clear prompt plus documented verification against a primary source.'],
                ],
            ],
            'quiz' => [
                'title' => 'Module 2 Self-Assessment Quiz: Digital Ethics & E-Services',
                'description' => 'Assess your knowledge of digital citizenship, PDPC Act 2022, AI ethics, and Tanzania e-services.',
                'passing_score' => 60,
                'time_limit' => 15,
                'questions' => [
                    [
                        'question' => 'Which USSD code lets citizens in Tanzania check all SIM cards registered under their NIDA number?',
                        'type' => 'multiple-choice',
                        'options' => ['*106#', '*100#', '*999#', '*555#'],
                        'correct_answer' => 0,
                        'explanation' => 'Dialing *106# displays every mobile number registered under your National ID so you can spot unauthorized SIMs.',
                    ],
                    [
                        'question' => 'Copying an AI-generated essay word-for-word without verification or attribution is acceptable academic practice.',
                        'type' => 'true-false',
                        'options' => ['True', 'False'],
                        'correct_answer' => 1,
                        'explanation' => 'False. Submitting unverified raw AI output as your own work violates academic integrity and risks fabricated citations.',
                    ],
                    [
                        'question' => 'Which shortcode is used in Tanzania to report scam SMS and fraudulent mobile numbers?',
                        'type' => 'multiple-choice',
                        'options' => ['15040', '911', '10200', '11223'],
                        'correct_answer' => 0,
                        'explanation' => 'Forwarding scam messages or numbers to 15040 reports them to TCRA for blocking.',
                    ],
                ],
            ],
        ];
    }

    private function moduleThree(): array
    {
        return [
            'title' => 'Module 3: Digital Learning and Study Skills',
            'description' => 'Develop lifelong digital learning habits, weekly study timetables, Cornell/Outline/Mind-map note-taking, SQ3R reading, digital library research, and SMART career planning.',
            'xp_points' => 90,
            'lessons' => [
                [
                    'title' => 'Sub-Topic 3.1: Lifelong Learning in the Digital Era',
                    'lesson_type' => 'rich_page',
                    'duration' => 15,
                    'description' => 'Growth mindset, self-directed learning, and continuous upskilling through MOOCs and ODL platforms.',
                    'content_text' => '<h4>Becoming a Self-Directed Digital Learner</h4><p>Open and Distance Learning (ODL) empowers you to learn continuously while balancing work and family. Successful digital learners set weekly milestones, engage actively in forums, and apply concepts immediately.</p>',
                ],
                [
                    'title' => 'Sub-Topic 3.2: Study Habits, Time Management & Digital Calendars',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Time-blocking, Pomodoro sprints, managing distractions, and building a realistic weekly study calendar.',
                    'content_text' => '<h4>Time-Blocking Your Study Week</h4><p>Schedule fixed recurring study blocks in Google Calendar or Outlook with reminders 15 minutes before each session. Silence non-essential social notifications during study blocks.</p>',
                ],
                [
                    'title' => 'Sub-Topic 3.3: Note-Taking (Cornell, Outline, Mind-Map) & SQ3R Reading',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Structured digital note-taking methods and active reading for exam retention.',
                    'content_text' => '<h4>SQ3R Active Reading Method</h4><ol><li><strong>Survey:</strong> Skim headings, outcomes, and summaries first.</li><li><strong>Question:</strong> Turn headings into questions you want answered.</li><li><strong>Read:</strong> Read actively to answer your questions.</li><li><strong>Recite:</strong> Summarize key points in your own words.</li><li><strong>Review:</strong> Revisit your Cornell cues 24 hours and 7 days later.</li></ol>',
                ],
                [
                    'title' => 'Sub-Topic 3.4: Independent Learning & Digital Libraries',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Navigating OUT digital library, Google Scholar, Open Educational Resources (OER), and citation tools.',
                    'content_text' => '<h4>Trusted Academic Knowledge Sources</h4><p>Use the <strong>OUT Institutional Repository</strong>, <strong>Google Scholar</strong>, <strong>DOAJ</strong>, and <strong>OpenStax</strong> to access peer-reviewed textbooks and journal articles freely and legally.</p>',
                ],
                [
                    'title' => 'Sub-Topic 3.5: Personal Learning & Career Plan (SMART Goals)',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Designing Specific, Measurable, Achievable, Relevant, and Time-bound (SMART) learning goals.',
                    'content_text' => '<h4>SMART Goal Framework</h4><ul><li><strong>S</strong>pecific — Clear skill or certification target.</li><li><strong>M</strong>easurable — Concrete milestone (e.g., pass all 6 modules with 80%+).</li><li><strong>A</strong>chievable — Realistic with your available hours.</li><li><strong>R</strong>elevant — Aligned with your academic or career path.</li><li><strong>T</strong>ime-bound — Clear target completion date.</li></ul>',
                ],
                [
                    'title' => 'Interactive Data Table: Note-Taking Method Comparison',
                    'lesson_type' => 'table',
                    'duration' => 10,
                    'description' => 'Compare Cornell, Outline, and Mind-Map methods and add your preferred digital app.',
                    'interactive_config' => [
                        'activity_type' => 'table',
                        'columns' => ['Method', 'Best Used For', 'Recommended Digital App'],
                        'rows' => [
                            ['Cornell Method', 'Exam revision & active recall cues', 'OneNote / Google Docs table'],
                            ['Outline Method', 'Structured lectures & hierarchical modules', 'Notion / Word'],
                            ['Mind-Map', 'Brainstorming & linking complex ideas visually', 'Miro / Canva Whiteboard'],
                        ],
                    ],
                ],
                [
                    'title' => 'Practical Skills Checklist: Weekly Digital Study System',
                    'lesson_type' => 'checklist',
                    'duration' => 10,
                    'description' => 'Verify your study routine is set up for success.',
                    'interactive_config' => [
                        'activity_type' => 'checklist',
                        'items' => [
                            'Created at least 3 recurring weekly study blocks in a digital calendar',
                            'Practiced the SQ3R method on one reading passage',
                            'Prepared one set of Cornell notes with summary and review questions',
                            'Written 2 SMART learning goals with concrete deadlines',
                        ],
                    ],
                ],
            ],
            'assignment' => [
                'title' => 'Practical Activity 3: Personal SMART Learning Plan & Weekly Timetable',
                'description' => 'Create a 1-page SMART Learning & Career Plan paired with your weekly digital study schedule.',
                'instructions' => 'Draft 3 SMART learning goals for the next 6 months and attach a screenshot or PDF of your weekly study calendar showing dedicated learning, revision, and rest blocks.',
                'max_score' => 100,
                'rubric' => [
                    ['criterion' => 'SMART Criteria Completeness', 'points' => 60, 'description' => 'All 3 goals are Specific, Measurable, Achievable, Relevant, and Time-bound.'],
                    ['criterion' => 'Realistic Weekly Schedule', 'points' => 40, 'description' => 'Balanced digital timetable with clear study blocks.'],
                ],
            ],
            'quiz' => [
                'title' => 'Module 3 Self-Assessment Quiz: Digital Study Skills',
                'description' => 'Check your understanding of SQ3R, Cornell notes, and SMART goal setting.',
                'passing_score' => 60,
                'time_limit' => 15,
                'questions' => [
                    [
                        'question' => 'In the SQ3R reading strategy, what does the "R" immediately following "Read" stand for?',
                        'type' => 'multiple-choice',
                        'options' => ['Recite', 'Repeat', 'Rewrite', 'Remember'],
                        'correct_answer' => 0,
                        'explanation' => 'SQ3R stands for Survey, Question, Read, Recite, and Review.',
                    ],
                    [
                        'question' => 'Which letter in SMART ensures a goal has a clear deadline?',
                        'type' => 'multiple-choice',
                        'options' => ['Specific', 'Measurable', 'Relevant', 'Time-bound'],
                        'correct_answer' => 3,
                        'explanation' => 'Time-bound establishes a concrete target date for completion.',
                    ],
                ],
            ],
        ];
    }

    private function moduleFour(): array
    {
        return [
            'title' => 'Module 4: Digital Financial Skills',
            'description' => 'Understand income & expenses (needs vs wants), spreadsheet budgeting (=SUM), saving via mobile money/banks/VICOBA/UTT AMIS, and avoiding financial scams, pyramid schemes, SIM-swap fraud, and betting traps.',
            'xp_points' => 100,
            'lessons' => [
                [
                    'title' => 'Sub-Topic 4.1: Income, Expenses & Needs vs. Wants',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Tracking cash flow and distinguishing essential needs from discretionary wants.',
                    'content_text' => '<h4>Mastering Cash Flow</h4><p><strong>Needs</strong> are essentials required for living and studying (food, housing, tuition, transport, healthcare). <strong>Wants</strong> are non-essential upgrades (impulse fashion, frequent dining out, luxury gadgets). Tracking every shilling reveals where money leaks.</p>',
                ],
                [
                    'title' => 'Sub-Topic 4.2: Personal Budgeting with Excel (=SUM) & SMART Financial Goals',
                    'lesson_type' => 'rich_page',
                    'duration' => 25,
                    'description' => 'Applying the 50/30/20 rule and automating monthly budgets in Excel or Google Sheets.',
                    'content_text' => '<h4>Spreadsheet Budgeting Formula</h4><p>List monthly income at the top, categorize Needs, Wants, and Savings below, and compute totals dynamically using <code>=SUM(B2:B10)</code> and remaining balance via <code>=B1-B11</code>. Pay yourself (savings) first when income arrives.</p>',
                ],
                [
                    'title' => 'Sub-Topic 4.3: Saving via Mobile Money, Banks, VICOBA & UTT AMIS',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Comparing regulated savings & investment options in Tanzania.',
                    'content_text' => '<h4>Regulated Savings Channels in Tanzania</h4><ul><li><strong>Mobile Money Savings Wallets</strong> (M-Pawa, Tigo Pesa/Mixx by Yas, Airtel Money) for convenient micro-saving.</li><li><strong>Commercial Banks &amp; SACCOS</strong> for structured deposits and emergency funds.</li><li><strong>VICOBA</strong> community savings groups with transparent governance.</li><li><strong>UTT AMIS Collective Investment Schemes</strong> (Umoja, Wekeza Maisha, Liquid Fund) regulated by CMSA for long-term wealth building.</li></ul>',
                ],
                [
                    'title' => 'Sub-Topic 4.4: Avoiding Financial Scams, Pyramid Schemes, SIM-Swap & Betting',
                    'lesson_type' => 'rich_page',
                    'duration' => 25,
                    'description' => 'Recognizing fraud red flags and protecting mobile money accounts.',
                    'content_text' => '<h4>Top Digital Financial Red Flags</h4><ul><li><strong>"Guaranteed double your money in 48 hours":</strong> Classic Ponzi/pyramid scheme.</li><li><strong>Fake "wrong transaction" SMS + urgent call:</strong> Always verify your real balance via official USSD menu before refunding anything.</li><li><strong>SIM-Swap Fraud:</strong> Never share OTP codes or mobile money PINs with anyone claiming to be telecom support.</li><li><strong>Online Betting Addiction:</strong> Sports betting is mathematically tilted toward the house — never treat betting as an investment or income strategy.</li></ul>',
                ],
                [
                    'title' => 'Interactive Data Table: Monthly Student Budget Planner (TZS)',
                    'lesson_type' => 'table',
                    'duration' => 15,
                    'description' => 'Edit the rows below to model your own monthly income, needs, wants, and savings.',
                    'interactive_config' => [
                        'activity_type' => 'table',
                        'columns' => ['Budget Item', 'Category (Need / Want / Saving)', 'Planned Amount (TZS)'],
                        'rows' => [
                            ['Tuition / Study Data Bundle', 'Need', '60,000'],
                            ['Food & Essentials', 'Need', '150,000'],
                            ['Transport', 'Need', '45,000'],
                            ['Emergency Fund (UTT Liquid / Bank)', 'Saving', '50,000'],
                            ['Entertainment & Dining Out', 'Want', '30,000'],
                        ],
                    ],
                ],
                [
                    'title' => 'Interactive Game: Financial Scam-Spotter Flashcards',
                    'lesson_type' => 'interactive',
                    'duration' => 10,
                    'description' => 'Flip each scenario card to see the safest response.',
                    'interactive_config' => [
                        'activity_type' => 'flashcards',
                        'cards' => [
                            ['front' => 'Someone sends a fake M-Pesa SMS saying they sent TZS 100,000 by mistake and begs for an instant refund.', 'back' => 'Check your official balance via USSD first. Never trust a forwarded text message alone.'],
                            ['front' => 'A WhatsApp group promises 50% weekly profit if you recruit 3 friends.', 'back' => 'Pyramid/Ponzi scheme! Do not invest and leave the group immediately.'],
                            ['front' => 'A caller claiming to be from your telecom asks for your 4-digit OTP to "upgrade your SIM".', 'back' => 'Hang up immediately — it is a SIM-swap attempt. Telecoms never ask for your PIN or OTP.'],
                        ],
                    ],
                ],
            ],
            'assignment' => [
                'title' => 'Case Study Assignment 4: Aisha\'s Monthly Budget & Savings Recovery Plan',
                'description' => 'Analyze Aisha\'s monthly cash flow, build a balanced Excel/Sheets budget with =SUM, and recommend a safe saving channel.',
                'instructions' => "Aisha earns TZS 450,000 per month and runs out of money by week 3 due to unplanned spending and small loans.\n1. Create a structured Excel/Google Sheets budget categorizing Needs, Wants, and at least 10% Savings using =SUM.\n2. Recommend one regulated Tanzanian saving option (Bank, SACCOS, or UTT AMIS) and explain why it fits her goal.",
                'max_score' => 100,
                'rubric' => [
                    ['criterion' => 'Balanced Spreadsheet Budget (=SUM)', 'points' => 50, 'description' => 'Accurate formulas with income >= expenses + savings.'],
                    ['criterion' => 'Savings & Scam-Protection Advice', 'points' => 50, 'description' => 'Practical, realistic guidance grounded in Module 4.'],
                ],
            ],
            'quiz' => [
                'title' => 'Module 4 Self-Assessment Quiz: Digital Financial Skills',
                'description' => 'Review budgeting, saving channels, and digital fraud prevention from the OUT/IEMT manual.',
                'passing_score' => 60,
                'time_limit' => 20,
                'questions' => [
                    [
                        'question' => 'What is the primary difference between a Need and a Want in personal budgeting?',
                        'type' => 'multiple-choice',
                        'options' => [
                            'Needs are essential for survival and core obligations; wants are discretionary lifestyle upgrades',
                            'Wants are always cheaper than needs',
                            'Needs should only be paid after entertainment',
                            'There is no difference between needs and wants',
                        ],
                        'correct_answer' => 0,
                        'explanation' => 'Prioritizing needs and savings before wants prevents debt and cash-flow shortages.',
                    ],
                    [
                        'question' => 'An investment scheme promising guaranteed 100% profit in 3 days if you recruit new members is a legitimate savings account.',
                        'type' => 'true-false',
                        'options' => ['True', 'False'],
                        'correct_answer' => 1,
                        'explanation' => 'False. Unrealistic guaranteed returns paired with recruitment pressure are classic hallmarks of a pyramid/Ponzi scheme.',
                    ],
                    [
                        'question' => 'What should you do FIRST if you receive an SMS claiming someone sent you mobile money by mistake?',
                        'type' => 'multiple-choice',
                        'options' => [
                            'Check your actual mobile money balance directly via official USSD/app',
                            'Send the money back immediately to be polite',
                            'Share your PIN so they can reverse it',
                            'Click the link inside the SMS',
                        ],
                        'correct_answer' => 0,
                        'explanation' => 'Scammers forge SMS headers; checking your real balance via official USSD confirms whether funds actually arrived.',
                    ],
                ],
            ],
        ];
    }

    private function moduleFive(): array
    {
        return [
            'title' => 'Module 5: Cybersecurity and Online Safety',
            'description' => 'Build strong password & 2FA defenses, spot phishing and social engineering, browse safely on public Wi-Fi, and secure mobile devices with an incident response plan.',
            'xp_points' => 100,
            'lessons' => [
                [
                    'title' => 'Sub-Topic 5.1: Passwords, Passphrases & Two-Factor Authentication (2FA)',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Creating unbreakable passphrases, avoiding password reuse, and enabling app-based 2FA.',
                    'content_text' => '<h4>Account Defense Basics</h4><ul><li>Use a unique <strong>12–16 character passphrase</strong> per account (e.g., <code>Kilimanjaro!Coffee#2026</code>).</li><li>Never reuse your email password on social media or shopping sites.</li><li>Enable <strong>2FA</strong> (Authenticator app or SMS) on email, banking, and LMS accounts.</li></ul>',
                ],
                [
                    'title' => 'Sub-Topic 5.2: Phishing, Smishing & Social Engineering',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Detecting spoofed sender addresses, urgent threats, and fake login portals.',
                    'content_text' => '<h4>How to Spot a Phishing Attempt</h4><ul><li>Urgent fear triggers ("Your account will be closed in 1 hour!").</li><li>Misspelled domains (e.g., <code>out-ac-tz-verify.com</code> instead of <code>out.ac.tz</code>).</li><li>Unexpected attachments or requests for PINs, passwords, or OTP codes.</li></ul>',
                ],
                [
                    'title' => 'Sub-Topic 5.3: Safe Browsing, HTTPS & Public Wi-Fi Precautions',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Verifying HTTPS padlocks, avoiding rogue hotspots, and safe file downloads.',
                    'content_text' => '<h4>Public Wi-Fi Safety Rules</h4><p>Avoid logging into mobile banking or sensitive portals on open cafe/airport Wi-Fi without a trusted VPN or your own mobile data hotspot. Verify <code>https://</code> before entering credentials.</p>',
                ],
                [
                    'title' => 'Sub-Topic 5.4: Securing Mobile Devices & Incident Response',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Screen locks, SIM PINs, app permissions, Find My Device, and rapid steps after a breach.',
                    'content_text' => '<h4>If Your Account or Phone Is Compromised</h4><ol><li>Change passwords immediately from a clean device (start with email &amp; banking).</li><li>Contact your mobile operator to freeze a stolen SIM and report fraud to <code>15040</code>.</li><li>Enable remote lock/wipe via Find My Device (Android) or Find My (iOS).</li><li>Review active sessions and revoke unknown devices.</li></ol>',
                ],
                [
                    'title' => 'Final Cyber Safety Checklist: Hardening Your Digital Life',
                    'lesson_type' => 'checklist',
                    'duration' => 15,
                    'description' => 'Complete every security checkpoint from Module 5 of the OUT/IEMT manual.',
                    'interactive_config' => [
                        'activity_type' => 'checklist',
                        'items' => [
                            'Updated email and LMS passwords to unique 12+ character passphrases',
                            'Enabled Two-Factor Authentication (2FA) on primary email & social accounts',
                            'Set a strong PIN/biometric screen lock and SIM PIN on smartphone',
                            'Checked registered SIM cards using *106#',
                            'Enabled automatic OS updates and verified app permissions',
                            'Enabled Find My Device / remote lock on smartphone',
                        ],
                    ],
                ],
                [
                    'title' => 'Module 5 Discussion Forum: Real-World Phishing & Scam Encounters',
                    'lesson_type' => 'forum',
                    'duration' => 10,
                    'description' => 'Share a suspicious message you encountered and explain the clue that exposed it.',
                    'interactive_config' => [
                        'activity_type' => 'forum',
                        'prompt' => 'Describe one phishing email, SMS, or WhatsApp scam you have seen (remove any personal info) and list the exact red flags that gave it away.',
                    ],
                ],
            ],
            'assignment' => [
                'title' => 'Practical Activity 5: Personal Cybersecurity Audit & Incident Response Card',
                'description' => 'Produce a 1-page personal security audit and emergency response checklist.',
                'instructions' => 'Document 5 security upgrades you applied to your devices/accounts (without writing any actual passwords!) and create a 5-step Emergency Incident Response card for a lost phone or hijacked account.',
                'max_score' => 100,
                'rubric' => [
                    ['criterion' => 'Device & Account Hardening Plan', 'points' => 50, 'description' => 'Covers passphrases, 2FA, updates, and SIM/device locks safely.'],
                    ['criterion' => 'Incident Response Readiness', 'points' => 50, 'description' => 'Clear ordered steps including password reset, SIM freeze, and reporting.'],
                ],
            ],
            'quiz' => [
                'title' => 'Module 5 Cyber Safety Quiz',
                'description' => 'Test your readiness against phishing, weak passwords, and public Wi-Fi risks.',
                'passing_score' => 70,
                'time_limit' => 15,
                'questions' => [
                    [
                        'question' => 'Which password is the strongest?',
                        'type' => 'multiple-choice',
                        'options' => ['12345678', 'password2026', 'Serengeti!Sunrise#94', 'john1998'],
                        'correct_answer' => 2,
                        'explanation' => 'Long passphrases mixing uppercase, lowercase, numbers, and symbols resist brute-force cracking.',
                    ],
                    [
                        'question' => 'Using the same password across your email, mobile banking, and social media accounts is safe as long as it is long.',
                        'type' => 'true-false',
                        'options' => ['True', 'False'],
                        'correct_answer' => 1,
                        'explanation' => 'False. If one site suffers a data breach, attackers try that same password everywhere ("credential stuffing").',
                    ],
                    [
                        'question' => 'What is the safest network to use when logging into mobile banking while traveling?',
                        'type' => 'multiple-choice',
                        'options' => [
                            'Your own cellular mobile data connection (or a trusted VPN)',
                            'An unlocked public cafe Wi-Fi network',
                            'A stranger\'s open hotspot',
                            'Any free Wi-Fi with no password',
                        ],
                        'correct_answer' => 0,
                        'explanation' => 'Open public Wi-Fi networks can be monitored by attackers; cellular data or a reputable VPN protects sensitive logins.',
                    ],
                ],
            ],
        ];
    }

    private function moduleSix(): array
    {
        return [
            'title' => 'Module 6: Digital Skills for Personal Development and Communication',
            'description' => 'Strengthen self-awareness & online identity, 7-step decision-making & 5 Whys, digital communication & teamwork, managing peer pressure, and emotional resilience (RESET model & healthy screen time).',
            'xp_points' => 100,
            'lessons' => [
                [
                    'title' => 'Sub-Topic 6.1: Self-Awareness, Personal Values & Online Identity',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Aligning your online reputation with your long-term academic and professional values.',
                    'content_text' => '<h4>Intentional Online Identity</h4><p>Audit your public profiles once a semester: ensure your profile photo, bio, and public posts reflect the integrity and professionalism you want employers and collaborators to see.</p>',
                ],
                [
                    'title' => 'Sub-Topic 6.2: Structured Decision-Making (7-Step Process & 5 Whys)',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Solving root problems systematically instead of reacting impulsively.',
                    'content_text' => '<h4>7-Step Decision Process</h4><ol><li>Define the real problem (use the <strong>5 Whys</strong> technique).</li><li>Gather reliable facts.</li><li>Brainstorm alternatives.</li><li>Weigh pros, cons, and risks.</li><li>Choose the best option.</li><li>Take action.</li><li>Review the outcome and learn.</li></ol>',
                ],
                [
                    'title' => 'Sub-Topic 6.3: Digital Communication, Active Listening & Teamwork',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Clear written tone, avoiding ALL CAPS misunderstandings, and reliable team collaboration.',
                    'content_text' => '<h4>Communicating Clearly Online</h4><p>Text messages lack facial expressions and voice tone. Be concise, polite, and explicit about deadlines and next steps. Summarize agreements in writing after group calls.</p>',
                ],
                [
                    'title' => 'Sub-Topic 6.4: Managing Online & Offline Peer Pressure',
                    'lesson_type' => 'rich_page',
                    'duration' => 15,
                    'description' => 'Assertive refusal skills and protecting your focus from social media comparison traps.',
                    'content_text' => '<h4>Healthy Boundaries</h4><p>Social media shows curated highlights, not real daily struggles. Practice assertive boundaries ("No, that doesn\'t align with my goals right now") and mute accounts that trigger anxiety or unhealthy pressure.</p>',
                ],
                [
                    'title' => 'Sub-Topic 6.5: Resilience (RESET Model) & Healthy Screen-Time Habits',
                    'lesson_type' => 'rich_page',
                    'duration' => 20,
                    'description' => 'Bouncing back from setbacks with the RESET model and establishing screen-free recovery zones.',
                    'content_text' => '<h4>The RESET Resilience Model</h4><ul><li><strong>R — Recognize</strong> stress or setback early without denial.</li><li><strong>E — Evaluate</strong> what is within your control.</li><li><strong>S — Seek Support</strong> from mentors, peers, or family.</li><li><strong>E — Execute</strong> one small constructive next step.</li><li><strong>T — Track &amp; Reflect</strong> on lessons learned.</li></ul>',
                ],
                [
                    'title' => 'Collaborative Board: Personal Action Commitment & RESET Strategy',
                    'lesson_type' => 'board',
                    'duration' => 15,
                    'description' => 'Organize your personal digital habits into Stop, Start, and Sustain columns.',
                    'interactive_config' => [
                        'activity_type' => 'board',
                        'prompt' => 'Map your personal digital wellbeing commitments across the three columns.',
                        'columns' => ['Stop Doing', 'Start Doing', 'Keep Sustaining'],
                        'notes' => [
                            ['column' => 'Stop Doing', 'text' => 'Late-night doomscrolling before sleep'],
                            ['column' => 'Start Doing', 'text' => 'Weekly digital calendar review every Sunday evening'],
                            ['column' => 'Keep Sustaining', 'text' => 'Backing up coursework and using 2FA on all accounts'],
                        ],
                    ],
                ],
            ],
            'assignment' => [
                'title' => 'Capstone Commitment 6: My Personal Digital Action Plan',
                'description' => 'Write a concise 1-page Personal Action Commitment synthesizing all 6 modules of the OUT/IEMT manual.',
                'instructions' => 'Commit to 1 concrete action from each of the 6 modules (Computer Skills, Ethics/E-Services, Study Skills, Financial Skills, Cybersecurity, and Personal Development) with a 30-day review date.',
                'max_score' => 100,
                'rubric' => [
                    ['criterion' => 'Coverage of All 6 Modules', 'points' => 60, 'description' => 'Concrete, personal action item for each module.'],
                    ['criterion' => 'Measurable 30-Day Review Plan', 'points' => 40, 'description' => 'Clear accountability and self-check metrics.'],
                ],
            ],
            'quiz' => [
                'title' => 'Module 6 Self-Assessment Quiz: Communication & Resilience',
                'description' => 'Verify your mastery of decision-making, digital communication, and the RESET resilience model.',
                'passing_score' => 60,
                'time_limit' => 15,
                'questions' => [
                    [
                        'question' => 'Why is the "5 Whys" technique useful during structured decision-making?',
                        'type' => 'multiple-choice',
                        'options' => [
                            'It helps uncover the root cause of a problem instead of treating only surface symptoms',
                            'It delays making a decision indefinitely',
                            'It replaces the need for gathering facts',
                            'It is only used in spreadsheet formulas',
                        ],
                        'correct_answer' => 0,
                        'explanation' => 'Asking "why" repeatedly exposes the underlying root cause so your solution actually fixes the issue.',
                    ],
                    [
                        'question' => 'In digital messaging, typing an entire paragraph in ALL CAPS is generally interpreted as shouting or aggressive tone.',
                        'type' => 'true-false',
                        'options' => ['True', 'False'],
                        'correct_answer' => 0,
                        'explanation' => 'True. Because text lacks vocal tone, ALL CAPS reads as shouting in professional communication.',
                    ],
                ],
            ],
        ];
    }
}
