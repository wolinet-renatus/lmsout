<?php

/**
 * OUT SCLMS — Unified Wolinet AI Integration & Admin Course Builder Feature Tests.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace Tests\Feature;

use App\Models\User;
use App\Services\GeminiService;
use App\Services\SettingsRepository;
use App\Services\WolinetAiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WolinetAiIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        foreach (['manage-settings', 'manage-courses'] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
            $role->givePermissionTo($perm);
        }

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);
        $admin->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $admin;
    }

    public function test_ecosystem_health_includes_unified_wolinet_ai_metadata(): void
    {
        $response = $this->getJson('/api/ecosystem/health');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'ai_gateway' => [
                    'provider' => WolinetAiService::PROVIDER_WOLINET,
                ],
            ])
            ->assertJsonStructure([
                'ai_gateway' => ['provider', 'configured', 'model', 'base_url', 'rag_enabled'],
            ]);
    }

    public function test_admin_can_view_update_test_and_preserve_wolinet_ai_secret(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/admin/settings/ai')
            ->assertStatus(200)
            ->assertSee('Wolinet AI Gateway URL')
            ->assertDontSee('Google Gemini Fallback')
            ->assertDontSee('Lango Sovereign Gateway');

        $this->actingAs($admin)->put('/admin/settings/ai', [
            'wolinet_ai_url' => 'https://wolinex.wolinet.com/',
            'wolinet_ai_key' => 'jwt-wolinet-secret-123',
            'wolinet_ai_model' => 'Wolinet Max',
            'wolinet_knowledge_id' => 'out-handbook',
        ])->assertRedirect();

        // Blank secret input preserves previously stored API key.
        $this->actingAs($admin)->put('/admin/settings/ai', [
            'wolinet_ai_url' => 'https://wolinex.wolinet.com',
            'wolinet_ai_key' => '',
            'wolinet_ai_model' => 'Wolinet Scorpio',
            'wolinet_knowledge_id' => 'out-handbook',
        ])->assertRedirect();

        $saved = app(SettingsRepository::class)->get('ai.config', []);
        $this->assertSame('wolinet_ai', $saved['provider']);
        $this->assertSame('jwt-wolinet-secret-123', $saved['wolinet_ai_key']);
        $this->assertSame('Wolinet Scorpio', $saved['wolinet_ai_model']);

        Http::fake([
            'https://wolinex.wolinet.com/health' => Http::response(['status' => true], 200),
            'https://wolinex.wolinet.com/api/models' => Http::response([
                'data' => [
                    ['id' => 'Wolinet Max'],
                    ['id' => 'Wolinet Pro Free'],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)->postJson('/admin/settings/ai/test')
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'model_count' => 2,
            ]);
    }

    public function test_wolinet_ai_endpoints_and_service_facade_work_end_to_end(): void
    {
        app(SettingsRepository::class)->set('ai.config', [
            'provider' => 'wolinet_ai',
            'wolinet_ai_url' => 'https://lango.wolinet.com/v1',
            'wolinet_ai_key' => 'sk-wolinet-test',
            'wolinet_ai_model' => 'Wolinet Max',
            'wolinet_knowledge_id' => '',
        ], 'ai', 'array', true);

        Http::fake([
            'https://lango.wolinet.com/health/readiness' => Http::response(['status' => 'healthy'], 200),
            'https://lango.wolinet.com/v1/models' => Http::response(['data' => [['id' => 'Wolinet Max'], ['id' => 'Wolinet Pro Free']]], 200),
            'https://lango.wolinet.com/v1/chat/completions' => Http::sequence()
                ->push(['model' => 'Wolinet Max', 'choices' => [['message' => ['content' => 'Welcome to OUT Sovereign AI.']]]], 200)
                ->push(['model' => 'Wolinet Max', 'choices' => [['message' => ['content' => json_encode([
                    'title' => 'Applied Distributed Systems',
                    'short_description' => 'Learn distributed consensus and cloud services.',
                    'description' => '<p>Full syllabus.</p>',
                    'level' => 'intermediate',
                    'topics' => [['title' => 'Module 1', 'description' => 'Consensus', 'lessons' => [['title' => 'Raft Basics', 'duration_minutes' => 15, 'is_preview' => true]]]],
                ])]]]], 200),
            'https://lango.wolinet.com/v1/embeddings' => Http::response(['data' => [['embedding' => [0.1, 0.2, 0.3]]]], 200),
            'https://lango.wolinet.com/v1/images/generations' => Http::response(['data' => [['url' => 'https://cdn.example/cover.png']]], 200),
            'https://lango.wolinet.com/v1/audio/transcriptions' => Http::response(['text' => 'Lecture transcript ready.'], 200),
            'https://lango.wolinet.com/v1/ocr' => Http::response(['pages' => [['markdown' => '# Syllabus OCR']]], 200),
            'https://lango.wolinet.com/v1/browser/search' => Http::response(['results' => [['title' => 'OUT Repository', 'url' => 'https://out.ac.tz']]], 200),
        ]);

        $service = app(WolinetAiService::class);
        $this->assertTrue($service->probeHealth()['ok']);
        $this->assertArrayHasKey('Wolinet Max', $service->listModels());
        $this->assertTrue($service->embeddings('Introduction to AI')['ok']);
        $this->assertSame('https://cdn.example/cover.png', $service->generateImage('Academic campus cover')['data']['data'][0]['url']);
        $this->assertTrue($service->runOcr('https://out.ac.tz/syllabus.pdf')['ok']);
        $this->assertTrue($service->browserSearch('Open University of Tanzania OER')['ok']);

        $tmpAudio = tempnam(sys_get_temp_dir(), 'out_audio_');
        file_put_contents($tmpAudio, 'RIFF0000WAVE');
        try {
            $transcribed = $service->transcribeAudio($tmpAudio);
            $this->assertTrue($transcribed['ok']);
            $this->assertSame('Lecture transcript ready.', $transcribed['text']);
        } finally {
            @unlink($tmpAudio);
        }

        $facade = app(GeminiService::class);
        $this->assertSame('Welcome to OUT Sovereign AI.', $facade->generateContent('Greet OUT student'));

        $draft = $facade->draftFullCourse('Applied Distributed Systems');
        $this->assertSame('wolinet_ai', $draft['source']);
        $this->assertSame('Applied Distributed Systems', $draft['data']['title']);
    }

    public function test_rag_enriches_chat_and_student_ai_chat_endpoint(): void
    {
        app(SettingsRepository::class)->set('ai.config', [
            'provider' => 'wolinet_ai',
            'wolinet_ai_url' => 'https://wolinex.wolinet.com',
            'wolinet_ai_key' => 'jwt-wolinex-token',
            'wolinet_ai_model' => 'Wolinet Pro Free',
            'wolinet_knowledge_id' => 'out-kb-2026',
        ], 'ai', 'array', true);

        Http::fake([
            'https://wolinex.wolinet.com/api/v1/retrieval/query/collection' => Http::response([
                'documents' => [['OUT regional centres support blended examinations across Tanzania.']],
                'metadatas' => [[['source' => 'OUT Prospectus 2026']]],
            ], 200),
            'https://wolinex.wolinet.com/api/chat/completions' => Http::response([
                'model' => 'Wolinet Pro Free',
                'choices' => [['message' => ['content' => 'Blended examinations are supported at OUT regional centres.']]],
            ], 200),
        ]);

        $student = User::factory()->create([
            'role' => 'student',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);

        $response = $this->actingAs($student)->postJson('/student/ai-chat/send', [
            'message' => 'How do regional centres handle examinations?',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'ai_message' => [
                    'message' => 'Blended examinations are supported at OUT regional centres.',
                ],
            ]);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://wolinex.wolinet.com/api/chat/completions'
                && str_contains(json_encode($request->data()), 'OUT Prospectus 2026');
        });
    }

    public function test_admin_and_instructor_course_builder_assets_and_ai_endpoints_work(): void
    {
        app(SettingsRepository::class)->set('ai.config', [
            'provider' => 'wolinet_ai',
            'wolinet_ai_url' => 'https://wolinex.wolinet.com',
            'wolinet_ai_key' => 'jwt-wolinet-builder',
            'wolinet_ai_model' => 'Wolinet Pro Free',
            'wolinet_knowledge_id' => '',
        ], 'ai', 'array', true);

        Http::fake([
            'https://wolinex.wolinet.com/api/chat/completions' => Http::response([
                'model' => 'Wolinet Pro Free',
                'choices' => [['message' => ['content' => '<h2>Introduction</h2><p>Distributed systems course description.</p>']]],
            ], 200),
            'https://wolinex.wolinet.com/api/v1/images/generations' => Http::response(['data' => [['url' => 'https://cdn.example/course-art.png']]], 200),
            'https://wolinex.wolinet.com/v1/ocr' => Http::response(['text' => 'Module 1: Algorithms'], 200),
            'https://wolinex.wolinet.com/v1/browser/search' => Http::response(['results' => [['title' => 'IEEE Syllabus Guide']]], 200),
            'https://wolinex.wolinet.com/api/v1/retrieval/query/collection' => Http::response(['documents' => [['Curated curriculum note']], 'metadatas' => [[['source' => 'Senate Guide']]]], 200),
        ]);

        $admin = $this->makeAdmin();
        $page = $this->actingAs($admin)->get('/admin/courses/create');
        $page->assertStatus(200)
            ->assertSee('Sortable.min.js')
            ->assertSee('assets/admin/img/avatar/avatar-1.png')
            ->assertSee('/admin/courses/generate-description')
            ->assertDontSee('assets/images/avatar-1.png')
            ->assertDontSee('sortable.min.js');

        $this->actingAs($admin)->postJson('/admin/courses/generate-description', [
            'title' => 'Distributed Systems',
        ])->assertStatus(200)
            ->assertJson([
                'success' => true,
                'description' => '<h2>Introduction</h2><p>Distributed systems course description.</p>',
            ]);

        $instructor = User::factory()->create([
            'role' => 'instructor',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);

        $this->actingAs($instructor)->postJson('/instructor/courses/ai-image', [
            'prompt' => 'Minimalist computer science laboratory cover',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->actingAs($instructor)->postJson('/instructor/courses/ai-ocr', [
            'document_url' => 'https://out.ac.tz/docs/cs101.pdf',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->actingAs($instructor)->postJson('/instructor/courses/ai-research', [
            'query' => 'Algorithm syllabus best practices',
            'knowledge_id' => 'senate-kb',
        ])->assertStatus(200)
            ->assertJson([
                'success' => true,
                'rag' => [
                    ['source' => 'Senate Guide', 'text' => 'Curated curriculum note'],
                ],
            ]);
    }

    public function test_one_prompt_ai_course_create_builds_entire_course_structure(): void
    {
        app(SettingsRepository::class)->set('ai.config', [
            'provider' => 'wolinet_ai',
            'wolinet_ai_url' => 'https://lango.wolinet.com/v1',
            'wolinet_ai_key' => 'sk-wolinet-creator',
            'wolinet_ai_model' => 'Wolinet Max',
            'wolinet_knowledge_id' => '',
        ], 'ai', 'array', true);

        $fullCoursePayload = [
            'title' => 'Applied Cybersecurity & Network Defense',
            'difficulty' => 'intermediate',
            'duration_label' => '6 Weeks • Guided Lab',
            'description' => '<p>Protect enterprise and university networks end-to-end.</p>',
            'requirements' => ['Basic TCP/IP networking', 'Linux CLI fundamentals'],
            'outcomes' => ['Audit network traffic', 'Configure firewalls', 'Respond to incidents'],
            'seo_title' => 'Applied Cybersecurity & Network Defense',
            'seo_description' => 'Hands-on network defense course.',
            'seo_tags' => 'cybersecurity, networking, soc',
            'marketing_copy' => ['email' => 'Enroll now', 'social' => 'New cybersecurity course live'],
            'faqs' => [
                ['question' => 'Is lab setup included?', 'answer' => 'Yes, step-by-step virtual lab guides are provided.'],
            ],
            'topics' => [
                [
                    'title' => 'Module 1: Threat Modeling & Reconnaissance',
                    'description' => 'Identify attack surfaces.',
                    'lessons' => [
                        ['title' => 'Attack Surface Mapping', 'duration_minutes' => 15, 'is_preview' => true, 'content_text' => '<p>Lesson notes.</p>'],
                        ['title' => 'Traffic Packet Inspection', 'duration_minutes' => 20, 'is_preview' => false, 'content_text' => '<p>Packet trace lab.</p>'],
                    ],
                    'quizzes' => [
                        [
                            'title' => 'Module 1 Security Quiz',
                            'description' => 'Assess threat modeling knowledge.',
                            'passing_score' => 75,
                            'time_limit' => 15,
                            'questions' => [
                                [
                                    'question' => 'Which phase maps exposed hosts and ports?',
                                    'type' => 'multiple-choice',
                                    'options' => ['Reconnaissance', 'Erasing logs', 'Hardware assembly', 'Backup pruning'],
                                    'correct_answer' => 0,
                                ],
                            ],
                        ],
                    ],
                    'assignments' => [
                        [
                            'title' => 'Attack Surface Report',
                            'description' => 'Document external endpoints.',
                            'instructions' => 'Submit a 1-page risk summary.',
                        ],
                    ],
                ],
            ],
        ];

        Http::fake([
            'https://lango.wolinet.com/v1/chat/completions' => Http::response([
                'model' => 'Wolinet Max',
                'choices' => [['message' => ['content' => json_encode($fullCoursePayload)]]],
            ], 200),
            'https://lango.wolinet.com/v1/images/generations' => Http::response([
                'data' => [['b64_json' => base64_encode('PNGDATA')]],
            ], 200),
        ]);

        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = $this->makeAdmin();
        $res = $this->actingAs($admin)->postJson('/admin/courses/ai-create', [
            'prompt' => 'Build an Applied Cybersecurity & Network Defense course',
            'status' => 'published',
            'delivery_mode' => 'online',
            'pricing_model' => 'free',
            'generate_cover' => '1',
        ]);

        $res->assertStatus(201)
            ->assertJson([
                'success' => true,
                'source' => 'wolinet_ai',
                'title' => 'Applied Cybersecurity & Network Defense',
                'stats' => [
                    'topics' => 1,
                    'lessons' => 2,
                    'quizzes' => 1,
                    'assignments' => 1,
                    'faqs' => 1,
                ],
            ]);

        $courseId = $res->json('course_id');
        $course = \App\Models\Course::with(['topics.lessons', 'topics.quizzes.questions', 'topics.assignments', 'faqs'])->findOrFail($courseId);
        $this->assertSame('published', $course->status);
        $this->assertNotEmpty($course->featured_image);
        $this->assertCount(1, $course->topics);
        $this->assertCount(2, $course->topics->first()->lessons);
        $this->assertCount(1, $course->topics->first()->quizzes);
        $this->assertCount(1, $course->topics->first()->quizzes->first()->questions);
        $this->assertCount(1, $course->topics->first()->assignments);
        $this->assertCount(1, $course->faqs);
    }

    public function test_wolinet_ai_injects_brand_guardrail_and_strips_safety_thinking_moderation_and_vendor_leaks(): void
    {
        app(SettingsRepository::class)->set('ai.config', [
            'provider' => 'wolinet_ai',
            'wolinet_ai_url' => 'https://lango.wolinet.com/v1',
            'wolinet_ai_key' => 'sk-wolinet-guardrail-test',
            'wolinet_ai_model' => 'Wolinet Max',
            'wolinet_knowledge_id' => '',
        ], 'ai', 'array', true);

        $ssePayload = implode('', [
            "data: " . json_encode(['choices' => [['delta' => ['content' => '<ds_safe']]]]) . "\n\n",
            "data: " . json_encode(['choices' => [['delta' => ['content' => 'ty>internal score</ds_safety>Safe']]]]) . "\n\n",
            "data: " . json_encode(['choices' => [['delta' => ['content' => "<think>hidden chain</think>[用户未成年]: no\n[分类]: Safe\n"]]]]) . "\n\n",
            "data: " . json_encode(['choices' => [['delta' => ['content' => 'Habari za asubuhi kutoka Deep']]]]) . "\n\n",
            "data: " . json_encode(['choices' => [['delta' => ['content' => 'Seek (深度求索)!']]]]) . "\n\n",
            "data: [DONE]\n\n",
        ]);

        Http::fake([
            'https://lango.wolinet.com/v1/chat/completions' => Http::sequence()
                ->push([
                    'model' => 'Wolinet Max',
                    'choices' => [[
                        'message' => [
                            'content' => "<think>private reasoning</think><ds_safety>clean</ds_safety>Safe\n[分类]: Education\n[判定]: Pass\n[规则]: R1\nWelcome from DeepSeek app and website (深度求索) and DeepSeek-R1.",
                        ],
                    ]],
                ], 200)
                ->push($ssePayload, 200, ['Content-Type' => 'text/event-stream']),
        ]);

        /** @var WolinetAiService $service */
        $service = app(WolinetAiService::class);
        $chatResult = $service->chat('Who are you?');

        $this->assertTrue($chatResult['ok']);
        $this->assertStringNotContainsString('<ds_safety>', (string) $chatResult['content']);
        $this->assertStringNotContainsString('Safe', (string) $chatResult['content']);
        $this->assertStringNotContainsString('<think>', (string) $chatResult['content']);
        $this->assertStringNotContainsString('[分类]', (string) $chatResult['content']);
        $this->assertStringNotContainsString('DeepSeek', (string) $chatResult['content']);
        $this->assertStringNotContainsString('深度求索', (string) $chatResult['content']);
        $this->assertStringContainsString('OUT SCLMS powered by Wolinet AI', (string) $chatResult['content']);

        $streamedChunks = [];
        $streamResult = $service->stream([['role' => 'user', 'content' => 'Habari']], function (string $chunk) use (&$streamedChunks) {
            $streamedChunks[] = $chunk;
        });

        $this->assertTrue($streamResult['ok']);
        $joined = implode('', $streamedChunks);
        $this->assertSame('Habari za asubuhi kutoka Wolinet AI!', $streamResult['content']);
        $this->assertStringNotContainsString('<ds_safety>', $joined);
        $this->assertStringNotContainsString('DeepSeek', $joined);
        $this->assertStringNotContainsString('[用户未成年]', $joined);

        Http::assertSent(function (\Illuminate\Http\Client\Request $req) {
            $messages = $req['messages'] ?? [];
            $first = $messages[0] ?? [];

            return ($first['role'] ?? '') === 'system'
                && str_contains((string) ($first['content'] ?? ''), 'OUT SCLMS Academic AI powered by Wolinet AI');
        });
    }

    public function test_generate_description_uses_full_live_context_and_swahili_language_policy(): void
    {
        app(SettingsRepository::class)->set('ai.config', [
            'provider' => 'wolinet_ai',
            'wolinet_ai_url' => 'https://lango.wolinet.com/v1',
            'wolinet_ai_key' => 'sk-wolinet-swahili-test',
            'wolinet_ai_model' => 'Wolinet Max',
            'wolinet_knowledge_id' => '',
        ], 'ai', 'array', true);

        Http::fake([
            'https://lango.wolinet.com/v1/chat/completions' => Http::response([
                'model' => 'Wolinet Max',
                'choices' => [[
                    'message' => [
                        'content' => '<ds_safety>ok</ds_safety>Safe<h2>Muhtasari wa Kozi</h2><p>Kozi hii ya Kilimo cha Umwagiliaji inaangazia mbinu bora za umwagiliaji wa matone.</p>',
                    ],
                ]],
            ], 200),
        ]);

        $admin = $this->makeAdmin();
        $res = $this->actingAs($admin)->postJson(route('admin.courses.generate-description'), [
            'title' => 'Misingi ya Kilimo cha Umwagiliaji kwa Wakulima',
            'category' => 'Kilimo na Sayansi ya Mazingira',
            'subcategory' => 'Umwagiliaji',
            'language' => 'Kiswahili',
            'difficulty' => 'intermediate',
            'topics' => [
                ['title' => 'Somo la 1: Umwagiliaji wa Matone', 'lessons' => ['Kuandaa Mabomba']],
            ],
            'existing_notes' => 'Zingatia mifano ya Tanzania.',
        ]);

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'source' => 'wolinet_ai',
            ]);
        $this->assertStringContainsString('Kilimo cha Umwagiliaji', (string) $res->json('description'));
        $this->assertStringNotContainsString('<ds_safety>', (string) $res->json('description'));

        Http::assertSent(function (\Illuminate\Http\Client\Request $req) {
            $body = json_encode($req['messages'] ?? []);

            return str_contains((string) $body, 'Kiswahili')
                && str_contains((string) $body, 'Kilimo na Sayansi ya Mazingira')
                && str_contains((string) $body, 'Umwagiliaji wa Matone')
                && str_contains((string) $body, 'Tanzania');
        });
    }

    public function test_ai_endpoints_return_explicit_json_errors_instead_of_hardcoded_templates_when_unconfigured(): void
    {
        app(SettingsRepository::class)->set('ai.config', [
            'provider' => 'wolinet_ai',
            'wolinet_ai_url' => 'https://lango.wolinet.com/v1',
            'wolinet_ai_key' => '',
            'wolinet_ai_model' => 'Wolinet Max',
            'wolinet_knowledge_id' => '',
        ], 'ai', 'array', true);

        $admin = $this->makeAdmin();
        $beforeCount = \App\Models\Course::count();

        $this->actingAs($admin)->postJson(route('admin.courses.generate-description'), [
            'title' => 'Financial Econometrics',
        ])->assertStatus(422)->assertJson(['success' => false]);

        $this->actingAs($admin)->postJson('/admin/api/ai/suggest-prompts', [
            'title' => 'Financial Econometrics',
        ])->assertStatus(422)->assertJson(['success' => false]);

        $this->actingAs($admin)->postJson(route('admin.courses.ai-builder'), [
            'prompt' => 'Build an Econometrics course',
        ])->assertStatus(422)->assertJson(['success' => false]);

        $this->actingAs($admin)->postJson(route('admin.courses.ai-create'), [
            'prompt' => 'Build an Econometrics course',
        ])->assertStatus(422)->assertJson(['success' => false]);

        $this->actingAs($admin)->postJson(route('admin.courses.ai-studio'), [
            'mode' => 'additional_bundle',
            'prompt' => 'Financial Econometrics',
        ])->assertStatus(422)->assertJson(['success' => false]);

        $this->actingAs($admin)->postJson(route('admin.bundles.ai-draft'), [
            'prompt' => 'Economics Bundle',
        ])->assertStatus(422)->assertJson(['success' => false]);

        $this->assertSame($beforeCount, \App\Models\Course::count());
    }
}
