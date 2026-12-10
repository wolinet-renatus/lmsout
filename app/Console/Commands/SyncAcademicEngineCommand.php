<?php

/**
 * OUT SCLMS — Unified Academic Engine Seeder & Full Synchronization Command.
 *
 * Seeds institutional Question Banks (multi-type + puzzles), optionally saves
 * the Moodle REST token, and synchronizes all Categories, Courses, Topics,
 * Lessons, Quizzes, Assignments, Users, Enrolments, and Question Banks.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Console\Commands;

use App\Models\QuestionBank;
use App\Models\QuestionBankItem;
use App\Models\User;
use App\Services\MoodleBridgeService;
use App\Services\SettingsRepository;
use Illuminate\Console\Command;

class SyncAcademicEngineCommand extends Command
{
    protected $signature = 'lmsout:sync-academic-engine
                            {--token= : Store/update encrypted moodle_ws_token in Settings before syncing}
                            {--seed-banks : Seed institutional Question Banks and puzzle questions if missing}';

    protected $description = 'Seed rich Question Banks and sync all OUT SCLMS Categories, Courses, Users, Enrolments, and Banks to OUT Moodle.';

    public function handle(SettingsRepository $settings, MoodleBridgeService $bridge): int
    {
        $token = trim((string) ($this->option('token') ?? ''));
        if ($token !== '') {
            $settings->set('moodle_ws_token', $token, 'moodle', 'string', true);
            $settings->set('moodle_enabled', true, 'moodle', 'boolean');
            $this->info('Saved moodle_ws_token to encrypted Settings repository.');
        }

        if ($this->option('seed-banks')) {
            $owner = User::whereIn('role', ['admin', 'instructor'])->orderBy('id')->first();
            if ($owner) {
                $createdBanks = $this->seedInstitutionalBanks($owner);
                $this->info("Seeded/verified {$createdBanks} institutional Question Banks (MCQs, True/False, Short Answer, Matching Puzzles, Essays).");
            }
        }

        $result = $bridge->syncAllToEngine();
        if (empty($result['ok'])) {
            $this->error('Sync failed: ' . implode('; ', $result['errors'] ?? ['Unknown error']));

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Academic Engine Sync complete: categories=%d, courses=%d, structures=%d, enrolments=%d, question_banks=%d',
            $result['categories'] ?? 0,
            $result['courses'] ?? 0,
            $result['structures'] ?? 0,
            $result['enrolments'] ?? 0,
            $result['question_banks'] ?? 0
        ));

        return self::SUCCESS;
    }

    private function seedInstitutionalBanks(User $owner): int
    {
        $banksData = [
            [
                'title' => 'OUT Cloud Native, Docker & DevOps Bank',
                'subject' => 'Cloud & DevOps',
                'difficulty' => 'intermediate',
                'description' => 'Comprehensive assessment bank covering containers, Kubernetes, RustFS S3 storage, and CI/CD pipelines.',
                'items' => [
                    [
                        'type' => 'multiple-choice',
                        'question' => 'Which HTTP status code enables resumable byte-range video seeking for adaptive media streams?',
                        'options' => ['206 Partial Content', '301 Moved Permanently', '403 Forbidden', '502 Bad Gateway'],
                        'correct_answer' => '0',
                        'explanation' => '206 Partial Content lets media players seek directly to buffered byte offsets.',
                        'marks' => 2,
                    ],
                    [
                        'type' => 'true-false',
                        'question' => 'Keeping S3 object buckets private and serving content via signed short-lived URLs prevents unauthorized hotlinking.',
                        'options' => ['True', 'False'],
                        'correct_answer' => '0',
                        'explanation' => 'Private bucket ACLs plus temporary cryptographic signatures protect media assets.',
                        'marks' => 1,
                    ],
                    [
                        'type' => 'short-answer',
                        'question' => 'What adaptive bitrate streaming manifest extension does Video.js VHS consume? (Include or omit dot)',
                        'options' => ['m3u8', '.m3u8'],
                        'correct_answer' => 'm3u8',
                        'explanation' => 'HTTP Live Streaming uses .m3u8 master and variant playlists.',
                        'marks' => 2,
                    ],
                    [
                        'type' => 'matching',
                        'question' => 'Match each OUT SCLMS microservice to its primary sovereign responsibility (Concept Matching Puzzle):',
                        'options' => [
                            ['prompt' => 'RustFS S3 Vault', 'match' => 'Private object & HLS segment storage'],
                            ['prompt' => 'Academic Engine (Headless)', 'match' => 'Question banks, SCORM/H5P & telemetry'],
                            ['prompt' => 'Wolinet AI Gateway', 'match' => 'Curriculum drafting & RAG study tutor'],
                        ],
                        'correct_answer' => 'matching',
                        'explanation' => 'Each subsystem handles a clean bounded responsibility.',
                        'marks' => 3,
                    ],
                    [
                        'type' => 'essay',
                        'question' => 'Explain why decoupling Moodle behind OUT SCLMS APIs protects institutional branding and ensures zero-downtime upgrades.',
                        'options' => [],
                        'correct_answer' => 'essay',
                        'explanation' => 'Evaluates architectural understanding of upgrade-safe REST contracts.',
                        'marks' => 5,
                    ],
                ],
            ],
            [
                'title' => 'OUT Digital Finance, SME Accounting & Pesapal Bank',
                'subject' => 'Business & Finance',
                'difficulty' => 'intermediate',
                'description' => 'Question bank for SME unit economics, Tanzania mobile money reconciliation, tax compliance, and installment billing.',
                'items' => [
                    [
                        'type' => 'multiple-choice',
                        'question' => 'When reconciling Tanzania TZS installment invoices, which identifier binds Pesapal IPN callbacks back to an enrollment?',
                        'options' => ['OrderTrackingId / MerchantReference', 'Browser Cookie ID', 'Random CSS Class', 'Static Filename'],
                        'correct_answer' => '0',
                        'explanation' => 'Pesapal callbacks verify transaction status deterministically using OrderTrackingId.',
                        'marks' => 2,
                    ],
                    [
                        'type' => 'true-false',
                        'question' => 'Operating cash flow tracks actual liquidity inflows and outflows separately from accrual profit.',
                        'options' => ['True', 'False'],
                        'correct_answer' => '0',
                        'explanation' => 'Profitable businesses can still face cash crunches if receivables lag.',
                        'marks' => 1,
                    ],
                    [
                        'type' => 'short-answer',
                        'question' => 'What three-letter ISO currency code represents Tanzanian Shillings?',
                        'options' => ['TZS', 'tzs'],
                        'correct_answer' => 'TZS',
                        'explanation' => 'ISO 4217 code for Tanzanian Shilling is TZS.',
                        'marks' => 1,
                    ],
                    [
                        'type' => 'matching',
                        'question' => 'Match each financial metric to its formula/meaning (Finance Puzzle):',
                        'options' => [
                            ['prompt' => 'Gross Margin', 'match' => '(Revenue - COGS) / Revenue'],
                            ['prompt' => 'Burn Rate', 'match' => 'Net monthly negative cash outflow'],
                            ['prompt' => 'Unit Economics', 'match' => 'Contribution profit per single customer/learner'],
                        ],
                        'correct_answer' => 'matching',
                        'explanation' => 'Core metrics tracked by Tanzanian SME founders.',
                        'marks' => 3,
                    ],
                ],
            ],
            [
                'title' => 'OUT Interactive Pedagogy, H5P & Assessment Design Bank',
                'subject' => 'Education & OER',
                'difficulty' => 'beginner',
                'description' => 'Open Educational Resources, Competency Frameworks, H5P interactive puzzles, and verifiable QR certification bank.',
                'items' => [
                    [
                        'type' => 'multiple-choice',
                        'question' => 'Which cryptographic primitive signs OUT SCLMS SSO launch payloads sent to the interactive lab engine?',
                        'options' => ['HMAC-SHA256', 'MD5 plain query', 'Base64 without key', 'ROT13'],
                        'correct_answer' => '0',
                        'explanation' => 'HMAC-SHA256 guarantees integrity and authenticity of short-lived SSO tokens.',
                        'marks' => 2,
                    ],
                    [
                        'type' => 'true-false',
                        'question' => 'Installing custom plugins inside Moodle /local or /mod folders keeps core upgrades safe without modifying core PHP files.',
                        'options' => ['True', 'False'],
                        'correct_answer' => '0',
                        'explanation' => 'Upgrade-safe Moodle plugins never patch core files directly.',
                        'marks' => 1,
                    ],
                    [
                        'type' => 'matching',
                        'question' => 'Match the interactive question type to its pedagogical use case (Assessment Puzzle):',
                        'options' => [
                            ['prompt' => 'Drag & Drop / GapFill', 'match' => 'Active recall & syntax puzzle exercises'],
                            ['prompt' => 'Randomized Bank Pull', 'match' => 'Unique exam paper per learner attempt'],
                            ['prompt' => 'QR Serial Certificate', 'match' => 'Instant public authenticity verification'],
                        ],
                        'correct_answer' => 'matching',
                        'explanation' => 'Combining H5P, randomized banks, and QR certs strengthens academic rigor.',
                        'marks' => 3,
                    ],
                ],
            ],
        ];

        $count = 0;
        foreach ($banksData as $bData) {
            $bank = QuestionBank::firstOrCreate(
                ['title' => $bData['title']],
                [
                    'user_id' => $owner->id,
                    'subject' => $bData['subject'],
                    'difficulty' => $bData['difficulty'],
                    'description' => $bData['description'],
                ]
            );

            if ($bank->items()->count() === 0) {
                foreach ($bData['items'] as $idx => $item) {
                    QuestionBankItem::create([
                        'question_bank_id' => $bank->id,
                        'question' => $item['question'],
                        'type' => $item['type'],
                        'options' => $item['options'],
                        'correct_answer' => $item['correct_answer'],
                        'explanation' => $item['explanation'],
                        'marks' => $item['marks'],
                        'order' => $idx + 1,
                    ]);
                }
            }
            $count++;
        }

        return $count;
    }
}
