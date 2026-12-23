import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import {
    BellRing,
    CalendarClock,
    CheckCircle2,
    FileText,
    History,
    Mail,
    MessageCircle,
    RefreshCw,
    Send,
    Users,
    XCircle,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

type TabKey =
    | 'overview'
    | 'broadcast'
    | 'whatsapp'
    | 'email'
    | 'templates'
    | 'rules'
    | 'scheduled'
    | 'history';

interface IntegrationData {
    provider: string;
    sender_name: string;
    sender_identifier: string;
    status: string;
    has_credentials: boolean;
    last_verified_at: string | null;
}

interface TemplateItem {
    id: number;
    name: string;
    category: string;
    channel: string;
    subject: string | null;
    body: string;
}

interface RuleItem {
    id: number;
    event_key: string;
    event_label: string;
    in_app_enabled: boolean;
    whatsapp_enabled: boolean;
    email_enabled: boolean;
}

interface ScheduledItem {
    id: number;
    project_code: string | null;
    program_name: string | null;
    segment: string;
    channel: string;
    subject: string | null;
    message: string;
    scheduled_at: string | null;
    status: string;
}

interface LogItem {
    id: number;
    recipient_name: string;
    recipient_contact: string | null;
    channel: string;
    category: string;
    subject: string | null;
    body_preview: string;
    status: string;
    attempts: number;
    error_message: string | null;
    sent_at: string | null;
}

export default function ProjectOfficerCommunicationCenter({
    summary,
    integrations,
    templates,
    rules,
    scheduledMessages,
    logs,
    projects,
    programs,
}: {
    summary: {
        messages_sent: number;
        scheduled_count: number;
        failed_count: number;
        total_recipients: number;
    };
    integrations: { whatsapp: IntegrationData; email: IntegrationData };
    templates: TemplateItem[];
    rules: RuleItem[];
    scheduledMessages: ScheduledItem[];
    logs: LogItem[];
    projects: Array<{ id: number; code: string; name: string }>;
    programs: Array<{ id: number; project_id: number; code: string; name: string }>;
}) {
    const [tab, setTab] = React.useState<TabKey>('overview');

    const waForm = useForm({
        provider: integrations.whatsapp.provider,
        sender_name: integrations.whatsapp.sender_name,
        sender_identifier: integrations.whatsapp.sender_identifier,
        api_token: '',
        status: integrations.whatsapp.status === 'connected' ? 'connected' : 'connected',
    });

    const emailForm = useForm({
        provider: integrations.email.provider,
        sender_name: integrations.email.sender_name,
        sender_identifier: integrations.email.sender_identifier,
        api_token: '',
        status: integrations.email.status === 'connected' ? 'connected' : 'connected',
    });

    const broadcastForm = useForm({
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        program_id: '',
        template_id: '',
        segment: 'all_project_members',
        channel: 'both',
        subject: '',
        message: '',
        scheduled_at: '',
    });

    const tplForm = useForm({
        name: '',
        category: 'announcement',
        channel: 'both',
        subject: '',
        body: '',
    });

    const applyTemplate = (templateId: string) => {
        broadcastForm.setData('template_id', templateId);
        const found = templates.find((t) => String(t.id) === templateId);
        if (found) {
            broadcastForm.setData((prev) => ({
                ...prev,
                template_id: templateId,
                subject: found.subject ?? prev.subject,
                message: found.body,
                channel: found.channel,
            }));
        }
    };

    const previewMessage = React.useMemo(() => {
        const proj = projects.find((p) => String(p.id) === broadcastForm.data.project_id);
        const prog = programs.find((p) => String(p.id) === broadcastForm.data.program_id);
        return (broadcastForm.data.message || 'Isi pesan akan tampil di sini...')
            .replaceAll('{{nama_anggota}}', 'Dimas Pratama')
            .replaceAll('{{nama_proyek}}', proj?.name ?? 'Proyek Organisasi')
            .replaceAll('{{nama_program}}', prog?.name ?? 'Semua Program')
            .replaceAll('{{nama_tugas}}', broadcastForm.data.subject || 'Pengumuman Proyek')
            .replaceAll('{{deadline}}', '27 Des 2026');
    }, [
        broadcastForm.data.message,
        broadcastForm.data.project_id,
        broadcastForm.data.program_id,
        broadcastForm.data.subject,
        projects,
        programs,
    ]);

    const tabs: Array<{ key: TabKey; label: string }> = [
        { key: 'overview', label: 'Overview' },
        { key: 'broadcast', label: 'Broadcast & Jadwal' },
        { key: 'whatsapp', label: 'WhatsApp' },
        { key: 'email', label: 'Email' },
        { key: 'templates', label: `Template (${templates.length})` },
        { key: 'rules', label: 'Notifikasi Otomatis' },
        { key: 'scheduled', label: `Terjadwal (${scheduledMessages.length})` },
        { key: 'history', label: `Riwayat (${logs.length})` },
    ];

    return (
        <AppLayout
            title="Communication & Notification Center"
            subtitle="Pusat komunikasi resmi Project Officer: integrasi WhatsApp Business & Email, broadcast tersegmentasi, template dinamis, pesan terjadwal, dan riwayat pengiriman."
        >
            <Head title="Communication Center" />

            {/* Pill Navigation 8 Subfitur */}
            <div className="mb-5 flex flex-wrap items-center gap-2">
                {tabs.map((t) => (
                    <button
                        key={t.key}
                        type="button"
                        onClick={() => setTab(t.key)}
                        className={`rounded-full px-4 py-2 text-xs font-semibold transition-all cursor-pointer ${
                            tab === t.key
                                ? 'bg-[#144D29] text-white shadow-sm'
                                : 'bg-white text-gray-600 hover:bg-[#E9F5EE] hover:text-[#144D29]'
                        }`}
                    >
                        {t.label}
                    </button>
                ))}
            </div>

            {tab === 'overview' && (
                <div className="space-y-6">
                    {/* Status Kanal WA & Email */}
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <Card>
                            <CardContent className="p-5 flex items-center justify-between gap-4">
                                <div className="flex items-center gap-3.5">
                                    <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
                                        <MessageCircle className="h-6 w-6" />
                                    </div>
                                    <div>
                                        <p className="text-sm font-bold text-gray-900">
                                            WhatsApp Business
                                        </p>
                                        <p className="text-xs text-[#526058]">
                                            {integrations.whatsapp.sender_identifier ||
                                                'Belum dihubungkan ke nomor WA resmi'}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <Badge
                                        variant={
                                            integrations.whatsapp.status === 'connected'
                                                ? 'success'
                                                : 'warning'
                                        }
                                    >
                                        {integrations.whatsapp.status === 'connected'
                                            ? 'Terhubung'
                                            : 'Belum Terhubung'}
                                    </Badge>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setTab('whatsapp')}
                                    >
                                        Atur
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardContent className="p-5 flex items-center justify-between gap-4">
                                <div className="flex items-center gap-3.5">
                                    <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-700">
                                        <Mail className="h-6 w-6" />
                                    </div>
                                    <div>
                                        <p className="text-sm font-bold text-gray-900">
                                            Email Organisasi
                                        </p>
                                        <p className="text-xs text-[#526058]">
                                            {integrations.email.sender_identifier ||
                                                'Belum dikonfigurasi'}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <Badge
                                        variant={
                                            integrations.email.status === 'connected'
                                                ? 'success'
                                                : 'warning'
                                        }
                                    >
                                        {integrations.email.status === 'connected'
                                            ? 'Terhubung'
                                            : 'Belum Terhubung'}
                                    </Badge>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setTab('email')}
                                    >
                                        Atur
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    {/* Ringkasan Komunikasi */}
                    <div className="grid grid-cols-2 gap-3.5 sm:grid-cols-4">
                        {[
                            { label: 'Pesan Terkirim (Sent)', value: summary.messages_sent, icon: CheckCircle2 },
                            { label: 'Pesan Terjadwal', value: summary.scheduled_count, icon: CalendarClock },
                            { label: 'Gagal Terkirim', value: summary.failed_count, icon: XCircle },
                            { label: 'Penerima Terjangkau', value: summary.total_recipients, icon: Users },
                        ].map((s) => {
                            const Icon = s.icon;
                            return (
                                <Card key={s.label}>
                                    <CardContent className="p-4">
                                        <div className="mb-2 flex h-9 w-9 items-center justify-center rounded-2xl bg-[#E9F5EE] text-[#144D29]">
                                            <Icon className="h-4 w-4" />
                                        </div>
                                        <p className="text-2xl font-bold text-gray-900">{s.value}</p>
                                        <p className="text-xs text-[#526058]">{s.label}</p>
                                    </CardContent>
                                </Card>
                            );
                        })}
                    </div>

                    {/* Quick Actions */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Aksi Cepat Komunikasi</CardTitle>
                            <CardDescription>
                                Setiap broadcast otomatis menyertakan notifikasi In-App sebagai kanal dasar agar tidak ada anggota yang tertinggal informasi.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="flex flex-wrap gap-2.5">
                            <Button onClick={() => setTab('broadcast')}>
                                <Send className="h-4 w-4" />
                                Kirim Broadcast Baru
                            </Button>
                            <Button variant="outline" onClick={() => setTab('templates')}>
                                <FileText className="h-4 w-4" />
                                Kelola Template
                            </Button>
                            <Button variant="outline" onClick={() => setTab('rules')}>
                                <BellRing className="h-4 w-4" />
                                Aturan Notifikasi Otomatis
                            </Button>
                            <Button variant="outline" onClick={() => setTab('history')}>
                                <History className="h-4 w-4" />
                                Lihat Riwayat Pengiriman
                            </Button>
                        </CardContent>
                    </Card>
                </div>
            )}

            {tab === 'broadcast' && (
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle className="text-base">
                                Broadcast, Pengumuman & Pesan Terjadwal
                            </CardTitle>
                            <CardDescription>
                                Kirim pesan ke seluruh anggota proyek, Project Leader, Volunteer, atau satu program spesifik melalui WhatsApp dan/atau Email.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    broadcastForm.post('/project-officer/communication-center/broadcast', {
                                        preserveScroll: true,
                                        onSuccess: () => {
                                            broadcastForm.reset('subject', 'message', 'scheduled_at');
                                            setTab('history');
                                        },
                                    });
                                }}
                                className="space-y-4"
                            >
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    <div>
                                        <Label>Proyek</Label>
                                        <select
                                            value={broadcastForm.data.project_id}
                                            onChange={(e) =>
                                                broadcastForm.setData('project_id', e.target.value)
                                            }
                                            className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        >
                                            <option value="">Semua Proyek Saya</option>
                                            {projects.map((p) => (
                                                <option key={p.id} value={p.id}>
                                                    {p.code} — {p.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div>
                                        <Label>Segmentasi Penerima</Label>
                                        <select
                                            value={broadcastForm.data.segment}
                                            onChange={(e) =>
                                                broadcastForm.setData('segment', e.target.value)
                                            }
                                            className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        >
                                            <option value="all_project_members">
                                                Seluruh Anggota Proyek
                                            </option>
                                            <option value="project_leaders">
                                                Semua Project Leader (PL)
                                            </option>
                                            <option value="volunteers">Semua Volunteer</option>
                                            <option value="program_members">
                                                Khusus Satu Program
                                            </option>
                                        </select>
                                    </div>
                                    <div>
                                        <Label>Kanal Pengiriman</Label>
                                        <select
                                            value={broadcastForm.data.channel}
                                            onChange={(e) =>
                                                broadcastForm.setData('channel', e.target.value)
                                            }
                                            className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        >
                                            <option value="both">WhatsApp + Email (+ In-App)</option>
                                            <option value="whatsapp">WhatsApp (+ In-App)</option>
                                            <option value="email">Email (+ In-App)</option>
                                        </select>
                                    </div>
                                </div>

                                {broadcastForm.data.segment === 'program_members' && (
                                    <div>
                                        <Label>Pilih Program Tujuan</Label>
                                        <select
                                            value={broadcastForm.data.program_id}
                                            onChange={(e) =>
                                                broadcastForm.setData('program_id', e.target.value)
                                            }
                                            className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                            required
                                        >
                                            <option value="">Pilih program...</option>
                                            {programs.map((pr) => (
                                                <option key={pr.id} value={pr.id}>
                                                    {pr.code} — {pr.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                )}

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <Label>Gunakan Template (Opsional)</Label>
                                        <select
                                            value={broadcastForm.data.template_id}
                                            onChange={(e) => applyTemplate(e.target.value)}
                                            className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        >
                                            <option value="">Tulis pesan manual</option>
                                            {templates.map((t) => (
                                                <option key={t.id} value={t.id}>
                                                    {t.name} ({t.category})
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div>
                                        <Label>Jadwalkan Pengiriman (Opsional)</Label>
                                        <Input
                                            type="datetime-local"
                                            value={broadcastForm.data.scheduled_at}
                                            onChange={(e) =>
                                                broadcastForm.setData('scheduled_at', e.target.value)
                                            }
                                        />
                                    </div>
                                </div>

                                <div>
                                    <Label>Subjek / Judul Pesan</Label>
                                    <Input
                                        value={broadcastForm.data.subject}
                                        onChange={(e) =>
                                            broadcastForm.setData('subject', e.target.value)
                                        }
                                        placeholder="Contoh: Pemberitahuan Rapat Koordinasi Proyek"
                                    />
                                </div>

                                <div>
                                    <Label>Isi Pesan (mendukung variabel {'{{nama_anggota}}'}, {'{{nama_proyek}}'}, {'{{nama_program}}'})</Label>
                                    <Textarea
                                        rows={5}
                                        value={broadcastForm.data.message}
                                        onChange={(e) =>
                                            broadcastForm.setData('message', e.target.value)
                                        }
                                        required
                                    />
                                </div>

                                <div className="flex justify-end">
                                    <Button type="submit" disabled={broadcastForm.processing}>
                                        <Send className="h-4 w-4" />
                                        {broadcastForm.data.scheduled_at
                                            ? 'Simpan Pesan Terjadwal'
                                            : 'Kirim Broadcast Sekarang'}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>

                    {/* Live Preview */}
                    <Card className="h-fit">
                        <CardHeader>
                            <CardTitle className="text-base">Preview Pesan</CardTitle>
                            <CardDescription>
                                Pratinjau otomatis sebelum dikirim ke anggota.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            <div className="rounded-2xl bg-[#E9F5EE] p-4 text-xs text-gray-800 space-y-1.5">
                                <p className="font-bold text-[#144D29]">
                                    {broadcastForm.data.subject || 'IMPACT Notification'}
                                </p>
                                <p className="whitespace-pre-line leading-relaxed">
                                    {previewMessage}
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            )}

            {tab === 'whatsapp' && (
                <Card className="max-w-2xl">
                    <CardHeader>
                        <CardTitle className="text-base">Integrasi WhatsApp Business API</CardTitle>
                        <CardDescription>
                            Hubungkan WhatsApp Business melalui provider resmi (Meta Cloud API / BSP). Token disimpan terenkripsi di backend dan tidak pernah dikirim ke browser.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                waForm.post(
                                    '/project-officer/communication-center/integrations/whatsapp',
                                    { preserveScroll: true, onSuccess: () => waForm.setData('api_token', '') },
                                );
                            }}
                            className="space-y-4"
                        >
                            <div>
                                <Label>Provider Resmi</Label>
                                <select
                                    value={waForm.data.provider}
                                    onChange={(e) => waForm.setData('provider', e.target.value)}
                                    className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                >
                                    <option value="meta_whatsapp_cloud">Meta WhatsApp Cloud API</option>
                                    <option value="twilio_whatsapp">Twilio WhatsApp Business</option>
                                    <option value="qontak_official">Mekari Qontak (BSP Resmi)</option>
                                </select>
                            </div>
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Nama Pengirim</Label>
                                    <Input
                                        value={waForm.data.sender_name}
                                        onChange={(e) =>
                                            waForm.setData('sender_name', e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Nomor WhatsApp Business / Phone Number ID</Label>
                                    <Input
                                        value={waForm.data.sender_identifier}
                                        onChange={(e) =>
                                            waForm.setData('sender_identifier', e.target.value)
                                        }
                                        placeholder="62812xxxx atau Phone Number ID"
                                        required
                                    />
                                </div>
                            </div>
                            <div>
                                <Label>
                                    API Access Token{' '}
                                    {integrations.whatsapp.has_credentials && (
                                        <span className="text-[#144D29]">(Sudah tersimpan terenkripsi — kosongkan jika tidak diubah)</span>
                                    )}
                                </Label>
                                <Input
                                    type="password"
                                    value={waForm.data.api_token}
                                    onChange={(e) => waForm.setData('api_token', e.target.value)}
                                    placeholder="Masukkan token provider resmi..."
                                />
                            </div>
                            <div>
                                <Label>Status Koneksi</Label>
                                <select
                                    value={waForm.data.status}
                                    onChange={(e) => waForm.setData('status', e.target.value)}
                                    className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                >
                                    <option value="connected">Aktif (Connected)</option>
                                    <option value="disconnected">Nonaktif (Disconnected)</option>
                                </select>
                            </div>
                            <Button type="submit" disabled={waForm.processing}>
                                Simpan Konfigurasi WhatsApp
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            {tab === 'email' && (
                <Card className="max-w-2xl">
                    <CardHeader>
                        <CardTitle className="text-base">Integrasi Email Organisasi</CardTitle>
                        <CardDescription>
                            Digunakan untuk undangan rapat resmi, surat penugasan, laporan proyek, dan pemberitahuan approval.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                emailForm.post(
                                    '/project-officer/communication-center/integrations/email',
                                    { preserveScroll: true, onSuccess: () => emailForm.setData('api_token', '') },
                                );
                            }}
                            className="space-y-4"
                        >
                            <div>
                                <Label>Provider Email</Label>
                                <select
                                    value={emailForm.data.provider}
                                    onChange={(e) => emailForm.setData('provider', e.target.value)}
                                    className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                >
                                    <option value="smtp">SMTP Organisasi / Google Workspace</option>
                                    <option value="resend">Resend API</option>
                                    <option value="mailgun">Mailgun / Postmark</option>
                                </select>
                            </div>
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Nama Pengirim</Label>
                                    <Input
                                        value={emailForm.data.sender_name}
                                        onChange={(e) =>
                                            emailForm.setData('sender_name', e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Alamat Email Pengirim</Label>
                                    <Input
                                        type="email"
                                        value={emailForm.data.sender_identifier}
                                        onChange={(e) =>
                                            emailForm.setData('sender_identifier', e.target.value)
                                        }
                                        required
                                    />
                                </div>
                            </div>
                            <div>
                                <Label>SMTP Password / API Key (Terenkripsi)</Label>
                                <Input
                                    type="password"
                                    value={emailForm.data.api_token}
                                    onChange={(e) => emailForm.setData('api_token', e.target.value)}
                                    placeholder="Kosongkan jika menggunakan konfigurasi .env server"
                                />
                            </div>
                            <div>
                                <Label>Status Koneksi</Label>
                                <select
                                    value={emailForm.data.status}
                                    onChange={(e) => emailForm.setData('status', e.target.value)}
                                    className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                >
                                    <option value="connected">Aktif (Connected)</option>
                                    <option value="disconnected">Nonaktif (Disconnected)</option>
                                </select>
                            </div>
                            <Button type="submit" disabled={emailForm.processing}>
                                Simpan Konfigurasi Email
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            {tab === 'templates' && (
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Buat Template Pesan</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    tplForm.post('/project-officer/communication-center/templates', {
                                        preserveScroll: true,
                                        onSuccess: () => tplForm.reset(),
                                    });
                                }}
                                className="space-y-3"
                            >
                                <div>
                                    <Label>Nama Template</Label>
                                    <Input
                                        value={tplForm.data.name}
                                        onChange={(e) => tplForm.setData('name', e.target.value)}
                                        required
                                    />
                                </div>
                                <div className="grid grid-cols-2 gap-2">
                                    <div>
                                        <Label>Kategori</Label>
                                        <select
                                            value={tplForm.data.category}
                                            onChange={(e) =>
                                                tplForm.setData('category', e.target.value)
                                            }
                                            className="flex h-10 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3 text-xs"
                                        >
                                            <option value="announcement">Pengumuman</option>
                                            <option value="assignment">Penugasan</option>
                                            <option value="reminder">Reminder</option>
                                            <option value="meeting">Rapat</option>
                                            <option value="revision">Revisi</option>
                                            <option value="report">Laporan</option>
                                            <option value="approval">Persetujuan</option>
                                            <option value="evaluation">Evaluasi</option>
                                            <option value="emergency">Darurat</option>
                                        </select>
                                    </div>
                                    <div>
                                        <Label>Kanal</Label>
                                        <select
                                            value={tplForm.data.channel}
                                            onChange={(e) =>
                                                tplForm.setData('channel', e.target.value)
                                            }
                                            className="flex h-10 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3 text-xs"
                                        >
                                            <option value="both">WA + Email</option>
                                            <option value="whatsapp">WhatsApp</option>
                                            <option value="email">Email</option>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <Label>Subjek</Label>
                                    <Input
                                        value={tplForm.data.subject}
                                        onChange={(e) => tplForm.setData('subject', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <Label>Isi Template</Label>
                                    <Textarea
                                        rows={4}
                                        value={tplForm.data.body}
                                        onChange={(e) => tplForm.setData('body', e.target.value)}
                                        placeholder="Halo {{nama_anggota}}, ..."
                                        required
                                    />
                                </div>
                                <Button type="submit" className="w-full" disabled={tplForm.processing}>
                                    Simpan Template
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <div className="lg:col-span-2 space-y-3">
                        {templates.map((t) => (
                            <Card key={t.id}>
                                <CardContent className="p-4 space-y-2 text-xs">
                                    <div className="flex items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <span className="text-sm font-semibold text-gray-900">
                                                {t.name}
                                            </span>
                                            <Badge variant="sage">{t.category}</Badge>
                                            <Badge variant="default">{t.channel}</Badge>
                                        </div>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() => {
                                                applyTemplate(String(t.id));
                                                setTab('broadcast');
                                            }}
                                        >
                                            Pakai
                                        </Button>
                                    </div>
                                    <p className="whitespace-pre-line text-gray-700">{t.body}</p>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                </div>
            )}

            {tab === 'rules' && (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Pengaturan Notifikasi Otomatis (Event Engine)
                        </CardTitle>
                        <CardDescription>
                            Tentukan kanal aktif untuk setiap peristiwa otomatis di dalam IMPACT.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-2.5">
                        {rules.map((r) => (
                            <div
                                key={r.id}
                                className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-[#F8FBF9] px-4 py-3 text-xs"
                            >
                                <span className="font-semibold text-gray-900">{r.event_label}</span>
                                <div className="flex items-center gap-4">
                                    {(
                                        [
                                            ['in_app_enabled', 'In-App'],
                                            ['whatsapp_enabled', 'WhatsApp'],
                                            ['email_enabled', 'Email'],
                                        ] as const
                                    ).map(([field, label]) => (
                                        <label
                                            key={field}
                                            className="flex items-center gap-1.5 cursor-pointer"
                                        >
                                            <input
                                                type="checkbox"
                                                checked={r[field]}
                                                onChange={(e) =>
                                                    router.patch(
                                                        `/project-officer/communication-center/rules/${r.id}`,
                                                        {
                                                            in_app_enabled: r.in_app_enabled,
                                                            whatsapp_enabled: r.whatsapp_enabled,
                                                            email_enabled: r.email_enabled,
                                                            [field]: e.target.checked,
                                                        },
                                                        { preserveScroll: true },
                                                    )
                                                }
                                                className="h-4 w-4 accent-[#144D29]"
                                            />
                                            <span>{label}</span>
                                        </label>
                                    ))}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            {tab === 'scheduled' && (
                <div className="space-y-3">
                    {scheduledMessages.length === 0 ? (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-[#526058]">
                                Belum ada pesan terjadwal yang menunggu pengiriman.
                            </CardContent>
                        </Card>
                    ) : (
                        scheduledMessages.map((s) => (
                            <Card key={s.id}>
                                <CardContent className="p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                                    <div className="space-y-1">
                                        <div className="flex items-center gap-2">
                                            <Badge variant="warning">Terjadwal</Badge>
                                            <Badge variant="sage">{s.channel}</Badge>
                                            <span className="font-semibold text-[#144D29]">
                                                {s.scheduled_at ? formatDateTime(s.scheduled_at) : ''}
                                            </span>
                                        </div>
                                        <p className="text-sm font-semibold text-gray-900">
                                            {s.subject || 'Pengumuman Terjadwal'}
                                        </p>
                                        <p className="text-gray-700 line-clamp-2">{s.message}</p>
                                    </div>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            router.post(
                                                `/project-officer/communication-center/scheduled/${s.id}/cancel`,
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Batalkan Jadwal
                                    </Button>
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>
            )}

            {tab === 'history' && (
                <div className="space-y-2.5">
                    {logs.length === 0 ? (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-[#526058]">
                                Belum ada riwayat pengiriman WhatsApp atau Email.
                            </CardContent>
                        </Card>
                    ) : (
                        logs.map((l) => (
                            <Card key={l.id}>
                                <CardContent className="p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                                    <div className="space-y-1 min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge
                                                variant={
                                                    l.status === 'sent' ||
                                                    l.status === 'delivered' ||
                                                    l.status === 'read'
                                                        ? 'success'
                                                        : l.status === 'failed'
                                                          ? 'danger'
                                                          : 'warning'
                                                }
                                            >
                                                {l.status.toUpperCase()}
                                            </Badge>
                                            <Badge variant="sage">{l.channel.toUpperCase()}</Badge>
                                            <span className="font-semibold text-gray-900">
                                                {l.recipient_name} ({l.recipient_contact})
                                            </span>
                                        </div>
                                        <p className="text-gray-700 line-clamp-2">
                                            {l.body_preview}
                                        </p>
                                        {l.error_message && (
                                            <p className="text-rose-600">{l.error_message}</p>
                                        )}
                                        <p className="text-[11px] text-[#526058]">
                                            Percobaan: {l.attempts}x •{' '}
                                            {l.sent_at ? formatDateTime(l.sent_at) : ''}
                                        </p>
                                    </div>
                                    {l.status === 'failed' && l.attempts < 3 && (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                router.post(
                                                    `/project-officer/communication-center/logs/${l.id}/retry`,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <RefreshCw className="h-3.5 w-3.5" />
                                            Coba Ulang
                                        </Button>
                                    )}
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>
            )}
        </AppLayout>
    );
}
