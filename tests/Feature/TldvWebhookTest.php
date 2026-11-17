<?php

namespace Tests\Feature;

use App\DTOs\Recordings\TranscriptSegment;
use App\Integrations\Tldv\Models\TldvConnection;
use App\Models\MeetingRecording;
use App\Models\Portal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TldvWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_recording_from_meeting_ready(): void
    {
        $connection = $this->createConnection();
        $payload = $this->fixture('meeting_ready.json');

        $this->postJson($this->webhookUrl($connection), $payload)->assertOk();

        $recording = MeetingRecording::sole();
        $this->assertSame($connection->id, $recording->integration_connection_id);
        $this->assertSame('000000000000000000000001', $recording->external_id);
        $this->assertSame('https://tldv.io/app/meetings/000000000000000000000001', $recording->external_url);
        $this->assertSame('abc-defg-hij', $recording->conference_id);
        $this->assertSame(
            "Lorem ipsum dolor sit amet, consectetur adipiscing elit.\n\n"
            ."Lorem @Jane Doe\n\n"
            ."## 1. Lorem ipsum\n\n"
            ."- Sed do eiusmod tempor incididunt ut labore. [00:03](https://tldv.io/app/meetings/000000000000000000000001?t=3)\n\n"
            ."## 2. Dolor sit amet\n\n"
            .'- Ut enim ad minim veniam, quis nostrud exercitation. [00:30](https://tldv.io/app/meetings/000000000000000000000001?t=30)',
            $recording->summary,
        );
        $this->assertEquals(
            new TranscriptSegment(
                text: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Duis aute irure dolor in reprehenderit in voluptate velit esse.',
                speaker: 'Jane Doe',
                start_seconds: 0,
                end_seconds: 71,
            ),
            $recording->transcript?->sole(),
        );
        $this->assertNull($recording->activity_id);
        $this->assertSame('MeetingReady', $recording->raw->event);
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

    private function createConnection(): TldvConnection
    {
        return Portal::factory()->create(['integration_code' => 'tldv-integration-app'])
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
