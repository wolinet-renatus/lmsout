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
     * Seed the official OUT / IEMT Short-Course Module:
     * "Module 1: Digital Literacy and Essential Computer Skills"
     * with 8 Sub-Topics, Learning Outcomes, Practical Activities,
     * Self-Assessment (Section A Quiz + Section B Checklist), and Key Terms.
     */
    public function run(): void
    {
        $instructorId = User::where('role', 'instructor')->value('id') ?? 2;
        $category = CourseCategory::where('name', 'Education & Teaching')->first()
            ?? CourseCategory::first();
        $language = CourseLanguage::where('name', 'like', '%English%')->first()
            ?? CourseLanguage::first();

        DB::transaction(function () use ($instructorId, $category, $language) {
            $course = Course::updateOrCreate(
                ['title' => 'Module 1: Digital Literacy and Essential Computer Skills'],
                [
                    'instructor_id' => $instructorId,
                    'course_type' => 'academic',
                    'delivery_mode' => 'online',
                    'duration_label' => '4 Weeks (Self-Paced Short Course)',
                    'description' => '<p><strong>The Open University of Tanzania (OUT) — Institute of Educational and Management Technologies (IEMT)</strong></p><p>This foundational short-course module equips learners with essential digital literacy and practical computer skills for modern study, workplace productivity, and safe online collaboration. It covers computer fundamentals, operating systems, file and folder management, internet and email, MS Office and Google Workspace, online collaboration, digital productivity tools, and effective device care.</p>',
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
                    'tags' => 'Digital Literacy, Computer Skills, OUT, IEMT, MS Office, Google Workspace, Internet, Email',
                    'objectives' => json_encode([
                        'Explain the basic components, functions, and types of computers and digital devices',
                        'Operate a computer using common operating system features and desktop environments',
                        'Create, organize, save, rename, copy, back up, and manage files and folders effectively',
                        'Use the internet, web browsers, search engines, and email for academic and professional communication',
                        'Prepare documents, spreadsheets, and presentations using Microsoft Office and Google Workspace',
                        'Collaborate online using shared documents, cloud storage, and virtual meeting tools',
                        'Use digital productivity tools to plan study schedules, organize notes, and improve learning efficiency',
                        'Apply safe, responsible, and effective practices when using computers, smartphones, and tablets',
                    ]),
                    'requirements' => json_encode([
                        'Access to a desktop computer, laptop, tablet, or smartphone',
                        'Basic reading comprehension in English (no prior computer experience required)',
                    ]),
                    'status' => 'published',
                ]
            );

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

            // Single Comprehensive Module 1 with 8 Sub-Topics + Assessments + Key Terms
            $module = CourseTopic::create([
                'course_id' => $course->id,
                'title' => 'Module 1: Digital Literacy and Essential Computer Skills',
                'description' => "OUT/IEMT Short-Course Module covering 8 structured Sub-Topics (1.1 Computer Fundamentals through 1.8 Effective Use of Digital Devices), Practical Activities, Self-Assessment (Section A & B), and Key Terms.",
                'is_free' => true,
                'price' => 0,
                'order' => 1,
                'xp_points' => 100,
            ]);

            $subTopics = [
                [
                    'title' => 'Sub-Topic 1.1: Computer Fundamentals & Basic Terminology',
                    'description' => 'Four basic functions of a computer, hardware vs software, device types, and CPU/RAM/ROM.',
                    'duration' => '20',
                    'is_preview' => true,
                    'content' => '<h4>Learning Focus</h4><p><strong>Digital literacy</strong> is the ability to use digital technologies safely, critically, and effectively to find, create, evaluate, and communicate information.</p>'
                        . '<h5>Four Basic Functions of a Computer</h5><ul><li><strong>Input:</strong> Entering data via keyboard, mouse, microphone, or scanner.</li><li><strong>Processing:</strong> Transforming data into information via the CPU.</li><li><strong>Storage:</strong> Keeping data in RAM (temporary) or SSD/HDD/Cloud (permanent).</li><li><strong>Output:</strong> Displaying or producing results via monitor, speakers, or printer.</li></ul>'
                        . '<h5>Hardware vs. Software</h5><p><strong>Hardware</strong> refers to physical components you can touch. <strong>Software</strong> consists of programs and instructions: <em>System Software</em> (Windows, macOS, Linux, Android, iOS) and <em>Application Software</em> (Word, Excel, browsers, LMS).</p>'
                        . '<h5>Practical Activity 1.1.7: Know Your Computer</h5><p>Inspect the device you are using right now. List 3 input devices, 2 output devices, its operating system, and check its RAM and storage capacity.</p>',
                ],
                [
                    'title' => 'Sub-Topic 1.2: Operating Systems & Desktop Environments',
                    'description' => 'How an OS sits between hardware and user, 7 core OS functions, and desktop navigation.',
                    'duration' => '20',
                    'is_preview' => false,
                    'content' => '<h4>What Is an Operating System (OS)?</h4><p>An OS manages hardware resources and provides the graphical user interface (GUI) for running applications. Common examples include <strong>Windows, macOS, Linux, Android, and iOS</strong>.</p>'
                        . '<h5>Seven Main Functions of an OS</h5><ol><li>Processor (CPU) management</li><li>Memory (RAM) management</li><li>File and folder management</li><li>Device &amp; driver management</li><li>User interface &amp; multitasking</li><li>Security &amp; user account control</li><li>Network connectivity</li></ol>'
                        . '<h5>Practical Activity 1.2.7: Operate a Computer</h5><p>Power on cleanly, open two applications side-by-side, switch between windows using <code>Alt+Tab</code> (or <code>Cmd+Tab</code>), adjust display brightness/volume, and shut down properly.</p>',
                ],
                [
                    'title' => 'Sub-Topic 1.3: File & Folder Management and Backups',
                    'description' => 'Files, folders, file extensions (.docx, .pdf, .xlsx), study folder hierarchies, shortcuts, and 3-2-1 backups.',
                    'duration' => '20',
                    'is_preview' => false,
                    'content' => '<h4>Files, Folders &amp; Extensions</h4><p>A <strong>file</strong> is information saved under a specific name and extension (e.g., <code>.docx</code>, <code>.pdf</code>, <code>.xlsx</code>, <code>.pptx</code>, <code>.mp4</code>). A <strong>folder</strong> is a container used to organize related files.</p>'
                        . '<h5>Essential Keyboard Shortcuts</h5><ul><li><code>Ctrl + C</code> / <code>Ctrl + V</code> — Copy / Paste</li><li><code>Ctrl + X</code> — Cut (Move)</li><li><code>Ctrl + Z</code> — Undo</li><li><code>Ctrl + S</code> — Save</li><li><code>Ctrl + F</code> — Find</li></ul>'
                        . '<h5>File Storage &amp; Backup Habits</h5><p>Store active coursework in clearly named folders (e.g., <code>OUT_Digital_Literacy/Module_1/</code>) and keep backups across local storage, external USB drives, and cloud drives (Google Drive / OneDrive).</p>',
                ],
                [
                    'title' => 'Sub-Topic 1.4: Internet, Smart Search & Professional Email',
                    'description' => 'Browser vs search engine, academic search operators, source evaluation, and email etiquette.',
                    'duration' => '25',
                    'is_preview' => false,
                    'content' => '<h4>Web Browser vs. Search Engine</h4><p>A <strong>browser</strong> (Chrome, Edge, Safari, Firefox) opens web pages. A <strong>search engine</strong> (Google, Bing, Google Scholar) indexes and locates pages across the web.</p>'
                        . '<h5>Search Smarter: General to Specific</h5><ul><li>Use exact phrases in quotes: <code>"digital literacy Tanzania"</code></li><li>Filter by domain or file type: <code>site:out.ac.tz</code> or <code>filetype:pdf</code></li><li>Evaluate credibility: Author, Date, Evidence, and Official Domain (<code>.ac.tz</code>, <code>.edu</code>, <code>.gov</code>).</li></ul>'
                        . '<h5>Anatomy of a Professional Email</h5><p>Include a clear <strong>Subject</strong>, polite <strong>Salutation</strong>, concise <strong>Body</strong>, appropriate <strong>Attachment</strong> (referenced in text), and formal <strong>Sign-off</strong>. Never share passwords or click suspicious links.</p>',
                ],
                [
                    'title' => 'Sub-Topic 1.5: Microsoft Office & Google Workspace',
                    'description' => 'Word/Docs formatting, Excel/Sheets formulas (=SUM, =AVERAGE), and PowerPoint/Slides design.',
                    'duration' => '25',
                    'is_preview' => false,
                    'content' => '<h4>Three Tool Pairs for Academic Work</h4>'
                        . '<ul><li><strong>Word Processing (MS Word / Google Docs):</strong> Headings, styles, page numbers, spell check, and PDF export.</li><li><strong>Spreadsheets (MS Excel / Google Sheets):</strong> Cells, rows, columns, and formulas such as <code>=SUM(B2:B6)</code>, <code>=AVERAGE(B2:B6)</code>, <code>=MIN()</code>, and <code>=MAX()</code>.</li><li><strong>Presentations (MS PowerPoint / Google Slides):</strong> Clean layouts, 6x6 rule (short bullet points), high-contrast text, and meaningful visuals.</li></ul>',
                ],
                [
                    'title' => 'Sub-Topic 1.6: Online Collaboration & Virtual Meetings',
                    'description' => 'Shared cloud documents, version history, commenting, and video-conferencing etiquette.',
                    'duration' => '20',
                    'is_preview' => false,
                    'content' => '<h4>Collaborating Anywhere</h4><p>Cloud tools (Google Drive, Microsoft 365, LMSOUT Discussions) enable real-time co-editing, inline comments, and automatic version history.</p>'
                        . '<h5>Online Meeting Etiquette</h5><ul><li>Mute your microphone when not speaking.</li><li>Use a quiet space, clear camera framing, and professional chat messages.</li><li>Test audio and internet connection 5 minutes before joining.</li></ul>',
                ],
                [
                    'title' => 'Sub-Topic 1.7: Digital Productivity Tools & Study Routines',
                    'description' => 'Calendars, task managers, note-taking apps, citation tools, and building a weekly digital study routine.',
                    'duration' => '15',
                    'is_preview' => false,
                    'content' => '<h4>Five Kinds of Digital Productivity Tools</h4><ol><li><strong>Calendars &amp; Timetables</strong> (Google Calendar, Outlook)</li><li><strong>To-Do &amp; Task Managers</strong> (Tasks, Trello, Notion)</li><li><strong>Digital Note-Taking</strong> (OneNote, Google Keep, Notion)</li><li><strong>Cloud Storage &amp; Sync</strong> (Drive, OneDrive)</li><li><strong>Focus &amp; Time-Management Timers</strong> (Pomodoro technique: 25 min focus / 5 min break)</li></ol>',
                ],
                [
                    'title' => 'Sub-Topic 1.8: Effective, Safe & Responsible Use of Digital Devices',
                    'description' => 'Choosing the right device, updates, strong passwords, 2FA, malware protection, and digital wellbeing.',
                    'duration' => '20',
                    'is_preview' => false,
                    'content' => '<h4>Digital Safety &amp; Device Protection</h4><ul><li>Use strong, unique passwords (12+ characters) and enable <strong>Two-Factor Authentication (2FA)</strong>.</li><li>Keep your OS and antivirus software updated.</li><li>Avoid phishing links and unverified USB drives.</li><li>Practice ergonomic posture, screen-break habits (20-20-20 rule), and respectful digital citizenship.</li></ul>',
                ],
            ];

            $order = 1;
            foreach ($subTopics as $sub) {
                Lesson::create([
                    'course_topic_id' => $module->id,
                    'title' => $sub['title'],
                    'lesson_type' => 'rich_page',
                    'description' => $sub['description'],
                    'content_text' => $sub['content'],
                    'video_type' => 'rich_page',
                    'duration' => $sub['duration'],
                    'completion_rule' => 'view',
                    'xp_points' => 10,
                    'is_preview' => $sub['is_preview'],
                    'is_free' => true,
                    'order' => $order++,
                ]);
            }

            // Key Terms & Definitions
            Lesson::create([
                'course_topic_id' => $module->id,
                'title' => 'Key Terms & Definitions: Digital Literacy Glossary',
                'lesson_type' => 'rich_page',
                'description' => 'Essential vocabulary from Module 1 (Computer, Hardware, Software, OS, File, Folder, Search Engine, Cloud, Phishing).',
                'content_text' => '<h4>Key Terms and Definitions</h4><ul>'
                    . '<li><strong>Computer:</strong> An electronic device that accepts input, processes data, stores information, and produces output.</li>'
                    . '<li><strong>Hardware:</strong> Physical components of a computer system (CPU, RAM, monitor, keyboard).</li>'
                    . '<li><strong>Software:</strong> Programs and instructions that tell hardware what to do.</li>'
                    . '<li><strong>Operating System (OS):</strong> System software that manages hardware and runs applications.</li>'
                    . '<li><strong>File &amp; Folder:</strong> A named unit of saved information (file) and a container for organizing files (folder).</li>'
                    . '<li><strong>Search Engine vs. Browser:</strong> A browser opens web pages; a search engine indexes and finds pages.</li>'
                    . '<li><strong>Phishing:</strong> Fraudulent messages disguised as trusted sources to steal credentials or data.</li>'
                    . '<li><strong>Two-Factor Authentication (2FA):</strong> A second verification step beyond a password to secure an account.</li>'
                    . '</ul>',
                'video_type' => 'rich_page',
                'duration' => '10',
                'completion_rule' => 'view',
                'xp_points' => 5,
                'is_preview' => false,
                'is_free' => true,
                'order' => $order++,
            ]);

            // Self-Assessment Section B: Practical Skills Checklist
            Lesson::create([
                'course_topic_id' => $module->id,
                'title' => 'Self-Assessment Section B: Practical Digital Skills Checklist',
                'lesson_type' => 'workspace_checklist',
                'description' => 'Can you demonstrate each skill? Tick off every practical competency as you complete it.',
                'content_text' => '',
                'interactive_config' => [
                    'kind' => 'checklist',
                    'items' => [
                        ['label' => 'Identify computer hardware components (input, processing, storage, output)', 'done' => false],
                        ['label' => 'Open, switch between, and close applications cleanly', 'done' => false],
                        ['label' => 'Create and organize study folders with clear naming', 'done' => false],
                        ['label' => 'Save, rename, copy, move, and retrieve files', 'done' => false],
                        ['label' => 'Search for credible academic information online using specific keywords', 'done' => false],
                        ['label' => 'Compose and send a professional email with subject, greeting, and attachment', 'done' => false],
                        ['label' => 'Prepare a formatted document in MS Word or Google Docs', 'done' => false],
                        ['label' => 'Create a spreadsheet and perform basic calculations (=SUM, =AVERAGE)', 'done' => false],
                        ['label' => 'Prepare a short PowerPoint or Google Slides presentation', 'done' => false],
                        ['label' => 'Participate in an online meeting or collaborative document activity', 'done' => false],
                    ],
                ],
                'video_type' => 'rich_page',
                'duration' => '15',
                'completion_rule' => 'view',
                'xp_points' => 10,
                'is_preview' => false,
                'is_free' => true,
                'order' => $order++,
            ]);

            // Practical Activity Assignment
            Assignment::create([
                'course_topic_id' => $module->id,
                'title' => 'Practical Activities Portfolio (1.3.7, 1.4.10 & 1.5.7)',
                'description' => 'Complete the hands-on folder organization, academic search + email, and spreadsheet (=SUM) practical tasks.',
                'instructions' => "Complete these 3 practical tasks:\n1. Create a folder with your name on the desktop and save a formatted document titled 'My Goals'.\n2. Use a search engine to locate the official NECTA or OUT website and explain two checks that verify it is official.\n3. In Excel or Google Sheets, enter 5 subjects and marks and calculate the total using =SUM.\nUpload a screenshot or exported PDF of your work.",
                'max_score' => 100,
                'completion_rule' => 'manual',
                'xp_points' => 25,
                'order' => $order++,
            ]);

            // Self-Assessment Section A Quiz
            $quiz = Quiz::create([
                'course_topic_id' => $module->id,
                'title' => 'Module 1 Self-Assessment Quiz (Section A)',
                'description' => 'Assess your mastery of computer fundamentals, OS, file management, internet/email, Office tools, and digital safety.',
                'passing_score' => 60,
                'time_limit' => 20,
                'xp_points' => 25,
                'order' => $order++,
            ]);

            $questions = [
                [
                    'q' => 'Which sequence correctly represents the four basic functions of a computer?',
                    'opts' => ['Input -> Processing -> Storage -> Output', 'Output -> Storage -> Input -> Printing', 'Booting -> Browsing -> Downloading -> Closing', 'Hardware -> Cable -> Screen -> Keyboard'],
                    'ans' => 0,
                    'exp' => 'Every computer accepts input, processes data via the CPU, stores data/results, and produces output.',
                ],
                [
                    'q' => 'What is the difference between a web browser and a search engine?',
                    'opts' => [
                        'A browser is software that opens web pages, while a search engine indexes and finds pages on the web',
                        'They are identical terms for Wi-Fi routers',
                        'A search engine only works offline',
                        'A browser cannot display websites without Excel',
                    ],
                    'ans' => 0,
                    'exp' => 'Chrome/Safari/Firefox are browsers; Google/Bing are search engines.',
                ],
                [
                    'q' => 'Which Excel / Google Sheets formula adds the numbers in cells B2 through B6?',
                    'opts' => ['=ADD(B2:B6)', '=SUM(B2:B6)', '=TOTAL(B2-B6)', '=COUNT(B2:B6)'],
                    'ans' => 1,
                    'exp' => '=SUM(B2:B6) calculates the arithmetic sum of the range B2 to B6.',
                ],
                [
                    'q' => 'Which keyboard shortcut undoes the last action in most desktop applications?',
                    'opts' => ['Ctrl + S', 'Ctrl + Z', 'Ctrl + P', 'Ctrl + X'],
                    'ans' => 1,
                    'exp' => 'Ctrl + Z (Cmd + Z on Mac) undoes the most recent action.',
                ],
                [
                    'q' => 'Why should you keep backups of academic files across more than one location (e.g., laptop + cloud drive)?',
                    'opts' => [
                        'To protect against accidental deletion, hardware failure, or device theft',
                        'To double the file size on disk',
                        'To disable operating system updates',
                        'To prevent emails from sending attachments',
                    ],
                    'ans' => 0,
                    'exp' => 'Multiple backups ensure coursework is never lost if one device fails or is lost.',
                ],
                [
                    'q' => 'What is the best practice during an online class or virtual meeting when you are not speaking?',
                    'opts' => [
                        'Keep your microphone muted to avoid background noise',
                        'Leave your microphone unmuted at maximum volume',
                        'Share your password in the public chat',
                        'Close the meeting window',
                    ],
                    'ans' => 0,
                    'exp' => 'Muting when not speaking keeps virtual classrooms clear and distraction-free.',
                ],
            ];

            foreach ($questions as $idx => $item) {
                QuizQuestion::create([
                    'quiz_id' => $quiz->id,
                    'question' => $item['q'],
                    'type' => 'mcq',
                    'options' => json_encode($item['opts']),
                    'correct_answer' => $item['ans'],
                    'explanation' => $item['exp'],
                    'marks' => 1,
                    'order' => $idx + 1,
                ]);
            }
        });
    }
}
