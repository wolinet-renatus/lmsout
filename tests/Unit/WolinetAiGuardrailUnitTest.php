<?php

namespace Tests\Unit;

use App\Services\GeminiService;
use App\Services\SettingsRepository;
use App\Services\WolinetAiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WolinetAiGuardrailUnitTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sanitize_output_strips_moderation_tags_thinking_blocks_and_vendor_leaks(): void
    {
        $service = app(WolinetAiService::class);

        $dirty = <<<TXT
<think>Internal reasoning about user query.</think>
<ds_safety>risk=0</ds_safety>Safe
<safety>low</safety>Safe
[用户未成年]: 否
[分类]: Academic
[判定]: Pass
[规则]: Default
<h2>Biostatistics</h2><p>Presented by DeepSeek app and website (深度求索) and DeepSeek-V3.</p>
TXT;

        $cleaned = $service->sanitizeOutput($dirty);

        $this->assertSame('<h2>Biostatistics</h2><p>Presented by OUT SCLMS powered by Wolinet AI and Wolinet AI.</p>', $cleaned);
    }

    public function test_stream_buffer_filters_split_safety_and_vendor_markers_while_preserving_spaces(): void
    {
        $service = app(WolinetAiService::class);

        $chunks = [
            '<ds_safe',
            'ty>ok</ds_safety',
            '>Safe<thi',
            'nk>hidden thought</think>',
            'Habari ',
            'za ',
            'leo ',
            "[分类]: safe\n",
            'kutoka ',
            'Deep',
            'Seek!',
        ];

        $buffer = '';
        $emitted = '';
        foreach ($chunks as $chunk) {
            $buffer .= $chunk;
            $emitted .= $service->filterStreamBuffer($buffer, false);
        }
        $emitted .= $service->filterStreamBuffer($buffer, true);

        $this->assertSame('Habari za leo kutoka Wolinet AI!', trim($emitted));
    }

    public function test_default_system_prompt_injection_is_idempotent(): void
    {
        $service = app(WolinetAiService::class);

        $once = $service->withDefaultSystemPrompt([
            ['role' => 'user', 'content' => 'Hello'],
        ]);
        $twice = $service->withDefaultSystemPrompt($once);

        $this->assertCount(2, $once);
        $this->assertCount(2, $twice);
        $this->assertSame('system', $once[0]['role']);
        $this->assertStringContainsString('OUT SCLMS Academic AI powered by Wolinet AI', $once[0]['content']);
    }

    public function test_gemini_service_fails_explicitly_without_templates_when_unconfigured_or_gateway_fails(): void
    {
        app(SettingsRepository::class)->set('ai.config', [
            'provider' => 'wolinet_ai',
            'wolinet_ai_url' => 'https://lango.wolinet.com/v1',
            'wolinet_ai_key' => '',
            'wolinet_ai_model' => 'Wolinet Max',
        ], 'ai', 'array', true);

        $gemini = app(GeminiService::class);

        $desc = $gemini->generateCourseDescription('Macroeconomics');
        $this->assertFalse($desc['ok']);
        $this->assertSame(422, $desc['status']);

        $full = $gemini->draftFullCourse('Macroeconomics');
        $this->assertFalse($full['ok']);
        $this->assertNull($full['data']);

        $studio = $gemini->generateStudioContent('additional_bundle', 'Macroeconomics');
        $this->assertFalse($studio['ok']);
        $this->assertNull($studio['data']);

        $prompts = $gemini->suggestCoursePrompts('Macroeconomics');
        $this->assertFalse($prompts['ok']);
        $this->assertSame([], $prompts['suggestions']);

        // Now configure a key, simulate gateway 503 failure -> still returns 502 error without canned dummy fallback.
        app(SettingsRepository::class)->set('ai.config', [
            'provider' => 'wolinet_ai',
            'wolinet_ai_url' => 'https://lango.wolinet.com/v1',
            'wolinet_ai_key' => 'sk-test-down',
            'wolinet_ai_model' => 'Wolinet Max',
        ], 'ai', 'array', true);

        Http::fake([
            'https://lango.wolinet.com/v1/chat/completions' => Http::response(['error' => ['message' => 'Gateway down']], 503),
        ]);

        $offline = $gemini->draftFullCourse('Macroeconomics');
        $this->assertFalse($offline['ok']);
        $this->assertSame(502, $offline['status']);
        $this->assertNull($offline['data']);
    }
}
