<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\StreamInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Proxies the Puck AI plugin's requests to Puck Cloud so the API key stays on
 * the server. The plugin defaults to calling `/api/puck/*` on its own origin,
 * and Puck Cloud streams back chunks the plugin already understands, so this
 * forwards the stream rather than interpreting it.
 *
 * Custom agent tools are deliberately not supported: Puck Cloud asks the caller
 * to run those, which only its JavaScript client can do. If tools are ever
 * needed, run the Node service in services/puck-ai instead.
 */
class PuckAiProxyController extends Controller
{
    private const AGENT_CONTEXT = <<<'TEXT'
    This page is a public listing for a small business such as a food truck,
    pop-up, bakery or cafe. The reader is a customer deciding whether to visit.
    Write plainly, avoid marketing jargon, and keep pages short. Opening hours
    and locations come from the business's own records, so never invent them.
    TEXT;

    public function __invoke(Request $request, string $path): StreamedResponse
    {
        $key = config('services.puck.key');

        if (blank($key)) {
            throw new ServiceUnavailableHttpException(message: 'Puck AI is not configured.');
        }

        $upstream = Http::withHeaders([
            'x-api-key' => $key,
            'puck-api-version' => config('services.puck.api_version'),
            'x-puck-cloud-client-version' => config('services.puck.client_version'),
        ])
            ->when(
                $request->hasHeader('x-puck-plugin-ai-version'),
                fn ($client) => $client->withHeader(
                    'x-puck-plugin-ai-version',
                    $request->header('x-puck-plugin-ai-version'),
                ),
            )
            ->withOptions(['stream' => true])
            ->timeout(300)
            ->post($this->upstreamUrl($path), $this->payload($request));

        if ($upstream->failed()) {
            throw new ServiceUnavailableHttpException(
                message: 'Puck AI returned '.$upstream->status().'.',
            );
        }

        return $this->streamBack($upstream->toPsrResponse()->getBody());
    }

    private function upstreamUrl(string $path): string
    {
        return rtrim((string) config('services.puck.host'), '/').'/'.ltrim($path, '/');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request): array
    {
        return [
            ...$request->all(),
            'context' => config('services.puck.context') ?: self::AGENT_CONTEXT,
            // Design mode lets the agent invent new component types instead of
            // sticking to our five blocks. `scripts` stays off regardless: a
            // generated <script> would run on the public page we serve to
            // customers, which is an XSS vector we do not want to open.
            'designMode' => ['allowed' => true, 'scripts' => false],
        ];
    }

    private function streamBack(StreamInterface $body): StreamedResponse
    {
        return response()->stream(
            function () use ($body): void {
                // An agent turn easily outlives PHP's default 30s limit, and the
                // script is idle waiting on the network rather than burning CPU.
                set_time_limit(0);

                while (! $body->eof()) {
                    // Stop reading when the browser goes away, so an abandoned
                    // chat doesn't hold the worker open or keep spending credits.
                    if (connection_aborted() !== 0) {
                        break;
                    }

                    echo $body->read(8192);

                    if (ob_get_level() > 0) {
                        ob_flush();
                    }

                    flush();
                }

                $body->close();
            },
            200,
            [
                'Content-Type' => 'text/event-stream',
                'Cache-Control' => 'no-cache',
                'X-Accel-Buffering' => 'no',
                'x-vercel-ai-ui-message-stream' => 'v1',
            ],
        );
    }
}
