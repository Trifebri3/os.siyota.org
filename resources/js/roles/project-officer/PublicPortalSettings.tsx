import * as React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    Camera,
    ExternalLink,
    Globe,
    Image as ImageIcon,
    Lock,
    MapPin,
    Trash2,
    Upload,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';

interface ProgramPublicItem {
    id: number;
    code: string;
    name: string;
    progress_percent: number;
    cover_url: string | null;
    gallery: Array<{
        index: number;
        url: string | null;
        caption: string;
        uploaded_at: string | null;
    }>;
}

interface ProjectPublicItem {
    id: number;
    code: string;
    name: string;
    status: string;
    publication_status: string;
    published_at: string | null;
    public_sites_count: number;
    programs: ProgramPublicItem[];
}

function ProgramPhotoManager({ program }: { program: ProgramPublicItem }) {
    const [coverFile, setCoverFile] = React.useState<File | null>(null);
    const [galleryFiles, setGalleryFiles] = React.useState<File[]>([]);
    const [caption, setCaption] = React.useState('');
    const [uploading, setUploading] = React.useState(false);

    const handleUpload = (e: React.FormEvent) => {
        e.preventDefault();
        if (!coverFile && galleryFiles.length === 0) return;

        setUploading(true);
        router.post(
            `/project-officer/public-portal/programs/${program.id}/photos`,
            {
                cover_photo: coverFile,
                gallery_photos: galleryFiles,
                caption,
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setCoverFile(null);
                    setGalleryFiles([]);
                    setCaption('');
                },
                onFinish: () => setUploading(false),
            },
        );
    };

    return (
        <div className="rounded-2xl border border-gray-100 bg-[#F8FBF9] p-4 space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p className="text-sm font-bold text-gray-900">
                        {program.code} — {program.name}
                    </p>
                    <p className="text-xs text-[#526058]">
                        Progres {program.progress_percent}% • {program.gallery.length} foto galeri publik
                    </p>
                </div>
                {program.cover_url ? (
                    <Badge variant="success">Foto Sampul Aktif</Badge>
                ) : (
                    <Badge variant="warning">Belum Ada Foto Sampul</Badge>
                )}
            </div>

            {program.cover_url && (
                <div className="space-y-1">
                    <p className="text-[11px] font-semibold text-[#526058]">Foto Sampul Utama:</p>
                    <img
                        src={program.cover_url}
                        alt={program.name}
                        className="h-40 w-full max-w-sm rounded-2xl object-cover border border-gray-200"
                    />
                </div>
            )}

            {program.gallery.length > 0 && (
                <div className="space-y-1.5">
                    <p className="text-[11px] font-semibold text-[#526058]">
                        Galeri Dokumentasi Dampak ({program.gallery.length} foto):
                    </p>
                    <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        {program.gallery.map((g) => (
                            <div
                                key={g.index}
                                className="group relative overflow-hidden rounded-xl border border-gray-200 bg-white"
                            >
                                {g.url && (
                                    <img
                                        src={g.url}
                                        alt={g.caption}
                                        className="h-24 w-full object-cover"
                                    />
                                )}
                                <p className="truncate px-2 py-1 text-[10px] text-gray-700">
                                    {g.caption || 'Dokumentasi'}
                                </p>
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.delete(
                                            `/project-officer/public-portal/programs/${program.id}/gallery/${g.index}`,
                                            { preserveScroll: true },
                                        )
                                    }
                                    className="absolute top-1.5 right-1.5 rounded-full bg-white/90 p-1 text-rose-600 shadow-xs hover:bg-rose-600 hover:text-white cursor-pointer"
                                    title="Hapus foto ini"
                                >
                                    <Trash2 className="h-3 w-3" />
                                </button>
                            </div>
                        ))}
                    </div>
                </div>
            )}

            <form
                onSubmit={handleUpload}
                className="rounded-2xl bg-white p-3.5 border border-gray-100 space-y-3"
            >
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <Label className="text-xs">Foto Sampul Program</Label>
                        <Input
                            type="file"
                            accept="image/*"
                            onChange={(e) => setCoverFile(e.target.files?.[0] ?? null)}
                            className="text-xs"
                        />
                    </div>
                    <div>
                        <Label className="text-xs">Tambah Foto Galeri Dampak (Multi)</Label>
                        <Input
                            type="file"
                            multiple
                            accept="image/*"
                            onChange={(e) => setGalleryFiles(Array.from(e.target.files ?? []))}
                            className="text-xs"
                        />
                    </div>
                    <div>
                        <Label className="text-xs">Keterangan / Caption Foto</Label>
                        <Input
                            value={caption}
                            onChange={(e) => setCaption(e.target.value)}
                            placeholder="Contoh: Pelatihan sanitasi Desa A"
                            className="text-xs"
                        />
                    </div>
                </div>
                <div className="flex justify-end">
                    <Button
                        type="submit"
                        size="sm"
                        disabled={uploading || (!coverFile && galleryFiles.length === 0)}
                    >
                        <Upload className="h-3.5 w-3.5" />
                        {uploading ? 'Mengunggah...' : 'Simpan Foto ke Portal Publik'}
                    </Button>
                </div>
            </form>
        </div>
    );
}

