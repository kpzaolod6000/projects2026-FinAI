<?php

declare(strict_types=1);

namespace Presentation\Http\Controllers;

use Application\Document\Commands\IngestDocumentCommand;
use Application\Document\Handlers\IngestDocumentHandler;
use Application\Document\Handlers\ListDocumentsHandler;
use Application\Document\Queries\ListDocumentsQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class DocumentController
{
    public function __construct(
        private ListDocumentsHandler $listDocumentsHandler,
        private IngestDocumentHandler $ingestDocumentHandler,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $request->user()->tenant_id;

        $documents = $tenantId
            ? $this->listDocumentsHandler->handle(new ListDocumentsQuery($tenantId))
            : [];

        $documentsArray = array_map(fn ($doc) => [
            'id' => $doc->id()->value,
            'original_name' => $doc->originalName(),
            'type' => $doc->type()->value,
            'status' => $doc->status()->value,
            'uploaded_at' => $doc->uploadedAt()->format('Y-m-d H:i:s'),
        ], $documents);

        return Inertia::render('Documents/Index', [
            'documents' => $documentsArray,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:20480'],
        ]);

        $file = $request->file('file');
        $tenantId = $request->user()->tenant_id;

        if (! $tenantId) {
            return back()->withErrors(['file' => 'No tenant assigned to user.']);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $typeMap = [
            'pdf' => 'pdf',
            'csv' => 'csv',
            'xlsx' => 'excel',
            'xls' => 'excel',
            'png' => 'image',
            'jpg' => 'image',
            'jpeg' => 'image',
        ];

        $type = $typeMap[$extension] ?? 'pdf';
        $storagePath = $file->store('documents', 'local');

        $this->ingestDocumentHandler->handle(new IngestDocumentCommand(
            tenantId: $tenantId,
            originalName: $file->getClientOriginalName(),
            storagePath: $storagePath,
            type: $type,
        ));

        return back()->with('success', 'Document uploaded successfully.');
    }
}
