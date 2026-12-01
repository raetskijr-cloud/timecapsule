<?php
// Events for background work. The web request only publishes an event to an Amazon SNS
// topic (EVENTS_TOPIC_ARN) and returns. Lambda functions do the rest:
//   timecapsule-dev-mailer  - sends the "capsule sealed" notification (capsule.sealed)
//   timecapsule-dev-opener  - opens due capsules every minute (no web request needed)
// Without EVENTS_TOPIC_ARN (e.g. local Docker) the app works as before, in one process.

// Event envelope, the same for every event type:
//   {"event": "capsule.sealed", "schema": "1.0",
//    "meta": {"event_id": "...", "emitted_at": "2026-12-01T10:00:00Z"},
//    "data": {...only what a consumer needs...}}
// Do not put personal text or addresses in "data": the topic and the queue are copies of it.
// docs/events.md describes every event type.

function events_configured(): bool
{
    return config('EVENTS_TOPIC_ARN') !== null;
}

// capsule.sealed: ids and the open time, see docs/events.md.
function events_capsule_sealed(array $capsule): void
{
    events_publish('capsule.sealed', [
        'capsule_id' => (int) $capsule['id'],
        'user_id' => (int) $capsule['user_id'],
        'open_at' => to_utc($capsule['open_at'])->format('Y-m-d\TH:i:s\Z'),
    ]);
}

// Publish one event. Returns after SNS accepted it, which is fast and does not wait for the mail.
function events_publish(string $type, array $data): void
{
    $envelope = [
        'event' => $type,
        'schema' => '1.0',
        'meta' => [
            'event_id' => bin2hex(random_bytes(16)),
            'emitted_at' => gmdate('Y-m-d\TH:i:s\Z'),
        ],
        'data' => $data,
    ];

    events_sns()->publish([
        'TopicArn' => config('EVENTS_TOPIC_ARN'),
        'Message' => json_encode($envelope, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
    ]);
}

// One SNS client per request, created on first use. Credentials come from the instance role
// (timecapsule-dev-app-role with the timecapsule-dev-app-events policy), no keys in the code.
function events_sns(): Aws\Sns\SnsClient
{
    static $client = null;
    if ($client === null) {
        $client = new Aws\Sns\SnsClient([
            'region' => config('AWS_REGION', 'eu-central-1'),
            'version' => 'latest',
        ]);
    }
    return $client;
}