export default function PublicPortalSettings({ projects }: { projects: ProjectPublicItem[] }) {
    const togglePublish = (project: ProjectPublicItem) => {
        const nextStatus = project.publication_status === 'published' ? 'internal' : 'published';
        router.post(
            `/projects/${project.id}/publish`,
            { publication_status: nextStatus },
            { preserveScroll: true },
        );
    };

    return (
        <AppLayout
            title="Pengaturan Portal Publik (PO)"
            subtitle="Kendali penuh Project Officer atas proyek yang tampil di /public, foto sampul & galeri dokumentasi dampak setiap program, serta titik peta publik."
            primaryAction={
                <a href="/public" target="_blank" rel="noreferrer">
                    <Button variant="outline">
                        <ExternalLink className="h-4 w-4" />
                        Lihat Portal Publik (/public)
                    </Button>
                </a>
            }
        >
            <Head title="Pengaturan Portal Publik" />

            <div className="mb-6 rounded-2xl border border-[#144D29]/15 bg-[#E9F5EE] p-4 flex flex-wrap items-center justify-between gap-3 text-xs text-[#144D29]">
                <div className="flex items-center gap-2">
                    <Camera className="h-4 w-4 shrink-0" />
                    <span>
                        Setiap foto program yang diunggah di sini otomatis tampil di kartu program, galeri dampak, dan detail proyek pada <strong>Portal Transparansi Publik (/public)</strong>.
                    </span>
                </div>
                <Link
                    href="/project-officer/map"
                    className="inline-flex items-center gap-1 rounded-full bg-[#144D29] px-3.5 py-1.5 font-semibold text-white hover:bg-[#0F3A1F]"
                >
                    <MapPin className="h-3.5 w-3.5" />
                    Kelola Titik Peta Lokasi
                </Link>
            </div>

            <div className="space-y-6">
                {projects.length === 0 ? (
                    <Card>
                        <CardContent className="py-12 text-center text-sm text-[#526058]">
                            Belum ada proyek yang Anda kelola.
                        </CardContent>
                    </Card>
                ) : (
                    projects.map((p) => {
                        const isPublished = p.publication_status === 'published';
                        return (
                            <Card key={p.id}>
                                <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant={isPublished ? 'success' : 'warning'}>
                                                {isPublished ? (
                                                    <>
                                                        <Globe className="mr-1 inline h-3 w-3" />
                                                        Dipublikasikan di /public
                                                    </>
                                                ) : (
                                                    <>
                                                        <Lock className="mr-1 inline h-3 w-3" />
                                                        Internal (Tidak Tampil di Publik)
                                                    </>
                                                )}
                                            </Badge>
                                            <Badge variant="sage">
                                                <MapPin className="mr-1 inline h-3 w-3" />
                                                {p.public_sites_count} Titik Peta Publik
                                            </Badge>
                                        </div>
                                        <CardTitle className="mt-2 text-lg">
                                            {p.code} — {p.name}
                                        </CardTitle>
                                        <CardDescription>
                                            Unggah foto sampul dan galeri dokumentasi dampak untuk setiap program di bawah proyek ini.
                                        </CardDescription>
                                    </div>
                                    <Button
                                        type="button"
                                        variant={isPublished ? 'outline' : 'primary'}
                                        onClick={() => togglePublish(p)}
                                    >
                                        {isPublished
                                            ? 'Sembunyikan dari Publik'
                                            : 'Publikasikan ke Portal Publik'}
                                    </Button>
                                </CardHeader>
                                <CardContent className="space-y-4">
                                    {p.programs.length === 0 ? (
                                        <p className="text-xs text-[#526058] flex items-center gap-1.5">
                                            <ImageIcon className="h-4 w-4" />
                                            Belum ada program di dalam proyek ini.
                                        </p>
                                    ) : (
                                        p.programs.map((pr) => (
                                            <ProgramPhotoManager key={pr.id} program={pr} />
                                        ))
                                    )}
                                </CardContent>
                            </Card>
                        );
                    })
                )}
            </div>
        </AppLayout>
    );
}
