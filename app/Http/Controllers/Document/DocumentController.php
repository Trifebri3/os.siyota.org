<?php

namespace App\Http\Controllers\Document;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Document\Actions\CreateFolderAction;
use App\Domains\Document\Actions\UploadDocumentAction;
use App\Domains\Document\Actions\UploadDocumentVersionAction;
use App\Domains\Document\Enums\ConfidentialityLevel;
use App\Domains\Document\Models\Document;
use App\Domains\Document\Models\DocumentAccessLog;
use App\Domains\Document\Models\DocumentPermission;
use App\Domains\Document\Models\Folder;
use App\Domains\Document\Requests\StoreFolderRequest;
use App\Domains\Document\Requests\UploadDocumentRequest;
use App\Domains\Document\Services\DocumentAccessService;
use App\Domains\Organization\Models\Organization;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(private readonly DocumentAccessService $accessService) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $folderId = $request->query('folder_id');
        $search = trim((string) $request->query('search', ''));

        $currentFolder = null;
        if ($folderId) {
            $currentFolder = Folder::with(['parent', 'project', 'program'])->findOrFail($folderId);
            $this->authorize('view', $currentFolder);
        }

        $subfoldersQuery = Folder::query()
            ->with(['project', 'program'])
            ->when(
                $currentFolder !== null,
                fn ($q) => $q->where('parent_id', $currentFolder->id),
                fn ($q) => $q->whereNull('parent_id')
            )
            ->orderBy('name');

        $visibleFolders = $subfoldersQuery->get()
            ->filter(fn (Folder $f) => $this->accessService->canAccessFolder($user, $f, 'view'))
            ->values()
            ->map(fn (Folder $f) => [
                'id' => $f->id,
                'name' => $f->name,
                'confidentiality_level' => $f->confidentiality_level->value,
                'confidentiality_label' => $f->confidentiality_level->label(),
                'is_system_folder' => $f->is_system_folder,
            ]);

        $documents = collect();
        if ($currentFolder !== null) {
            $documents = Document::query()
                ->with(['owner:id,name', 'latestVersion'])
                ->where('folder_id', $currentFolder->id)
                ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('document_number', 'like', "%{$search}%");
                }))
                ->latest()
                ->get()
                ->filter(fn (Document $d) => $this->accessService->canAccessDocument($user, $d, 'view'))
                ->values()
                ->map(fn (Document $d) => [
                    'id' => $d->id,
                    'document_number' => $d->document_number,
                    'title' => $d->title,
                    'category' => $d->category,
                    'current_version' => $d->current_version,
                    'approval_status' => $d->approval_status->value,
                    'confidentiality_level' => $d->confidentiality_level->value,
                    'owner_name' => $d->owner?->name,
                    'original_name' => $d->latestVersion?->original_name,
                    'file_size' => $d->latestVersion?->file_size ?? 0,
                    'updated_at' => $d->updated_at?->toIso8601String(),
                    'can_download' => $this->accessService->canAccessDocument($user, $d, 'download'),
                ]);
        }

        $activeUsers = User::where('membership_status', MembershipStatus::Active->value)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return Inertia::render('Documents/Index', [
            'currentFolder' => $currentFolder ? [
                'id' => $currentFolder->id,
                'name' => $currentFolder->name,
                'parent_id' => $currentFolder->parent_id,
                'confidentiality_level' => $currentFolder->confidentiality_level->value,
                'breadcrumbs' => $currentFolder->breadcrumbs(),
                'can_upload' => $user->can('upload', $currentFolder),
                'can_create_subfolder' => $user->can('create', [Folder::class, $currentFolder]),
                'can_manage_permissions' => $user->can('managePermissions', $currentFolder),
            ] : null,
            'folders' => $visibleFolders,
            'documents' => $documents,
            'filters' => ['search' => $search],
            'confidentialityOptions' => array_map(
                fn ($c) => ['value' => $c->value, 'label' => $c->label()],
                ConfidentialityLevel::cases()
            ),
            'canCreateRootFolder' => $user->can('create', [Folder::class, null]),
            'users' => $activeUsers,
        ]);
    }

    public function storeFolder(StoreFolderRequest $request, CreateFolderAction $action): RedirectResponse
    {
        $parent = $request->filled('parent_id') ? Folder::findOrFail($request->integer('parent_id')) : null;
        $this->authorize('create', [Folder::class, $parent]);

        $organization = Organization::query()->firstOrFail();
        $action->execute($request->user(), $organization, $request->validated());

        return back()->with('success', 'Folder created.');
    }

    public function uploadDocument(UploadDocumentRequest $request, Folder $folder, UploadDocumentAction $action): RedirectResponse
    {
        $this->authorize('upload', $folder);

        $action->execute($request->user(), $folder, $request->file('file'), $request->validated());

        return back()->with('success', 'Document uploaded.');
    }

    public function uploadVersion(Request $request, Document $document, UploadDocumentVersionAction $action): RedirectResponse
    {
        $this->authorize('uploadVersion', $document);

        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'max:25600',
                'mimes:pdf,doc,docx,xls,xlsx,csv,ppt,pptx,jpg,jpeg,png,webp,mp4,webm,txt',
            ],
            'change_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $action->execute($request->user(), $document, $request->file('file'), $validated['change_notes'] ?? null);

        return back()->with('success', 'New document version uploaded.');
    }

    public function download(Request $request, Document $document): StreamedResponse
    {
        $this->authorize('download', $document);

        $version = $document->latestVersion;
        abort_if($version === null || ! Storage::disk('local')->exists($version->file_path), 404);

        DocumentAccessLog::create([
            'document_id' => $document->id,
            'user_id' => $request->user()->id,
            'action' => 'download',
            'ip_address' => $request->ip(),
            'accessed_at' => now(),
        ]);

        return Storage::disk('local')->download($version->file_path, $version->original_name);
    }

    public function grantFolderPermission(Request $request, Folder $folder): RedirectResponse
    {
        $this->authorize('managePermissions', $folder);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'access_level' => ['required', 'in:none,view,download,upload,manage'],
        ]);

        DocumentPermission::updateOrCreate(
            [
                'permissionable_type' => 'folder',
                'permissionable_id' => $folder->id,
                'grantee_type' => 'user',
                'grantee_id' => $validated['user_id'],
            ],
            [
                'access_level' => $validated['access_level'],
            ]
        );

        return back()->with('success', 'Folder permission updated.');
    }
}
