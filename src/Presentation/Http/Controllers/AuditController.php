<?php

declare(strict_types=1);

namespace Presentation\Http\Controllers;

use Application\Audit\Commands\AskAuditorCommand;
use Application\Audit\Handlers\AskAuditorHandler;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class AuditController
{
    public function __construct(
        private AskAuditorHandler $askAuditorHandler,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Audit/Chat');
    }

    public function ask(Request $request): StreamedResponse
    {
        $request->validate([
            'question' => ['required', 'string', 'max:2000'],
        ]);

        $tenantId = $request->user()->tenant_id;

        if (! $tenantId) {
            return new StreamedResponse(function () {
                echo "data: {\"error\": \"No tenant assigned\"}\n\n";
            }, 400, ['Content-Type' => 'text/event-stream']);
        }

        $command = new AskAuditorCommand(
            tenantId: $tenantId,
            question: $request->input('question'),
        );

        $stream = $this->askAuditorHandler->handle($command);

        return new StreamedResponse(function () use ($stream) {
            foreach ($stream as $chunk) {
                echo 'data: '.json_encode(['text' => $chunk])."\n\n";
                ob_flush();
                flush();
            }
            echo "data: [DONE]\n\n";
            ob_flush();
            flush();
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
