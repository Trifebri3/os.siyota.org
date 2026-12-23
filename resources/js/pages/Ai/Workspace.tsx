import * as React from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    Bot,
    Check,
    History,
    KeyRound,
    Mic,
    MicOff,
    Send,
    Share2,
    Sparkles,
    Volume2,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';
import type { SharedPageProps } from '@/types';

type TabKey = 'assistant' | 'linkedin' | 'config' | 'planner' | 'history';

interface ProposalItem {
    id: number;
    project_code: string | null;
    input_mode: string;
    user_input: string;
    ai_summary: string | null;
    proposal_type: string;
    payload: Record<string, unknown>;
    status: string;
    execution_note: string | null;
    executed_at: string | null;
    created_at: string | null;
}

interface DraftItem {
    id: number;
    project_code: string | null;
    source_type: string;
    title: string;
    caption: string;
    scheduled_at: string | null;
    status: string;
    error_message: string | null;
    published_at: string | null;
    created_at: string | null;
}

export default function PersonalAiWorkspace({
    aiSetting,
    linkedin,
    proposals,
    drafts,
    projects,
    canCreateTasks,
}: {
    aiSetting: {
        provider: string;
        has_api_key: boolean;
        model: string;
        persona_name: string;
        communication_style: string;
        custom_system_prompt: string;
        language: string;
        formality: string;
        response_length: string;
        auto_execute_low_risk: boolean;
        requests_count: number;
        last_used_at: string | null;
    };
    linkedin: {
        status: string;
        profile_name: string | null;
        profile_email: string | null;
        avatar_url: string | null;
        auto_draft_on_task: boolean;
        auto_draft_on_milestone: boolean;
        auto_draft_on_event: boolean;
        auto_publish_enabled: boolean;
        oauth_configured: boolean;
    };
    proposals: ProposalItem[];
    drafts: DraftItem[];
    projects: Array<{ id: number; code: string; name: string }>;
    canCreateTasks: boolean;
}) {
    const { auth } = usePage<SharedPageProps>().props;
    const firstName = (auth.user?.name ?? 'Rekan').split(' ')[0];
    const [tab, setTab] = React.useState<TabKey>('assistant');
    const [listening, setListening] = React.useState(false);
    const [editingDraftId, setEditingDraftId] = React.useState<number | null>(null);
    const [draftTitle, setDraftTitle] = React.useState('');
    const [draftCaption, setDraftCaption] = React.useState('');

    const analyzeForm = useForm({
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        input_mode: 'text' as 'text' | 'voice',
        user_input: '',
    });

    const configForm = useForm({
        api_key: '',
        clear_api_key: false,
        model: aiSetting.model,
        persona_name: aiSetting.persona_name,
        communication_style: aiSetting.communication_style,
        custom_system_prompt: aiSetting.custom_system_prompt,
        language: aiSetting.language,
        formality: aiSetting.formality,
        response_length: aiSetting.response_length,
        auto_execute_low_risk: aiSetting.auto_execute_low_risk,
    });

    const linkedinPrefForm = useForm({
        auto_draft_on_task: linkedin.auto_draft_on_task,
        auto_draft_on_milestone: linkedin.auto_draft_on_milestone,
        auto_draft_on_event: linkedin.auto_draft_on_event,
        auto_publish_enabled: linkedin.auto_publish_enabled,
    });

    // Browser Web Speech API (Voice Note & Voice Command)
    const toggleVoiceInput = () => {
        const SpeechRecognitionCtor =
            (window as unknown as Record<string, unknown>).SpeechRecognition ||
            (window as unknown as Record<string, unknown>).webkitSpeechRecognition;

        if (!SpeechRecognitionCtor) {
            window.alert(
                'Browser Anda belum mendukung Web Speech API. Gunakan Chrome/Edge terbaru atau ketik langsung di kolom input.',
            );
            return;
        }

        if (listening) {
            setListening(false);
            return;
        }

        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        const recognition = new (SpeechRecognitionCtor as any)();
        recognition.lang = aiSetting.language === 'en' ? 'en-US' : 'id-ID';
        recognition.interimResults = false;
        recognition.maxAlternatives = 1;

        setListening(true);
        analyzeForm.setData('input_mode', 'voice');

        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        recognition.onresult = (event: any) => {
            const transcript = event.results?.[0]?.[0]?.transcript ?? '';
            if (transcript) {
                analyzeForm.setData(
                    'user_input',
                    analyzeForm.data.user_input
                        ? `${analyzeForm.data.user_input} ${transcript}`
                        : transcript,
                );
            }
            setListening(false);
        };
        recognition.onerror = () => setListening(false);
        recognition.onend = () => setListening(false);
        recognition.start();
    };

    const speakSummary = (text: string) => {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
            const utter = new SpeechSynthesisUtterance(text);
            utter.lang = aiSetting.language === 'en' ? 'en-US' : 'id-ID';
            window.speechSynthesis.speak(utter);
        }
    };

    const pendingProposals = proposals.filter((p) => p.status === 'pending');

    const proposalLabel = (type: string) => {
        if (type === 'logbook') return '1. Logbook Harian';
        if (type === 'task') return '2. Usulan Tugas';
        if (type === 'linkedin_draft') return '3. Draft Konten LinkedIn';
        return type;
    };

    return (
        <AppLayout
            title="Personal AI & Professional Presence"
            subtitle="Asisten AI pribadi (Gemini per-akun) + koneksi LinkedIn OAuth 2.0 milik Anda sendiri. Semua kredensial dienkripsi di backend."
        >
            <Head title="Personal AI & LinkedIn" />

            {/* Pill Navigation */}
            <div className="mb-5 flex flex-wrap items-center gap-2">
                {[
                    { key: 'assistant', label: 'AI Assistant & Voice Input' },
                    { key: 'planner', label: `Content Planner (${drafts.length})` },
                    { key: 'linkedin', label: 'LinkedIn Integration' },
                    { key: 'config', label: 'AI Configuration' },
                    { key: 'history', label: `Riwayat AI (${proposals.length})` },
                ].map((item) => (
                    <button
                        key={item.key}
                        type="button"
                        onClick={() => setTab(item.key as TabKey)}
                        className={`rounded-full px-4 py-2 text-xs font-semibold transition-all cursor-pointer ${
                            tab === item.key
                                ? 'bg-[#144D29] text-white shadow-sm'
                                : 'bg-white text-gray-600 hover:bg-[#E9F5EE] hover:text-[#144D29]'
                        }`}
                    >
                        {item.label}
                    </button>
                ))}
            </div>

            {tab === 'assistant' && (
                <div className="space-y-6">
                    {/* Hero AI Workspace */}
                    <Card className="overflow-hidden border-[#144D29]/15">
                        <div className="bg-gradient-to-r from-[#144D29] to-[#1E6B3B] px-6 py-5 text-white flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p className="text-lg font-bold flex items-center gap-2">
                                    <Sparkles className="h-5 w-5" />
                                    Halo, {firstName}
                                </p>
                                <p className="text-xs text-emerald-100 mt-0.5">
                                    {aiSetting.persona_name} • Personal Workspace ({aiSetting.model})
                                </p>
                            </div>
                            <div className="flex items-center gap-2">
                                <Badge variant={aiSetting.has_api_key ? 'success' : 'warning'}>
                                    {aiSetting.has_api_key
                                        ? 'Gemini API Pribadi Aktif'
                                        : 'Mode Pemetaan Lokal (Atur API Key di Config)'}
                                </Badge>
                            </div>
                        </div>

                        <CardContent className="p-5 space-y-4">
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    analyzeForm.post('/ai-workspace/analyze', {
                                        preserveScroll: true,
                                        onSuccess: () => analyzeForm.reset('user_input'),
                                    });
                                }}
                                className="space-y-4"
                            >
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    <div>
                                        <Label>Konteks Proyek</Label>
                                        <select
                                            value={analyzeForm.data.project_id}
                                            onChange={(e) =>
                                                analyzeForm.setData('project_id', e.target.value)
                                            }
                                            className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        >
                                            <option value="">Aktivitas Umum</option>
                                            {projects.map((p) => (
                                                <option key={p.id} value={p.id}>
                                                    {p.code} — {p.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="sm:col-span-2 flex items-end">
                                        <p className="text-xs text-[#526058]">
                                            Ceritakan aktivitas lapangan, kendala, atau perintah suara. AI akan memetakannya ke <strong>Logbook</strong>, <strong>Usulan Tugas</strong>, dan <strong>Draft Konten LinkedIn</strong> — selalu menunggu persetujuan Anda sebelum dieksekusi.
                                        </p>
                                    </div>
                                </div>

                                <Textarea
                                    rows={4}
                                    value={analyzeForm.data.user_input}
                                    onChange={(e) => {
                                        analyzeForm.setData('user_input', e.target.value);
                                        if (!listening) analyzeForm.setData('input_mode', 'text');
                                    }}
                                    placeholder='Contoh: "Saya hari ini sudah koordinasi dengan tim lapangan, mengecek progres instalasi pompa surya, dan menemukan sensor perlu dikalibrasi ulang besok..."'
                                    required
                                />

                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <Button
                                        type="button"
                                        variant={listening ? 'primary' : 'outline'}
                                        onClick={toggleVoiceInput}
                                    >
                                        {listening ? (
                                            <>
                                                <MicOff className="h-4 w-4 animate-pulse" />
                                                Mendengarkan Suara... (Klik untuk berhenti)
                                            </>
                                        ) : (
                                            <>
                                                <Mic className="h-4 w-4" />
                                                Voice Note / Perintah Suara
                                            </>
                                        )}
                                    </Button>

                                    <Button type="submit" disabled={analyzeForm.processing}>
                                        <Bot className="h-4 w-4" />
                                        {analyzeForm.processing
                                            ? 'Menganalisis...'
                                            : 'Analisis & Petakan dengan AI'}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>

                    {/* Hasil Pemetaan AI Menunggu Persetujuan */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Usulan Tindakan AI Menunggu Persetujuan ({pendingProposals.length})
                            </CardTitle>
                            <CardDescription>
                                AI tidak akan mengubah data resmi atau memublikasikan LinkedIn tanpa persetujuan Anda.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {pendingProposals.length === 0 ? (
                                <p className="text-xs text-[#526058]">
                                    Belum ada usulan AI yang menunggu persetujuan. Ketik atau rekam Voice Note di atas untuk memulai.
                                </p>
                            ) : (
                                pendingProposals.map((p) => (
                                    <div
                                        key={p.id}
                                        className="rounded-2xl border border-[#144D29]/15 bg-[#F8FBF9] p-4 space-y-2.5 text-xs"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div className="flex items-center gap-2">
                                                <Badge variant="success">
                                                    {proposalLabel(p.proposal_type)}
                                                </Badge>
                                                <Badge variant="sage">
                                                    {p.input_mode === 'voice' ? 'Voice Note' : 'Teks'}
                                                </Badge>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    speakSummary(
                                                        String(
                                                            p.payload?.activity_title ??
                                                                p.payload?.title ??
                                                                p.ai_summary ??
                                                                '',
                                                        ),
                                                    )
                                                }
                                                className="inline-flex items-center gap-1 text-[#144D29] hover:underline cursor-pointer"
                                            >
                                                <Volume2 className="h-3.5 w-3.5" />
                                                Bacakan
                                            </button>
                                        </div>

                                        <p className="font-semibold text-gray-900">
                                            {String(
                                                p.payload?.activity_title ??
                                                    p.payload?.title ??
                                                    'Usulan AI',
                                            )}
                                        </p>
                                        <p className="text-gray-700 whitespace-pre-line">
                                            {String(
                                                p.payload?.work_description ??
                                                    p.payload?.description ??
                                                    p.payload?.caption ??
                                                    '',
                                            )}
                                        </p>

                                        {p.proposal_type === 'task' && !canCreateTasks && (
                                            <p className="text-amber-700">
                                                Catatan RBAC: Role Anda saat ini hanya dapat mengerjakan tugas (tidak memiliki izin membuat tugas baru).
                                            </p>
                                        )}

                                        <div className="flex flex-wrap items-center gap-2 pt-1">
                                            <Button
                                                size="sm"
                                                type="button"
                                                onClick={() =>
                                                    router.post(
                                                        `/ai-workspace/proposals/${p.id}/approve`,
                                                        {},
                                                        { preserveScroll: true },
                                                    )
                                                }
                                            >
                                                <Check className="h-3.5 w-3.5" />
                                                Setujui & Jalankan
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                type="button"
                                                onClick={() =>
                                                    router.post(
                                                        `/ai-workspace/proposals/${p.id}/reject`,
                                                        {},
                                                        { preserveScroll: true },
                                                    )
                                                }
                                            >
                                                <X className="h-3.5 w-3.5" />
                                                Tolak
                                            </Button>
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {tab === 'planner' && (
                <div className="space-y-3">
                    {drafts.length === 0 ? (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-[#526058]">
                                Belum ada draft konten LinkedIn. Gunakan AI Assistant untuk menyusun draft refleksi dari aktivitas proyek Anda.
                            </CardContent>
                        </Card>
                    ) : (
                        drafts.map((d) => (
                            <Card key={d.id}>
                                <CardContent className="p-5 space-y-3 text-xs">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <Badge
                                                variant={
                                                    d.status === 'published'
                                                        ? 'success'
                                                        : d.status === 'failed'
                                                          ? 'danger'
                                                          : 'sage'
                                                }
                                            >
                                                {d.status.toUpperCase()}
                                            </Badge>
                                            {d.project_code && (
                                                <Badge variant="default">{d.project_code}</Badge>
                                            )}
                                        </div>
                                        <span className="text-[11px] text-[#526058]">
                                            {d.published_at
                                                ? `Dipublikasikan ${formatDateTime(d.published_at)}`
                                                : d.created_at
                                                  ? formatDateTime(d.created_at)
                                                  : ''}
                                        </span>
                                    </div>

                                    {editingDraftId === d.id ? (
                                        <div className="space-y-3">
                                            <Input
                                                value={draftTitle}
                                                onChange={(e) => setDraftTitle(e.target.value)}
                                            />
                                            <Textarea
                                                rows={5}
                                                value={draftCaption}
                                                onChange={(e) => setDraftCaption(e.target.value)}
                                            />
                                            <div className="flex gap-2">
                                                <Button
                                                    size="sm"
                                                    onClick={() =>
                                                        router.patch(
                                                            `/ai-workspace/drafts/${d.id}`,
                                                            {
                                                                title: draftTitle,
                                                                caption: draftCaption,
                                                            },
                                                            {
                                                                preserveScroll: true,
                                                                onSuccess: () =>
                                                                    setEditingDraftId(null),
                                                            },
                                                        )
                                                    }
                                                >
                                                    Simpan Edit
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => setEditingDraftId(null)}
                                                >
                                                    Batal
                                                </Button>
                                            </div>
                                        </div>
                                    ) : (
                                        <>
                                            <h3 className="text-sm font-semibold text-gray-900">
                                                {d.title}
                                            </h3>
                                            <p className="whitespace-pre-line text-gray-700 leading-relaxed">
                                                {d.caption}
                                            </p>
                                            {d.error_message && (
                                                <p className="text-rose-600">{d.error_message}</p>
                                            )}
                                            {d.status !== 'published' && (
                                                <div className="flex flex-wrap gap-2 pt-1">
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => {
                                                            setEditingDraftId(d.id);
                                                            setDraftTitle(d.title);
                                                            setDraftCaption(d.caption);
                                                        }}
                                                    >
                                                        Edit Caption
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        onClick={() =>
                                                            router.post(
                                                                `/ai-workspace/drafts/${d.id}/publish`,
                                                                {},
                                                                { preserveScroll: true },
                                                            )
                                                        }
                                                    >
                                                        <Send className="h-3.5 w-3.5" />
                                                        Publikasikan ke LinkedIn
                                                    </Button>
                                                </div>
                                            )}
                                        </>
                                    )}
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>
            )}

            {tab === 'linkedin' && (
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Share2 className="h-5 w-5 text-[#0A66C2]" />
                                Koneksi LinkedIn Pribadi (OAuth 2.0)
                            </CardTitle>
                            <CardDescription>
                                Setiap anggota menghubungkan akun LinkedIn miliknya sendiri. Token OAuth dienkripsi di backend dan hanya dapat diakses oleh akun Anda.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="rounded-2xl bg-[#F8FBF9] p-4 flex items-center justify-between gap-3">
                                <div>
                                    <p className="text-sm font-semibold text-gray-900">
                                        {linkedin.status === 'connected'
                                            ? linkedin.profile_name || 'Akun LinkedIn Terhubung'
                                            : 'Belum Terhubung'}
                                    </p>
                                    <p className="text-xs text-[#526058]">
                                        {linkedin.profile_email ||
                                            'Hubungkan untuk memublikasikan konten proyek yang Anda setujui.'}
                                    </p>
                                </div>
                                <Badge
                                    variant={
                                        linkedin.status === 'connected' ? 'success' : 'warning'
                                    }
                                >
                                    {linkedin.status === 'connected' ? 'Connected' : 'Disconnected'}
                                </Badge>
                            </div>

                            {linkedin.status === 'connected' ? (
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        router.post('/ai-workspace/linkedin/disconnect')
                                    }
                                >
                                    Putuskan Koneksi LinkedIn
                                </Button>
                            ) : (
                                <a href="/ai-workspace/linkedin/connect">
                                    <Button type="button">
                                        <Share2 className="h-4 w-4" />
                                        Connect LinkedIn Account (OAuth 2.0)
                                    </Button>
                                </a>
                            )}

                            {!linkedin.oauth_configured && (
                                <p className="text-xs text-amber-700">
                                    Info Server: Administrator perlu mengisi `LINKEDIN_CLIENT_ID` dan `LINKEDIN_CLIENT_SECRET` di `.env` agar tombol OAuth dapat mengarah ke LinkedIn Developer App.
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Aturan Otomatisasi Konten LinkedIn
                            </CardTitle>
                            <CardDescription>
                                Default aman: AI membuat draft, Anda meninjau & menyetujui, baru dipublikasikan.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    linkedinPrefForm.post('/ai-workspace/linkedin/preferences', {
                                        preserveScroll: true,
                                    });
                                }}
                                className="space-y-3 text-xs"
                            >
                                {(
                                    [
                                        [
                                            'auto_draft_on_task',
                                            'Auto-generate draft saat menyelesaikan tugas',
                                        ],
                                        [
                                            'auto_draft_on_milestone',
                                            'Auto-generate draft saat mencapai milestone proyek',
                                        ],
                                        [
                                            'auto_draft_on_event',
                                            'Auto-generate draft refleksi setelah mengikuti kegiatan',
                                        ],
                                        [
                                            'auto_publish_enabled',
                                            'Izinkan auto-publish setelah disetujui (tanpa klik ulang)',
                                        ],
                                    ] as const
                                ).map(([field, label]) => (
                                    <label
                                        key={field}
                                        className="flex items-center gap-2.5 rounded-xl bg-[#F8FBF9] px-3.5 py-2.5 cursor-pointer"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={linkedinPrefForm.data[field]}
                                            onChange={(e) =>
                                                linkedinPrefForm.setData(field, e.target.checked)
                                            }
                                            className="h-4 w-4 accent-[#144D29]"
                                        />
                                        <span className="text-gray-800">{label}</span>
                                    </label>
                                ))}
                                <Button type="submit" disabled={linkedinPrefForm.processing}>
                                    Simpan Preferensi LinkedIn
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            )}

            {tab === 'config' && (
                <Card className="max-w-2xl">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <KeyRound className="h-4 w-4 text-[#144D29]" />
                            Konfigurasi Personal AI (Per Akun)
                        </CardTitle>
                        <CardDescription>
                            Masukkan Gemini API Key milik Anda sendiri. Key dienkripsi di database Laravel dan tidak pernah dikirim kembali ke browser atau localStorage.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                configForm.post('/ai-workspace/settings', {
                                    preserveScroll: true,
                                    onSuccess: () => configForm.setData('api_key', ''),
                                });
                            }}
                            className="space-y-4"
                        >
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Provider AI</Label>
                                    <Input value="Google Gemini (Per-User Key)" disabled />
                                </div>
                                <div>
                                    <Label>Model Gemini</Label>
                                    <select
                                        value={configForm.data.model}
                                        onChange={(e) =>
                                            configForm.setData('model', e.target.value)
                                        }
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="gemini-2.5-flash">
                                            gemini-2.5-flash (Cepat & Hemat)
                                        </option>
                                        <option value="gemini-2.5-pro">
                                            gemini-2.5-pro (Analisis Mendalam)
                                        </option>
                                        <option value="gemini-2.0-flash">gemini-2.0-flash</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <Label>
                                    Gemini API Key Pribadi{' '}
                                    {aiSetting.has_api_key && (
                                        <span className="text-[#144D29]">
                                            (Tersimpan terenkripsi — kosongkan jika tidak diganti)
                                        </span>
                                    )}
                                </Label>
                                <Input
                                    type="password"
                                    value={configForm.data.api_key}
                                    onChange={(e) => configForm.setData('api_key', e.target.value)}
                                    placeholder="AIza..."
                                />
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Nama Persona Asisten</Label>
                                    <Input
                                        value={configForm.data.persona_name}
                                        onChange={(e) =>
                                            configForm.setData('persona_name', e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Bahasa & Gaya</Label>
                                    <select
                                        value={configForm.data.formality}
                                        onChange={(e) =>
                                            configForm.setData('formality', e.target.value)
                                        }
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="casual">Santai & Ramah</option>
                                        <option value="professional">Profesional & Ringkas</option>
                                        <option value="formal">Formal Eksekutif</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <Label>Karakter & Gaya Komunikasi</Label>
                                <Input
                                    value={configForm.data.communication_style}
                                    onChange={(e) =>
                                        configForm.setData('communication_style', e.target.value)
                                    }
                                    required
                                />
                            </div>

                            <div>
                                <Label>Custom System Prompt (Opsional)</Label>
                                <Textarea
                                    rows={3}
                                    value={configForm.data.custom_system_prompt}
                                    onChange={(e) =>
                                        configForm.setData('custom_system_prompt', e.target.value)
                                    }
                                    placeholder="Contoh: Fokuskan saran saya pada efisiensi operasional lapangan dan dampak masyarakat..."
                                />
                            </div>

                            <label className="flex items-center gap-2.5 rounded-xl bg-[#F4F9F6] p-3 text-xs cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={configForm.data.auto_execute_low_risk}
                                    onChange={(e) =>
                                        configForm.setData(
                                            'auto_execute_low_risk',
                                            e.target.checked,
                                        )
                                    }
                                    className="h-4 w-4 accent-[#144D29]"
                                />
                                <span>
                                    Otomatis simpan <strong>Logbook pribadi</strong> (risiko rendah) tanpa konfirmasi ulang. Pembuatan tugas & publikasi LinkedIn tetap wajib persetujuan.
                                </span>
                            </label>

                            <div className="flex items-center justify-between pt-1">
                                <span className="text-xs text-[#526058]">
                                    Total pemakaian AI Anda: <strong>{aiSetting.requests_count}x</strong>
                                </span>
                                <Button type="submit" disabled={configForm.processing}>
                                    Simpan Konfigurasi AI
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            {tab === 'history' && (
                <div className="space-y-2.5">
                    {proposals.length === 0 ? (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-[#526058]">
                                Belum ada riwayat aktivitas AI Anda.
                            </CardContent>
                        </Card>
                    ) : (
                        proposals.map((p) => (
                            <Card key={p.id}>
                                <CardContent className="p-4 text-xs space-y-1.5">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <History className="h-3.5 w-3.5 text-[#144D29]" />
                                            <Badge variant="sage">
                                                {proposalLabel(p.proposal_type)}
                                            </Badge>
                                            <Badge
                                                variant={
                                                    p.status === 'executed'
                                                        ? 'success'
                                                        : p.status === 'rejected' ||
                                                            p.status === 'failed'
                                                          ? 'danger'
                                                          : 'warning'
                                                }
                                            >
                                                {p.status.toUpperCase()}
                                            </Badge>
                                        </div>
                                        <span className="text-[11px] text-[#526058]">
                                            {p.created_at ? formatDateTime(p.created_at) : ''}
                                        </span>
                                    </div>
                                    <p className="text-gray-800">{p.user_input}</p>
                                    {p.execution_note && (
                                        <p className="text-[#144D29] font-medium">
                                            Hasil: {p.execution_note}
                                        </p>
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
