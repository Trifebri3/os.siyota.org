import * as React from 'react';
import { Head, router } from '@inertiajs/react';
import {
    Award,
    BookOpen,
    Camera,
    CheckCircle2,
    Clock,
    FileCheck2,
    FolderKanban,
    GraduationCap,
    Layers,
    Send,
    Sparkles,
    Users,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface ContributionRecord {
    total_projects: number;
    total_programs: number;
    total_attendances: number;
    completed_tasks: number;
    total_tasks: number;
    contribution_hours: number;
    logbooks_count: number;
    approved_reports: number;
}

interface Recognition {
    title: string;
    description: string;
    verified: boolean;
}

interface ImpactStoryItem {
    id: number;
    title: string;
    story: string;
    photo_url: string | null;
    status: string;
    project_name: string | null;
    program_name: string | null;
    created_at: string | null;
}

export default function VolunteerContributions({
    record,
    recognitions,
    development,
    stories,
    projects,
    programs,
}: {
    record: ContributionRecord;
    recognitions: Recognition[];
    development: {
        education: string | null;
        interests: string | null;
        bio: string | null;
        evaluations: Array<{
            id: number;
            period_label: string;
            overall_score: number | null;
            status: string;
        }>;
    };
    stories: ImpactStoryItem[];
    projects: Array<{ id: number; code: string; name: string }>;
    programs: Array<{ id: number; project_id: number; code: string; name: string }>;
}) {
    const [title, setTitle] = React.useState('');
    const [story, setStory] = React.useState('');
    const [projectId, setProjectId] = React.useState(projects[0]?.id ? String(projects[0].id) : '');
    const [programId, setProgramId] = React.useState(programs[0]?.id ? String(programs[0].id) : '');
    const [photo, setPhoto] = React.useState<File | null>(null);
    const [submitting, setSubmitting] = React.useState(false);

    const handleStorySubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSubmitting(true);
        router.post(
            '/volunteer/contributions/stories',
            {
                project_id: projectId || null,
                program_id: programId || null,
                title,
                story,
                photo,
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setTitle('');
                    setStory('');
                    setPhoto(null);
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const stats = [
        { label: 'Proyek Diikuti', value: record.total_projects, icon: FolderKanban },
        { label: 'Program Diikuti', value: record.total_programs, icon: Layers },
        { label: 'Total Kehadiran', value: record.total_attendances, icon: Users },
        { label: 'Tugas Selesai', value: `${record.completed_tasks}/${record.total_tasks}`, icon: CheckCircle2 },
        { label: 'Jam Kontribusi', value: `${record.contribution_hours} jam`, icon: Clock },
        { label: 'Laporan Disetujui', value: record.approved_reports, icon: FileCheck2 },
    ];

    return (
        <AppLayout
            title="Rekam Kontribusi & Dampak Saya"
            subtitle="Jejak kontribusi terverifikasi, perkembangan kompetensi, apresiasi relawan, dan cerita dampak lapangan (Impact Story)."
        >
            <Head title="Kontribusi & Dampak Saya" />

            {/* Ringkasan Rekam Jejak Kontribusi */}
            <div className="mb-6 grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-6">
                {stats.map((s) => {
                    const Icon = s.icon;
                    return (
                        <Card key={s.label}>
                            <CardContent className="p-4">
                                <div className="flex h-9 w-9 items-center justify-center rounded-2xl bg-[#E9F5EE] text-[#144D29] mb-2.5">
                                    <Icon className="h-4 w-4" />
                                </div>
                                <p className="text-xl font-bold text-gray-900">{s.value}</p>
                                <p className="text-xs text-[#526058] mt-0.5">{s.label}</p>
                            </CardContent>
                        </Card>
                    );
                })}
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                {/* Kiri: Apresiasi Terverifikasi & Pengembangan Kompetensi */}
                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Award className="h-4 w-4 text-[#144D29]" />
                                Apresiasi Relawan (Terverifikasi)
                            </CardTitle>
                            <CardDescription>
                                Penghargaan berbasis kontribusi dan tugas yang telah diverifikasi, bukan sekadar kehadiran.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {recognitions.length === 0 ? (
                                <p className="text-xs text-[#526058]">
                                    Selesaikan tugas, isi logbook, atau kirim laporan kegiatan untuk membuka lencana apresiasi terverifikasi.
                                </p>
                            ) : (
                                recognitions.map((rec) => (
                                    <div
                                        key={rec.title}
                                        className="rounded-2xl border border-[#144D29]/15 bg-[#F4F9F6] p-3.5"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <p className="text-sm font-semibold text-[#144D29]">
                                                {rec.title}
                                            </p>
                                            <Badge variant="success">Terverifikasi</Badge>
                                        </div>
                                        <p className="mt-1 text-xs text-[#526058]">
                                            {rec.description}
                                        </p>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <GraduationCap className="h-4 w-4 text-[#144D29]" />
                                Pengembangan Kompetensi
                            </CardTitle>
                            <CardDescription>
                                Ringkasan pendidikan, bidang minat, keahlian, dan riwayat evaluasi mandiri.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3 text-xs">
                            <div>
                                <p className="font-semibold text-gray-800">Riwayat Pendidikan</p>
                                <p className="text-[#526058] mt-0.5">
                                    {development.education || 'Belum diisi — lengkapi di menu Profil Saya.'}
                                </p>
                            </div>
                            <div>
                                <p className="font-semibold text-gray-800">Bidang Minat</p>
                                <p className="text-[#526058] mt-0.5">
                                    {development.interests || 'Belum diisi — lengkapi di menu Profil Saya.'}
                                </p>
                            </div>
                            <div>
                                <p className="font-semibold text-gray-800">Riwayat Evaluasi Mandiri</p>
                                {development.evaluations.length === 0 ? (
                                    <p className="text-[#526058] mt-0.5">Belum ada evaluasi mandiri tercatat.</p>
                                ) : (
                                    <div className="mt-1.5 space-y-1.5">
                                        {development.evaluations.map((ev) => (
                                            <div
                                                key={ev.id}
                                                className="flex items-center justify-between rounded-xl bg-[#F4F7F5] px-3 py-2"
                                            >
                                                <span className="font-medium text-gray-800">
                                                    {ev.period_label}
                                                </span>
                                                <Badge variant="sage">
                                                    Skor: {ev.overall_score ?? '—'}
                                                </Badge>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        </CardContent>
                    </Card>
                </div>

                {/* Kanan: Impact Story (Cerita & Dokumentasi Lapangan) */}
                <div className="lg:col-span-2 space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Sparkles className="h-4 w-4 text-[#144D29]" />
                                Kirim Impact Story (Cerita Dampak Lapangan)
                            </CardTitle>
                            <CardDescription>
                                Bagikan pengalaman, kisah penerima manfaat, dan foto dokumentasi lapangan sebagai bahan komunikasi dampak organisasi.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={handleStorySubmit} className="space-y-4">
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <Label htmlFor="story_project">Proyek Terkait</Label>
                                        <select
                                            id="story_project"
                                            value={projectId}
                                            onChange={(e) => setProjectId(e.target.value)}
                                            className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        >
                                            <option value="">Umum</option>
                                            {projects.map((p) => (
                                                <option key={p.id} value={p.id}>
                                                    {p.code} — {p.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div>
                                        <Label htmlFor="story_program">Program Terkait</Label>
                                        <select
                                            id="story_program"
                                            value={programId}
                                            onChange={(e) => setProgramId(e.target.value)}
                                            className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        >
                                            <option value="">Umum</option>
                                            {programs.map((pr) => (
                                                <option key={pr.id} value={pr.id}>
                                                    {pr.code} — {pr.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <Label htmlFor="story_title">Judul Cerita Dampak</Label>
                                    <Input
                                        id="story_title"
                                        value={title}
                                        onChange={(e) => setTitle(e.target.value)}
                                        placeholder="Contoh: Perubahan Akses Air Bersih di Dusun Mekar"
                                        required
                                    />
                                </div>

                                <div>
                                    <Label htmlFor="story_body">Cerita & Pengalaman Lapangan</Label>
                                    <Textarea
                                        id="story_body"
                                        rows={4}
                                        value={story}
                                        onChange={(e) => setStory(e.target.value)}
                                        placeholder="Ceritakan apa yang terjadi di lapangan, manfaat yang dirasakan masyarakat, dan pembelajaran penting..."
                                        required
                                    />
                                </div>

                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <label className="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-[#F4F7F5] px-4 py-2 text-xs font-medium text-gray-700 hover:bg-[#E9F5EE] hover:text-[#144D29] cursor-pointer transition-colors">
                                        <Camera className="h-4 w-4" />
                                        <span>{photo ? photo.name : 'Lampirkan Foto Lapangan (Opsional)'}</span>
                                        <input
                                            type="file"
                                            accept="image/*"
                                            className="hidden"
                                            onChange={(e) => setPhoto(e.target.files?.[0] ?? null)}
                                        />
                                    </label>

                                    <Button type="submit" disabled={submitting}>
                                        <Send className="h-4 w-4" />
                                        {submitting ? 'Mengirim...' : 'Kirim Impact Story'}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <BookOpen className="h-4 w-4 text-[#144D29]" />
                                Riwayat Impact Story Saya ({stories.length})
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {stories.length === 0 ? (
                                <p className="text-sm text-[#526058]">
                                    Anda belum mengirimkan Impact Story. Mulai bagikan cerita dampak dari kegiatan lapangan Anda!
                                </p>
                            ) : (
                                stories.map((item) => (
                                    <div
                                        key={item.id}
                                        className="rounded-2xl border border-gray-100 bg-[#F8FBF9] p-4 space-y-2.5"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <h4 className="text-sm font-semibold text-gray-900">
                                                {item.title}
                                            </h4>
                                            <Badge variant={item.status === 'published' ? 'success' : 'sage'}>
                                                {item.status === 'published' ? 'Dipublikasikan' : 'Terkirim'}
                                            </Badge>
                                        </div>
                                        {(item.project_name || item.program_name) && (
                                            <p className="text-xs text-[#144D29] font-medium">
                                                {[item.project_name, item.program_name].filter(Boolean).join(' • ')}
                                            </p>
                                        )}
                                        {item.photo_url && (
                                            <img
                                                src={item.photo_url}
                                                alt={item.title}
                                                className="max-h-64 w-full rounded-xl object-cover"
                                            />
                                        )}
                                        <p className="text-xs text-gray-700 leading-relaxed whitespace-pre-line">
                                            {item.story}
                                        </p>
                                        <p className="text-[11px] text-[#526058]">
                                            Dikirim pada {item.created_at ? formatDateTime(item.created_at) : ''}
                                        </p>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
