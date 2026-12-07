<?php

namespace App\Http\Controllers\Concerns;

use Symfony\Component\HttpFoundation\StreamedResponse;

trait StreamsServerSentEvents
{
    protected function sseResponse(array $payload, string $event = 'update', int $retryMs = 2500): StreamedResponse
    {
        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response()->stream(function () use ($encoded, $event, $retryMs): void {
            echo "retry: {$retryMs}\n";
            echo "event: {$event}\n";
            echo "data: {$encoded}\n\n";
            if (ob_get_level() > 0) {
                @ob_flush();
            }
            flush();
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
