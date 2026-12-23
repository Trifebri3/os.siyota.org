import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import {
    Calendar,
    CheckCircle2,
    Compass,
    KeyRound,
    Layers,
    Lock,
    MapPin,
    Send,
    Users,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface OpenProject {
    id: number;
    code: string;
    name: string;
    description: string | null;
    status: string;
    has_redeem_code: boolean;
    already_joined: boolean;
    target_beneficiaries: number;
    programs: Array<{
        id: number;
        code: string;
        name: string;
        description: string | null;
        status: string;
        progress_percent: number;
    }>;
}

interface UpcomingEvent {
    id: number;
    title: string;
    category: string;
    starts_at: string;
    location: string | null;
    project_name: string | null;
    program_name: string | null;
}

interface JoinRequestItem {
    id: number;
    project_code: string | null;
    project_name: string | null;
    program_name: string | null;
    redeem_code_used: string | null;
    status: string;
    created_at: string | null;
}

export default function VolunteerExplore({
    isYotaMember,
    openProjects,
    upcomingEvents,
    myRequests,
}: {
    isYotaMember: boolean;
    openProjects: OpenProject[];
    upcomingEvents: UpcomingEvent[];
    myRequests: JoinRequestItem[];
}) {
    const redeemForm = useForm({
        redeem_code: '',
        note: '',
    });

    const handleRedeem = (e: React.FormEvent) => {
        e.preventDefault();
        redeemForm.post('/volunteer/explore/redeem', {
            preserveScroll: true,
            onSuccess: () => redeemForm.reset(),
        });
    };

    const handleJoinProgram = (projectId: number, programId?: number) => {
        router.post(
            `/volunteer/explore/projects/${projectId}/join`,
            { program_id: programId ?? null },
            { preserveScroll: true },
        );
    };

    return (
        <AppLayout
            title="Jelajah Program, Kegiatan & Redeem Proyek"
            subtitle="Temukan program dan kegiatan yang bisa Anda ikuti. Anggota YOTA dapat langsung redeem kode proyek untuk di-ACC Admin."
            primaryAction={
                <Badge variant={isYotaMember ? 'success' : 'sage'}>
                    {isYotaMember ? 'Label: Anggota YOTA' : 'Label: Non-Anggota (Undangan)'}
                </Badge>
            }
        >
            <Head title="Jelajah Program & Redeem" />

            {/* Panel Redeem Kode Proyek */}
            <Card className="mb-6 border-[#144D29]/15">
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <KeyRound className="h-4 w-4 text-[#144D29]" />
                        Redeem Kode Proyek (Khusus Anggota YOTA)
                    </CardTitle>
                    <CardDescription>
                        {isYotaMember
                            ? 'Masukkan kode redeem proyek dari Admin untuk mengajukan bergabung. Setelah di-ACC Admin, proyek otomatis muncul di ruang kerja Anda.'
                            : 'Status akun Anda saat ini adalah Non-Anggota (Relawan Umum). Penambahan ke proyek baru dilakukan melalui undangan resmi dari Admin / Project Officer.'}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {isYotaMember ? (
                        <form
                            onSubmit={handleRedeem}
                            className="flex flex-col gap-3 sm:flex-row sm:items-end"
                        >
                            <div className="flex-1">
                                <Label htmlFor="redeem_code">Kode Redeem Proyek</Label>
                                <Input
                                    id="redeem_code"
                                    value={redeemForm.data.redeem_code}
                                    onChange={(e) =>
                                        redeemForm.setData(
                                            'redeem_code',
                                            e.target.value.toUpperCase(),
                                        )
                                    }
                                    placeholder="Contoh: YOTA-WASH26"
                                    required
                                />
                                {redeemForm.errors.redeem_code && (
                                    <p className="mt-1 text-xs text-rose-600">
                                        {redeemForm.errors.redeem_code}
                                    </p>
                                )}
                            </div>
                            <Button type="submit" disabled={redeemForm.processing}>
                                <Send className="h-4 w-4" />
                                {redeemForm.processing ? 'Mengirim...' : 'Redeem Proyek'}
                            </Button>
                        </form>
                    ) : (
                        <div className="flex items-center gap-2 rounded-2xl bg-[#F4F7F5] p-3.5 text-xs text-[#526058]">
                            <Lock className="h-4 w-4 shrink-0 text-[#144D29]" />
                            <span>
                                Ingin menjadi <strong>Anggota YOTA</strong> agar bisa redeem proyek mandiri? Hubungi Super Administrator untuk pembaruan label keanggotaan Anda.
                            </span>
                        </div>
                    )}
                </CardContent>
            </Card>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                {/* Katalog Program & Proyek yang Bisa Diikuti */}
                <div className="lg:col-span-2 space-y-4">
                    <h2 className="text-base font-bold text-gray-900 flex items-center gap-2">
                        <Compass className="h-4 w-4 text-[#144D29]" />
                        Proyek & Program yang Dapat Diikuti ({openProjects.length})
                    </h2>

                    {openProjects.length === 0 ? (
                        <Card>
                            <CardContent className="py-10 text-center text-sm text-[#526058]">
                                Belum ada proyek/program terbuka saat ini.
                            </CardContent>
                        </Card>
                    ) : (
                        openProjects.map((p) => (
                            <Card key={p.id}>
                                <CardHeader>
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <Badge variant="success">{p.code}</Badge>
                                            <Badge variant="sage">{p.status}</Badge>
                                        </div>
                                        {p.already_joined ? (
                                            <Badge variant="success">
                                                <CheckCircle2 className="mr-1 inline h-3 w-3" />
                                                Sudah Tergabung
                                            </Badge>
                                        ) : isYotaMember ? (
                                            <Button
                                                size="sm"
                                                type="button"
                                                onClick={() => handleJoinProgram(p.id)}
                                            >
                                                Ajukan Gabung Proyek
                                            </Button>
                                        ) : null}
                                    </div>
                                    <CardTitle className="text-base mt-1">{p.name}</CardTitle>
                                    {p.description && (
                                        <CardDescription>{p.description}</CardDescription>
                                    )}
                                </CardHeader>
                                <CardContent className="space-y-2.5 text-xs">
                                    <p className="text-[#526058] flex items-center gap-1.5">
                                        <Users className="h-3.5 w-3.5 text-[#144D29]" />
                                        Target Penerima Manfaat:{' '}
                                        <strong>
                                            {p.target_beneficiaries.toLocaleString('id-ID')} jiwa
                                        </strong>
                                    </p>

                                    {p.programs.length > 0 && (
                                        <div className="space-y-2 pt-1">
                                            <p className="font-semibold text-gray-800 flex items-center gap-1.5">
                                                <Layers className="h-3.5 w-3.5 text-[#144D29]" />
                                                Program di Dalam Proyek Ini:
                                            </p>
                                            {p.programs.map((pr) => (
                                                <div
                                                    key={pr.id}
                                                    className="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#F8FBF9] p-3 border border-gray-100"
                                                >
                                                    <div>
                                                        <p className="font-semibold text-gray-900">
                                                            {pr.code} — {pr.name}
                                                        </p>
                                                        {pr.description && (
                                                            <p className="text-[#526058] line-clamp-2">
                                                                {pr.description}
                                                            </p>
                                                        )}
                                                    </div>
                                                    {isYotaMember && !p.already_joined && (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            type="button"
                                                            onClick={() =>
                                                                handleJoinProgram(p.id, pr.id)
                                                            }
                                                        >
                                                            Pilih Program Ini
                                                        </Button>
                                                    )}
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>

                {/* Kanan: Kegiatan Terdekat & Status Permintaan Gabung */}
                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Calendar className="h-4 w-4 text-[#144D29]" />
                                Kegiatan & Agenda Terdekat
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2.5 text-xs">
                            {upcomingEvents.length === 0 ? (
                                <p className="text-[#526058]">
                                    Belum ada kegiatan mendatang yang dijadwalkan.
                                </p>
                            ) : (
                                upcomingEvents.map((ev) => (
                                    <div
                                        key={ev.id}
                                        className="rounded-2xl bg-[#F8FBF9] p-3 border border-gray-100 space-y-1"
                                    >
                                        <p className="font-semibold text-gray-900">{ev.title}</p>
                                        <p className="text-[#144D29] font-medium">
                                            {formatDateTime(ev.starts_at)}
                                        </p>
                                        {ev.location && (
                                            <p className="text-[#526058] flex items-center gap-1">
                                                <MapPin className="h-3 w-3" />
                                                {ev.location}
                                            </p>
                                        )}
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Riwayat Redeem / Pengajuan Saya
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2.5 text-xs">
                            {myRequests.length === 0 ? (
                                <p className="text-[#526058]">Belum ada pengajuan gabung proyek.</p>
                            ) : (
                                myRequests.map((r) => (
                                    <div
                                        key={r.id}
                                        className="rounded-2xl bg-[#F8FBF9] p-3 border border-gray-100 flex items-center justify-between gap-2"
                                    >
                                        <div>
                                            <p className="font-semibold text-gray-900">
                                                {r.project_name}
                                            </p>
                                            {r.redeem_code_used && (
                                                <p className="font-mono text-[10px] text-[#526058]">
                                                    Kode: {r.redeem_code_used}
                                                </p>
                                            )}
                                        </div>
                                        <Badge
                                            variant={
                                                r.status === 'approved'
                                                    ? 'success'
                                                    : r.status === 'rejected'
                                                      ? 'danger'
                                                      : 'warning'
                                            }
                                        >
                                            {r.status === 'approved'
                                                ? 'Di-ACC'
                                                : r.status === 'rejected'
                                                  ? 'Ditolak'
                                                  : 'Menunggu ACC'}
                                        </Badge>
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
