<?php

namespace App\Domains\Document\Actions;

use App\Domains\Document\Models\Document;
use App\Domains\Document\Models\DocumentAccessLog;
use App\Domains\Document\Models\DocumentVersion;
use App\Domains\Governance\Services\AuditLogService;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UploadDocumentVersionAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function execute(User $actor, Document $document, UploadedFile $file, ?string $changeNotes = null): DocumentVersion
    {
        $path = $file->store("documents/folder-{$document->folder_id}", 'local');
        $checksum = hash_file('sha256', $file->getRealPath());

        return DB::transaction(function () use ($actor, $document, $file, $changeNotes, $path, $checksum): DocumentVersion {
            $nextVersion = $document->current_version + 1;

            $version = DocumentVersion::create([
                'document_id' => $document->id,
                'version_number' => $nextVersion,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                'file_size' => $file->getSize() ?: 0,
                'checksum_sha256' => $checksum,
                'uploaded_by' => $actor->id,
                'change_notes' => $changeNotes ?: "Version {$nextVersion}",
                'created_at' => now(),
            ]);

            $document->update(['current_version' => $nextVersion]);

            DocumentAccessLog::create([
                'document_id' => $document->id,
                'user_id' => $actor->id,
                'action' => 'upload',
                'ip_address' => request()?->ip(),
                'accessed_at' => now(),
            ]);

            $this->auditLog->record(
                action: 'document.version_uploaded',
                actor: $actor,
                subject: $document,
                description: "Uploaded v{$nextVersion} for {$document->document_number}",
                properties: ['version' => $nextVersion],
            );

            return $version;
        });
    }
}
