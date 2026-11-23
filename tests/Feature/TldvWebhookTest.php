<?php

namespace Tests\Feature;

use App\DTOs\Recordings\TranscriptSegment;
use App\Integrations\Tldv\Models\TldvConnection;
use App\Models\MeetingRecording;
use App\Models\Portal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\TestCase;
use Uspacy\SDK\Http\Client\Requests\GetRequest;
use Uspacy\SDK\Http\Client\Requests\PatchRequest;

class TldvWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const string TRANSCRIPT = 'Раз-раз, раз-два. Ми зараз тестуємо інтеграцію з Nodetaker, з одним із Nodetaker. Перевіряємо, як він працює. Будемо робити в окремому букенді, називаємо його Meetings Integration Hub. Хочемо перевірити, як працює транскрипція. Чи додається все правильно, і як вона повертається. Ось. Зараз пробую зайти з телефону в цей міт. Подивитися, як воно відображає. А воно щось тут не відображає. Дуже дивно. Добре, тоді я зупиняю.';

    private MockClient $uspacy;

    protected function setUp(): void
    {
        parent::setUp();

        config(['integrations.tldv' => ['client_id' => 'tldv-client', 'client_secret' => 'tldv-secret']]);
        $this->uspacy = MockClient::global([
            GetRequest::class => MockResponse::make(['data' => [['id' => 42]]]),
            PatchRequest::class => MockResponse::make(['id' => 42]),
        ]);
    }

    protected function tearDown(): void
    {
        MockClient::destroyGlobal();

        parent::tearDown();
    }

    public function test_it_stores_recording_from_meeting_ready(): void
    {
        $connection = $this->createConnection();
        $payload = $this->fixture('meeting_ready.json');

        $this->postJson($this->webhookUrl($connection), $payload)->assertOk();

        $recording = MeetingRecording::sole();
        $this->assertSame($connection->id, $recording->integration_connection_id);
        $this->assertSame('6afca61aea7fa40013455165', $recording->external_id);
        $this->assertSame('https://tldv.io/app/meetings/6afca61aea7fa40013455165', $recording->external_url);
        $this->assertSame('bvx-mzjf-qas', $recording->conference_id);
        $this->assertSame(
            "# Огляд / нотатки\n\n"
            ."Дмитро тестує інтеграцію з Nodetaker, щоб перевірити її роботу. Інтеграцію буде реалізовано в окремому букенді «Meetings Integration Hub». Також потрібно перевірити роботу транскрипції.\n\n"
            ."test\n\n"
            ."test\n\n"
            ."test @Dmytro E\n\n"
            ."# Теми\n\n"
            ."## 1. Інтеграція з Nodetaker\n\n"
            ."- Дмитро тестує інтеграцію з Nodetaker, перевіряючи її роботу. [00:03](https://tldv.io/app/meetings/6afca61aea7fa40013455165?t=3)\n"
            ."- Інтеграцію реалізують в окремому букенді Meetings Integration Hub. [00:18](https://tldv.io/app/meetings/6afca61aea7fa40013455165?t=18)\n\n"
            ."## 2. Перевірка транскрипції\n\n"
            ."- Команда перевіряє роботу транскрипції. [00:30](https://tldv.io/app/meetings/6afca61aea7fa40013455165?t=30)\n"
            ."- Перевіряють, чи коректно додається та повертається транскрипція. [00:36](https://tldv.io/app/meetings/6afca61aea7fa40013455165?t=36)\n\n"
            ."## 3. Відображення зустрічі на телефоні\n\n"
            ."- Дмитро пробує зайти на зустріч з телефону, щоб перевірити відображення. [00:46](https://tldv.io/app/meetings/6afca61aea7fa40013455165?t=46)\n"
            .'- Відображення зустрічі на телефоні не працює, що викликало здивування. [00:57](https://tldv.io/app/meetings/6afca61aea7fa40013455165?t=57)',
            $recording->notes,
        );
        $this->assertEquals(
            new TranscriptSegment(
                text: self::TRANSCRIPT,
                speaker: 'Dmytro E',
                start_seconds: 0,
                end_seconds: 71,
            ),
            $recording->transcript?->sole(),
        );
        $this->assertSame(42, $recording->activity_id);
        $this->assertSame('MeetingReady', $recording->raw->event);

        $this->uspacy->assertSent(fn (GetRequest $request) => $request->resolveEndpoint() === '/activities/v1/activities'
            && $request->query()->get('meet_id') === 'bvx-mzjf-qas');
        $this->uspacy->assertSent(function (PatchRequest $request) use ($recording) {
            return $request->resolveEndpoint() === '/activities/v1/activities/42'
                && $request->body()->all() === [
                    'recording_url' => 'https://tldv.io/app/meetings/6afca61aea7fa40013455165',
                    'summary' => $recording->notes,
                    'transcription' => '[00:00:00] Dmytro E: '.self::TRANSCRIPT,
                ];
        });
    }

    public function test_it_keeps_recording_without_matching_activity(): void
    {
        $this->uspacy->addResponse(MockResponse::make(['data' => []]), GetRequest::class);
        $connection = $this->createConnection();

        $this->postJson($this->webhookUrl($connection), $this->fixture('meeting_ready.json'))->assertOk();

        $this->assertNull(MeetingRecording::sole()->activity_id);
        $this->uspacy->assertSent(GetRequest::class);
        $this->uspacy->assertNotSent(PatchRequest::class);
    }

    public function test_it_translates_notes_headings_to_portal_locale(): void
    {
        $connection = $this->createConnection('acme.uspacy.com');

        $this->postJson($this->webhookUrl($connection), $this->fixture('meeting_ready.json'))->assertOk();

        $notes = (string) MeetingRecording::sole()->notes;
        $this->assertStringStartsWith("# Overview / notes\n\n", $notes);
        $this->assertStringContainsString("\n\n# Topics\n\n## 1.", $notes);
    }

    public function test_redelivered_meeting_ready_updates_same_row(): void
    {
        $connection = $this->createConnection();
        $payload = $this->fixture('meeting_ready.json');

        $this->postJson($this->webhookUrl($connection), $payload)->assertOk();
        $payload['data']['url'] = 'https://tldv.io/app/meetings/renamed';
        $this->postJson($this->webhookUrl($connection), $payload)->assertOk();

        $this->assertSame('https://tldv.io/app/meetings/renamed', MeetingRecording::sole()->external_url);
    }

    public function test_it_skips_recording_without_conference_id(): void
    {
        $connection = $this->createConnection();
        $payload = $this->fixture('meeting_ready.json');
        unset($payload['data']['extraProperties']['conferenceId']);

        $this->postJson($this->webhookUrl($connection), $payload)->assertOk();

        $this->assertSame(0, MeetingRecording::count());
    }

    public function test_it_ignores_unknown_event(): void
    {
        $connection = $this->createConnection();

        $this->postJson($this->webhookUrl($connection), ['event' => 'Unknown', 'data' => []])->assertOk();

        $this->assertSame(0, MeetingRecording::count());
    }

    public function test_it_acknowledges_unknown_subscription(): void
    {
        $this->postJson('/tldv-integration-app/v1/webhooks/00000000-0000-0000-0000-000000000000', $this->fixture('meeting_ready.json'))
            ->assertOk();

        $this->assertSame(0, MeetingRecording::count());
    }

    private function createConnection(string $domain = 'acme.uspacy.ua'): TldvConnection
    {
        return Portal::factory()->create(['domain' => $domain, 'integration_code' => 'tldv-integration-app'])
            ->integrationConnections()
            ->save(new TldvConnection);
    }

    private function webhookUrl(TldvConnection $connection): string
    {
        return "/tldv-integration-app/v1/webhooks/{$connection->webhookSubscriptions()->sole()->webhook_key}";
    }

    /**
     * @return array<string, mixed>
     */
    private function fixture(string $name): array
    {
        return json_decode((string) file_get_contents(base_path("tests/Fixtures/tldv/{$name}")), true, flags: JSON_THROW_ON_ERROR);
    }
}
