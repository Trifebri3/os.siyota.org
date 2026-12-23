import * as React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import {
    ChevronRight,
    Download,
    FileText,
    Folder as FolderIcon,
    FolderPlus,
    Lock,
    Upload,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface FolderItem {
    id: number;
    name: string;
    confidentiality_level: string;
    confidentiality_label: string;
    is_system_folder: boolean;
}

interface DocumentItem {
    id: number;
    document_number: string;
    title: string;
    category: string;
    current_version: number;
    approval_status: string;
    confidentiality_level: string;
    owner_name: string | null;
    original_name: string | null;
    file_size: number;
    updated_at: string | null;
    can_download: boolean;
}

interface CurrentFolder {
    id: number;
    name: string;
    parent_id: number | null;
    confidentiality_level: string;
    breadcrumbs: Array<{ id: number; name: string }>;
    can_upload: boolean;
    can_create_subfolder: boolean;
    can_manage_permissions: boolean;
}

interface Option {
    value: string;
    label: string;
}

export default function DocumentsIndex({
    currentFolder,
    folders,
    documents,
    confidentialityOptions,
    canCreateRootFolder,
}: {
    currentFolder: CurrentFolder | null;
    folders: FolderItem[];
    documents: DocumentItem[];
    confidentialityOptions: Option[];
    canCreateRootFolder: boolean;
}) {
    const [showFolderForm, setShowFolderForm] = React.useState(false);
    const [showUploadForm, setShowUploadForm] = React.useState(false);

    const folderForm = useForm({
        name: '',
        parent_id: currentFolder?.id ?? null,
        confidentiality_level: 'internal',
    });

    const uploadForm = useForm<{
        title: string;
        category: string;
        confidentiality_level: string;
        file: File | null;
    }>({
        title: '',
        category: 'general',
        confidentiality_level: currentFolder?.confidentiality_level ?? 'internal',
        file: null,
    });

    const submitFolder = (e: React.FormEvent) => {
        e.preventDefault();
        folderForm.post('/documents/folders', {
            onSuccess: () => {
                folderForm.reset('name');
                setShowFolderForm(false);
            },
        });
    };

    const submitUpload = (e: React.FormEvent) => {
        e.preventDefault();
        if (!currentFolder) return;
        uploadForm.post(`/documents/folders/${currentFolder.id}/upload`, {
            forceFormData: true,
            onSuccess: () => {
                uploadForm.reset();
                setShowUploadForm(false);
            },
        });
    };

    const formatBytes = (bytes: number) => {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    };

    const canCreateFolder = currentFolder
        ? currentFolder.can_create_subfolder
        : canCreateRootFolder;

    return (
        <AppLayout
            title="Document Repository"
            subtitle="Hierarchical project & program folders with confidentiality enforcement, versioning, and access logs."
            primaryAction={
                <div className="flex items-center gap-2">
                    {canCreateFolder && (
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => setShowFolderForm(!showFolderForm)}
                        >
                            <FolderPlus className="h-4 w-4" />
                            New Folder
                        </Button>
                    )}
                    {currentFolder?.can_upload && (
                        <Button
                            type="button"
                            onClick={() => setShowUploadForm(!showUploadForm)}
                        >
                            <Upload className="h-4 w-4" />
                            Upload Document
                        </Button>
                    )}
                </div>
            }
        >
            <Head title="Document Repository" />

            {/* Breadcrumbs */}
            <nav className="mb-5 flex flex-wrap items-center gap-1.5 text-sm text-[#526058]">
                <Link href="/documents" className="font-medium hover:text-[#144D29]">
                    Organization Root
                </Link>
                {currentFolder?.breadcrumbs.map((crumb) => (
                    <React.Fragment key={crumb.id}>
                        <ChevronRight className="h-4 w-4 text-gray-400" />
                        <Link
                            href={`/documents?folder_id=${crumb.id}`}
                            className="font-medium hover:text-[#144D29]"
                        >
                            {crumb.name}
                        </Link>
                    </React.Fragment>
                ))}
            </nav>

            {showFolderForm && canCreateFolder && (
                <Card className="mb-5">
                    <CardHeader>
                        <CardTitle>Create Subfolder</CardTitle>
                        <CardDescription>
                            Restricted and Confidential folders are never exposed automatically via parent project membership.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitFolder} className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <Label htmlFor="folder_name">Folder Name</Label>
                                <Input
                                    id="folder_name"
                                    value={folderForm.data.name}
                                    onChange={(e) => folderForm.setData('name', e.target.value)}
                                    required
                                />
                            </div>
                            <div>
                                <Label htmlFor="folder_conf">Confidentiality</Label>
                                <select
                                    id="folder_conf"
                                    value={folderForm.data.confidentiality_level}
                                    onChange={(e) =>
                                        folderForm.setData('confidentiality_level', e.target.value)
                                    }
                                    className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                >
                                    {confidentialityOptions.map((c) => (
                                        <option key={c.value} value={c.value}>
                                            {c.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="flex items-end gap-2">
                                <Button type="submit" disabled={folderForm.processing}>
                                    Create
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setShowFolderForm(false)}
                                >
                                    Cancel
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            {showUploadForm && currentFolder?.can_upload && (
                <Card className="mb-5">
                    <CardHeader>
                        <CardTitle>Upload Document to "{currentFolder.name}"</CardTitle>
                        <CardDescription>
                            Supported: PDF, DOCX, XLSX, PPTX, JPG, PNG, WebP, MP4, WebM (max 25 MB).
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitUpload} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <Label htmlFor="doc_title">Document Title</Label>
                                    <Input
                                        id="doc_title"
                                        value={uploadForm.data.title}
                                        onChange={(e) => uploadForm.setData('title', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="doc_cat">Category</Label>
                                    <Input
                                        id="doc_cat"
                                        value={uploadForm.data.category}
                                        onChange={(e) =>
                                            uploadForm.setData('category', e.target.value)
                                        }
                                        placeholder="TOR / RAB / Report"
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="doc_file">File</Label>
                                    <Input
                                        id="doc_file"
                                        type="file"
                                        onChange={(e) =>
                                            uploadForm.setData('file', e.target.files?.[0] ?? null)
                                        }
                                        required
                                    />
                                    {uploadForm.errors.file && (
                                        <p className="mt-1 text-xs text-red-700">
                                            {uploadForm.errors.file}
                                        </p>
                                    )}
                                </div>
                            </div>
                            <div className="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setShowUploadForm(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={uploadForm.processing}>
                                    {uploadForm.processing ? 'Uploading...' : 'Upload'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            {/* Subfolders Grid */}
            <div className="mb-6">
                <h2 className="mb-3 text-sm font-semibold text-gray-800">
                    Folders ({folders.length})
                </h2>
                {folders.length === 0 ? (
                    <Card>
                        <CardContent className="py-6 text-center text-sm text-[#526058]">
                            No subfolders in this location.
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        {folders.map((folder) => (
                            <Link
                                key={folder.id}
                                href={`/documents?folder_id=${folder.id}`}
                                className="flex items-center justify-between rounded-lg border border-gray-200 bg-white p-3.5 transition-colors hover:border-[#144D29]/50 hover:bg-[#EDF4EF]/40"
                            >
                                <div className="flex items-center gap-2.5 min-w-0">
                                    <FolderIcon className="h-5 w-5 shrink-0 text-[#144D29]" />
                                    <span className="truncate text-sm font-medium text-gray-900">
                                        {folder.name}
                                    </span>
                                </div>
                                {['restricted', 'confidential'].includes(
                                    folder.confidentiality_level,
                                ) && <Lock className="h-3.5 w-3.5 shrink-0 text-amber-700" />}
                            </Link>
                        ))}
                    </div>
                )}
            </div>

            {/* Documents Table */}
            {currentFolder && (
                <Card>
                    <CardHeader>
                        <CardTitle>Documents ({documents.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="p-0">
                        {documents.length === 0 ? (
                            <div className="p-8 text-center text-sm text-[#526058]">
                                No documents uploaded to this folder yet.
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-gray-100 bg-[#F8F9F7] text-xs uppercase text-[#526058]">
                                        <tr>
                                            <th className="px-4 py-3">Document</th>
                                            <th className="px-4 py-3">Version</th>
                                            <th className="px-4 py-3">Confidentiality</th>
                                            <th className="px-4 py-3">Owner</th>
                                            <th className="px-4 py-3">Updated</th>
                                            <th className="px-4 py-3 text-right">Download</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-100">
                                        {documents.map((doc) => (
                                            <tr key={doc.id} className="hover:bg-gray-50/70">
                                                <td className="px-4 py-3">
                                                    <div className="flex items-center gap-2">
                                                        <FileText className="h-4 w-4 shrink-0 text-[#6B8E78]" />
                                                        <div>
                                                            <p className="font-medium text-gray-900">
                                                                {doc.title}
                                                            </p>
                                                            <p className="font-mono text-xs text-[#526058]">
                                                                {doc.document_number} •{' '}
                                                                {formatBytes(doc.file_size)}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <Badge variant="sage">v{doc.current_version}</Badge>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <Badge
                                                        variant={
                                                            ['restricted', 'confidential'].includes(
                                                                doc.confidentiality_level,
                                                            )
                                                                ? 'warning'
                                                                : 'default'
                                                        }
                                                    >
                                                        {doc.confidentiality_level}
                                                    </Badge>
                                                </td>
                                                <td className="px-4 py-3 text-gray-700">
                                                    {doc.owner_name ?? '—'}
                                                </td>
                                                <td className="px-4 py-3 text-xs text-[#526058]">
                                                    {formatDateTime(doc.updated_at)}
                                                </td>
                                                <td className="px-4 py-3 text-right">
                                                    {doc.can_download && (
                                                        <a
                                                            href={`/documents/${doc.id}/download`}
                                                            className="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-800 hover:bg-gray-50"
                                                        >
                                                            <Download className="h-3.5 w-3.5" />
                                                            Download
                                                        </a>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}
        </AppLayout>
    );
}
