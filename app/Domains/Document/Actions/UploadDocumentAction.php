<?php

namespace App\Domains\Document\Actions;

use App\Domains\Document\Enums\ConfidentialityLevel;
use App\Domains\Document\Enums\DocumentApprovalStatus;
use App\Domains\Document\Models\Document;
use App\Domains\Document\Models\DocumentAccessLog;
use App\Domains\Document\Models\DocumentVersion;
use App\Domains\Document\Models\Folder;
use App\Domains\Governance\Services\AuditLogService;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UploadDocumentAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * @param  array{title: string, description?: ?string, category?: string, confidentiality_level?: string, change_notes?: ?string}  $data
     */
    public function execute(User $actor, Folder $folder, UploadedFile $file, array $data): Document
    {
        $path = $file->store("documents/folder-{$folder->id}", 'local');
        $checksum = hash_file('sha256', $file->getRealPath());

        return DB::transaction(function () use ($actor, $folder, $file, $data, $path, $checksum): Document {
            $docNumber = 'DOC-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));

            $document = Document::create([
                'folder_id' => $folder->id,
                'document_number' => $docNumber,
                'title' => trim($data['title']),
                'description' => $data['description'] ?? null,
                'category' => $data['category'] ?? 'general',
                'current_version' => 1,
                'owner_id' => $actor->id,
                'approval_status' => DocumentApprovalStatus::Draft,
                'confidentiality_level' => $data['confidentiality_level'] ?? $folder->confidentiality_level->value ?? ConfidentialityLevel::Internal->value,
                'is_public' => ($data['confidentiality_level'] ?? '') === ConfidentialityLevel::Public->value,
            ]);

            DocumentVersion::create([
                'document_id' => $document->id,
                'version_number' => 1,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                'file_size' => $file->getSize() ?: 0,
                'checksum_sha256' => $checksum,
                'uploaded_by' => $actor->id,
                'change_notes' => $data['change_notes'] ?? 'Initial upload',
                'created_at' => now(),
            ]);

            DocumentAccessLog::create([
                'document_id' => $document->id,
                'user_id' => $actor->id,
                'action' => 'upload',
                'ip_address' => request()?->ip(),
                'accessed_at' => now(),
            ]);

            $this->auditLog->record(
                action: 'document.uploaded',
                actor: $actor,
                subject: $document,
                description: "Uploaded document {$document->document_number} ({$document->title})",
                properties: ['folder_id' => $folder->id, 'version' => 1],
            );

            return $document->load('latestVersion');
        });
    }
}
