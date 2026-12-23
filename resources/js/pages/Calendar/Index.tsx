import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Calendar as CalendarIcon, FileText, MapPin, Plus, QrCode } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface EventItem {
    id: number;
    title: string;
    description: string | null;
    category: string;
    category_label: string;
    starts_at: string;
    ends_at: string;
    location: string | null;
    online_url: string | null;
    organizer_name: string | null;
    attendance_required: boolean;
    open_session_id: number | null;
    latest_minute: {
        id: number;
        summary: string;
        decisions: string | null;
        action_items: Array<{
            id: number;
            title: string;
            task_id: number | null;
            assignee_name: string | null;
            due_date: string | null;
        }>;
    } | null;
}

const ACCENT_PALETTE = [
    'border-l-[#144D29] bg-[#E9F5EE]/70',
    'border-l-emerald-600 bg-emerald-50/70',
    'border-l-amber-500 bg-amber-50/70',
    'border-l-teal-600 bg-teal-50/70',
];

export default function CalendarIndex({
    events,
    categories,
    canCreate,
    canManageMinutes,
    canScanAttendance,
    users,
}: {
    events: EventItem[];
    categories: Array<{ value: string; label: string }>;
    canCreate: boolean;
    canManageMinutes: boolean;
    canScanAttendance: boolean;
    users: Array<{ id: number; name: string }>;
}) {
    const [showCreate, setShowCreate] = React.useState(false);
    const [minuteEventId, setMinuteEventId] = React.useState<number | null>(null);
    const today = new Date();
    const [selectedDayOffset, setSelectedDayOffset] = React.useState<number>(0);

    const weekDays = Array.from({ length: 7 }, (_, idx) => {
        const d = new Date(today);
        d.setDate(today.getDate() - 2 + idx);
        return {
            offset: idx - 2,
            dayName: new Intl.DateTimeFormat('id-ID', { weekday: 'short' }).format(d),
            dayNum: d.getDate(),
            monthLabel: new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(d),
        };
    });

    const form = useForm({
        title: '',
        category: 'general_team_meeting',
        starts_at: '',
        ends_at: '',
        location: '',
        online_url: '',
        description: '',
        attendance_required: true,
    });

    const minuteForm = useForm({
        summary: '',
        decisions: '',
        action_item_title: '',
        action_item_assignee_id: '',
        action_item_due_date: '',
        convert_to_task: true,
    });

    const submitEvent = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/calendar/events', {
            onSuccess: () => {
                form.reset();
                setShowCreate(false);
            },
        });
    };

    const submitMinutes = (e: React.FormEvent) => {
        e.preventDefault();
        if (!minuteEventId) return;
        minuteForm.post(`/calendar/events/${minuteEventId}/minutes`, {
            onSuccess: () => {
                minuteForm.reset();
                setMinuteEventId(null);
            },
        });
    };

    const openAttendanceSession = (eventId: number) => {
        router.post(`/attendance/events/${eventId}/sessions`, {
            require_selfie: true,
            require_gps: true,
            duration_minutes: 180,
        });
    };

    return (
        <AppLayout
            title="Kalender & Agenda"
            subtitle="Jadwal rapat, kegiatan lapangan, notulensi, dan sesi absensi QR terpusat."
            primaryAction={
                canCreate ? (
                    <Button type="button" onClick={() => setShowCreate(!showCreate)}>
                        <Plus className="h-4 w-4" />
                        {showCreate ? 'Tutup' : 'Tambah Agenda'}
                    </Button>
                ) : null
            }
        >
            <Head title="Kalender & Agenda" />

            {/* 7-Day Horizontal Week Strip (Persis Referensi Gambar — Aksen Hijau) */}
            <Card className="mb-6">
                <CardContent className="p-4">
                    <p className="mb-3 text-center text-sm font-semibold text-gray-900">
                        {weekDays[2]?.monthLabel}
                    </p>
                    <div className="grid grid-cols-7 gap-2">
                        {weekDays.map((d) => {
                            const active = selectedDayOffset === d.offset;
                            return (
                                <button
                                    key={d.offset}
                                    type="button"
                                    onClick={() => setSelectedDayOffset(d.offset)}
                                    className={`flex flex-col items-center rounded-2xl py-2.5 transition-all cursor-pointer ${
                                        active
                                            ? 'bg-[#144D29] text-white shadow-md shadow-[#144D29]/25 scale-105'
                                            : 'text-gray-600 hover:bg-[#E9F5EE] hover:text-[#144D29]'
                                    }`}
                                >
                                    <span className="text-[11px] font-medium opacity-80">
                                        {d.dayName}
                                    </span>
                                    <span className="mt-0.5 text-sm font-bold tabular-nums">
                                        {d.dayNum}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </CardContent>
            </Card>

            {canCreate && showCreate && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Jadwalkan Agenda Baru</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitEvent} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label htmlFor="ev_title">Judul Agenda</Label>
                                    <Input
                                        id="ev_title"
                                        value={form.data.title}
                                        onChange={(e) => form.setData('title', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="ev_cat">Kategori</Label>
                                    <select
                                        id="ev_cat"
                                        value={form.data.category}
                                        onChange={(e) => form.setData('category', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        {categories.map((c) => (
                                            <option key={c.value} value={c.value}>
                                                {c.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label htmlFor="starts_at">Waktu Mulai</Label>
                                    <Input
                                        id="starts_at"
                                        type="datetime-local"
                                        value={form.data.starts_at}
                                        onChange={(e) => form.setData('starts_at', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="ends_at">Waktu Selesai</Label>
                                    <Input
                                        id="ends_at"
                                        type="datetime-local"
                                        value={form.data.ends_at}
                                        onChange={(e) => form.setData('ends_at', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="location">Lokasi</Label>
                                    <Input
                                        id="location"
                                        value={form.data.location}
                                        onChange={(e) => form.setData('location', e.target.value)}
                                    />
                                </div>
                                <div className="flex items-end">
                                    <label className="flex items-center gap-2 text-sm text-gray-800">
                                        <input
                                            type="checkbox"
                                            checked={form.data.attendance_required}
                                            onChange={(e) =>
                                                form.setData(
                                                    'attendance_required',
                                                    e.target.checked,
                                                )
                                            }
                                        />
                                        Wajib Absensi QR
                                    </label>
                                </div>
                            </div>
                            <div className="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setShowCreate(false)}
                                >
                                    Batal
                                </Button>
                                <Button type="submit" disabled={form.processing}>
                                    Simpan Agenda
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="space-y-3.5">
                {events.length === 0 ? (
                    <Card>
                        <CardContent className="py-12 text-center text-sm text-[#526058]">
                            <CalendarIcon className="mx-auto mb-2 h-8 w-8 text-[#6B8E78]" />
                            Belum ada agenda terjadwal.
                        </CardContent>
                    </Card>
                ) : (
                    events.map((ev, idx) => (
                        <div
                            key={ev.id}
                            className={`smooth-card rounded-2xl border border-emerald-950/[0.05] border-l-4 p-4 shadow-[0_2px_10px_rgba(20,77,41,0.04)] ${ACCENT_PALETTE[idx % ACCENT_PALETTE.length]}`}
                        >
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge variant="sage">{ev.category_label}</Badge>
                                        {ev.attendance_required && (
                                            <Badge variant="info">Wajib Absensi QR</Badge>
                                        )}
                                    </div>
                                    <h3 className="mt-1.5 text-base font-bold text-gray-900">
                                        {ev.title}
                                    </h3>
                                    <p className="mt-0.5 text-xs text-[#526058]">
                                        {formatDateTime(ev.starts_at)} — {formatDateTime(ev.ends_at)}
                                        {ev.location && (
                                            <span className="ml-2 inline-flex items-center gap-1">
                                                <MapPin className="h-3 w-3" />
                                                {ev.location}
                                            </span>
                                        )}
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    {canScanAttendance && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="primary"
                                            onClick={() => openAttendanceSession(ev.id)}
                                        >
                                            <QrCode className="h-3.5 w-3.5" />
                                            Buka Sesi QR
                                        </Button>
                                    )}
                                    {canManageMinutes && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                setMinuteEventId(
                                                    minuteEventId === ev.id ? null : ev.id,
                                                )
                                            }
                                        >
                                            <FileText className="h-3.5 w-3.5" />
                                            Notulensi
                                        </Button>
                                    )}
                                </div>
                            </div>

                            {ev.latest_minute && (
                                <div className="mt-3 rounded-xl bg-white/80 p-3 text-xs space-y-1">
                                    <p className="font-semibold text-[#144D29]">Notulensi Rapat</p>
                                    <p className="text-gray-800">{ev.latest_minute.summary}</p>
                                    {ev.latest_minute.action_items.length > 0 && (
                                        <p className="text-[#526058]">
                                            Tindak lanjut:{' '}
                                            {ev.latest_minute.action_items
                                                .map((a) => a.title)
                                                .join('; ')}
                                        </p>
                                    )}
                                </div>
                            )}

                            {minuteEventId === ev.id && (
                                <form
                                    onSubmit={submitMinutes}
                                    className="mt-3 border-t border-black/5 pt-3 space-y-3"
                                >
                                    <div>
                                        <Label>Ringkasan Notulensi</Label>
                                        <Textarea
                                            value={minuteForm.data.summary}
                                            onChange={(e) =>
                                                minuteForm.setData('summary', e.target.value)
                                            }
                                            required
                                        />
                                    </div>
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <Input
                                            placeholder="Item tindak lanjut (opsional)"
                                            value={minuteForm.data.action_item_title}
                                            onChange={(e) =>
                                                minuteForm.setData(
                                                    'action_item_title',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <select
                                            value={minuteForm.data.action_item_assignee_id}
                                            onChange={(e) =>
                                                minuteForm.setData(
                                                    'action_item_assignee_id',
                                                    e.target.value,
                                                )
                                            }
                                            className="h-11 rounded-2xl border border-gray-200 bg-white px-3 text-sm"
                                        >
                                            <option value="">Penanggung jawab...</option>
                                            {users.map((u) => (
                                                <option key={u.id} value={u.id}>
                                                    {u.name}
                                                </option>
                                            ))}
                                        </select>
                                        <Button type="submit" disabled={minuteForm.processing}>
                                            Simpan Notulensi & Tugas
                                        </Button>
                                    </div>
                                </form>
                            )}
                        </div>
                    ))
                )}
            </div>
        </AppLayout>
    );
}
