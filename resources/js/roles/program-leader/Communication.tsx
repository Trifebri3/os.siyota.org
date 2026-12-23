import * as React from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Megaphone, Pin, Send } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface AnnouncementItem {
    id: number;
    program_id: number;
    program_code: string | null;
    program_name: string | null;
    author_name: string;
    category: string;
    title: string;
    message: string;
    is_pinned: boolean;
    created_at: string | null;
}

interface ProgramOption {
    id: number;
    code: string;
    name: string;
    project_code: string | null;
}

const CATEGORY_LABELS: Record<string, string> = {
    announcement: 'Pengumuman Program',
    schedule: 'Informasi Jadwal',
    reminder: 'Pengingat Deadline',
    coordination: 'Catatan Koordinasi',
};

export default function ProgramCommunication({
    announcements,
    programs,
    canBroadcast,
}: {
    announcements: AnnouncementItem[];
    programs: ProgramOption[];
    canBroadcast: boolean;
}) {
    const form = useForm({
        program_id: programs[0]?.id ? String(programs[0].id) : '',
        category: 'announcement',
        title: '',
        message: '',
        is_pinned: false,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(window.location.pathname, {
            preserveScroll: true,
            onSuccess: () => form.reset('title', 'message', 'is_pinned'),
        });
    };

    return (
        <AppLayout
            title="Komunikasi & Pengumuman Tim Program"
            subtitle="Ruang koordinasi resmi antara Project Leader (PL), Project Officer, dan seluruh anggota relawan program."
        >
            <Head title="Komunikasi Tim Program" />

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                {canBroadcast && (
                    <Card className="lg:col-span-1 h-fit">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Megaphone className="h-4 w-4 text-[#144D29]" />
                                Kirim Pengumuman Program
                            </CardTitle>
                            <CardDescription>
                                Setiap pengumuman & catatan koordinasi tersimpan permanen di riwayat komunikasi program.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={handleSubmit} className="space-y-4">
                                <div>
                                    <Label htmlFor="program_id">Program Tujuan</Label>
                                    <select
                                        id="program_id"
                                        value={form.data.program_id}
                                        onChange={(e) => form.setData('program_id', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        required
                                    >
                                        <option value="">Pilih program...</option>
                                        {programs.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.code} — {p.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <Label htmlFor="category">Kategori Pesan</Label>
                                    <select
                                        id="category"
                                        value={form.data.category}
                                        onChange={(e) => form.setData('category', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="announcement">Pengumuman Program</option>
                                        <option value="schedule">Informasi Jadwal</option>
                                        <option value="reminder">Pengingat Deadline</option>
                                        <option value="coordination">Catatan Koordinasi</option>
                                    </select>
                                </div>

                                <div>
                                    <Label htmlFor="title">Judul Pengumuman</Label>
                                    <Input
                                        id="title"
                                        value={form.data.title}
                                        onChange={(e) => form.setData('title', e.target.value)}
                                        placeholder="Contoh: Briefing Lapangan Sabtu Pagi"
                                        required
                                    />
                                </div>

                                <div>
                                    <Label htmlFor="message">Isi Pesan / Arahan</Label>
                                    <Textarea
                                        id="message"
                                        rows={4}
                                        value={form.data.message}
                                        onChange={(e) => form.setData('message', e.target.value)}
                                        placeholder="Tuliskan informasi jadwal, pengingat tugas, atau catatan koordinasi..."
                                        required
                                    />
                                </div>

                                <label className="flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        checked={form.data.is_pinned}
                                        onChange={(e) => form.setData('is_pinned', e.target.checked)}
                                        className="h-4 w-4 rounded accent-[#144D29]"
                                    />
                                    Sematkan (Pin) di bagian paling atas
                                </label>

                                <Button type="submit" className="w-full" disabled={form.processing}>
                                    <Send className="h-4 w-4" />
                                    {form.processing ? 'Mengirim...' : 'Kirim ke Anggota Program'}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <div className={canBroadcast ? 'lg:col-span-2 space-y-3' : 'lg:col-span-3 space-y-3'}>
                    {announcements.length === 0 ? (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-[#526058]">
                                Belum ada pengumuman atau catatan koordinasi pada program Anda.
                            </CardContent>
                        </Card>
                    ) : (
                        announcements.map((item) => (
                            <Card key={item.id}>
                                <CardContent className="p-5 space-y-2.5">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex flex-wrap items-center gap-2">
                                            {item.is_pinned && (
                                                <Badge variant="success">
                                                    <Pin className="mr-1 inline h-3 w-3" />
                                                    Disematkan
                                                </Badge>
                                            )}
                                            <Badge variant="sage">
                                                {CATEGORY_LABELS[item.category] ?? item.category}
                                            </Badge>
                                            {item.program_code && (
                                                <Badge variant="default">
                                                    {item.program_code} — {item.program_name}
                                                </Badge>
                                            )}
                                        </div>
                                        <span className="text-[11px] text-[#526058]">
                                            {item.created_at ? formatDateTime(item.created_at) : ''}
                                        </span>
                                    </div>
                                    <h3 className="text-base font-semibold text-gray-900">
                                        {item.title}
                                    </h3>
                                    <p className="text-sm text-gray-700 leading-relaxed whitespace-pre-line">
                                        {item.message}
                                    </p>
                                    <p className="text-xs text-[#526058] pt-1">
                                        Dikirim oleh <strong className="text-[#144D29]">{item.author_name}</strong>
                                    </p>
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
