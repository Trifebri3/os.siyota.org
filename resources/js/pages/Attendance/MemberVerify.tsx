import * as React from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    BadgeCheck,
    Camera,
    CheckCircle2,
    MapPin,
    ShieldAlert,
    ShieldCheck,
    UserCheck,
} from 'lucide-react';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';
import type { SharedPageProps } from '@/types';

interface MemberBiodata {
    name: string;
    avatar_url: string | null;
    member_code: string;
    job_title: string;
    role_label: string;
    membership_status: string | null;
    joined_at: string | null;
    projects: string[];
    qr_token: string | null;
}

interface OpenSession {
    id: number;
    event_title: string | null;
    location: string | null;
    require_selfie: boolean;
    require_gps: boolean;
}

export default function MemberVerify({
    organizationName,
    isFound,
    isVerifiedActive,
    member,
    canRecordAttendance,
    openSessions,
}: {
    organizationName: string;
    isFound: boolean;
    isVerifiedActive: boolean;
    member: MemberBiodata | null;
    canRecordAttendance: boolean;
    openSessions: OpenSession[];
}) {
    const { flash } = usePage<SharedPageProps>().props;
    const [selectedSessionId, setSelectedSessionId] = React.useState<number | null>(
        openSessions[0]?.id ?? null,
    );
    const [gpsStatus, setGpsStatus] = React.useState<string>('');

    const selectedSession =
        openSessions.find((s) => s.id === selectedSessionId) ?? openSessions[0] ?? null;

    const form = useForm<{
        qr_token: string;
        latitude: string;
        longitude: string;
        gps_accuracy_m: string;
        selfie: File | null;
    }>({
        qr_token: member?.qr_token ?? '',
        latitude: '',
        longitude: '',
        gps_accuracy_m: '',
        selfie: null,
    });

    const captureGpsOnce = () => {
        if (!navigator.geolocation) {
            setGpsStatus('Perangkat/browser tidak mendukung GPS.');
            return;
        }
        setGpsStatus('Mengambil koordinat GPS satu kali...');
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                form.setData((prev) => ({
                    ...prev,
                    latitude: pos.coords.latitude.toFixed(7),
                    longitude: pos.coords.longitude.toFixed(7),
                    gps_accuracy_m: pos.coords.accuracy.toFixed(2),
                }));
                setGpsStatus(`GPS terkunci (±${Math.round(pos.coords.accuracy)} m)`);
            },
            () => setGpsStatus('Izin lokasi ditolak.'),
            { enableHighAccuracy: true, timeout: 10000 },
        );
    };

    const submitCheckIn = (e: React.FormEvent) => {
        e.preventDefault();
        if (!selectedSession) return;
        form.post(`/attendance/sessions/${selectedSession.id}/check-in`, {
            forceFormData: true,
        });
    };

    const initials = (member?.name ?? '?')
        .split(' ')
        .slice(0, 2)
        .map((n) => n[0])
        .join('')
        .toUpperCase();

    return (
        <div className="min-h-screen bg-gradient-to-b from-[#E9F5EE]/70 via-[#F5F8F6] to-[#F5F8F6] px-4 py-8 flex flex-col items-center">
            <Head title="Verifikasi Anggota Resmi" />

            <div className="w-full max-w-lg space-y-5">
                <div className="flex items-center justify-between">
                    <BrandLogo variant="full" />
                    <Link
                        href="/public"
                        className="rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold text-[#144D29] shadow-xs ring-1 ring-emerald-950/10 hover:bg-[#E9F5EE]"
                    >
                        Portal Publik
                    </Link>
                </div>

                {flash?.success && (
                    <div className="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                        <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-700" />
                        <span>{flash.success}</span>
                    </div>
                )}

                {!isFound || !member ? (
                    <Card>
                        <CardContent className="py-10 text-center space-y-3">
                            <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-red-700">
                                <ShieldAlert className="h-7 w-7" />
                            </div>
                            <h1 className="text-lg font-bold text-gray-900">
                                QR Anggota Tidak Ditemukan
                            </h1>
                            <p className="text-sm text-[#526058]">
                                Kode QR yang dipindai tidak terdaftar pada sistem {organizationName}.
                            </p>
                        </CardContent>
                    </Card>
                ) : (
                    <>
                        {/* Kartu Biodata & Tanda Verifikasi Resmi (Untuk Scan Biasa & Petugas) */}
                        <div className="overflow-hidden rounded-3xl bg-white shadow-[0_8px_30px_rgba(20,77,41,0.08)] border border-emerald-950/[0.06]">
                            <div
                                className={`px-6 py-6 text-white ${
                                    isVerifiedActive
                                        ? 'bg-gradient-to-br from-[#0F3B1F] to-[#144D29]'
                                        : 'bg-gradient-to-br from-amber-700 to-amber-600'
                                }`}
                            >
                                <div className="flex items-center justify-between">
                                    <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">
                                        {isVerifiedActive ? (
                                            <>
                                                <BadgeCheck className="h-4 w-4 text-emerald-300" />
                                                Anggota Resmi Terverifikasi
                                            </>
                                        ) : (
                                            <>
                                                <ShieldAlert className="h-4 w-4" />
                                                Status Tidak Aktif
                                            </>
                                        )}
                                    </span>
                                    <span className="font-mono text-xs text-emerald-100">
                                        {member.member_code}
                                    </span>
                                </div>

                                <div className="mt-5 flex items-center gap-4">
                                    {member.avatar_url ? (
                                        <img
                                            src={member.avatar_url}
                                            alt={member.name}
                                            className="h-16 w-16 shrink-0 rounded-full object-cover ring-2 ring-white/40"
                                        />
                                    ) : (
                                        <div className="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-white/15 text-xl font-bold ring-2 ring-white/30">
                                            {initials}
                                        </div>
                                    )}
                                    <div>
                                        <h1 className="text-xl font-bold">{member.name}</h1>
                                        <p className="text-sm text-emerald-100/90">
                                            {member.job_title}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div className="p-6 space-y-3 text-sm">
                                <div className="flex items-center justify-between border-b border-gray-100 pb-2.5">
                                    <span className="text-[#526058]">Organisasi</span>
                                    <span className="font-semibold text-gray-900">
                                        {organizationName}
                                    </span>
                                </div>
                                <div className="flex items-center justify-between border-b border-gray-100 pb-2.5">
                                    <span className="text-[#526058]">Peran / Role</span>
                                    <Badge variant="sage">{member.role_label}</Badge>
                                </div>
                                <div className="flex items-center justify-between border-b border-gray-100 pb-2.5">
                                    <span className="text-[#526058]">Status Keanggotaan</span>
                                    <Badge variant={isVerifiedActive ? 'success' : 'danger'}>
                                        {isVerifiedActive ? 'Aktif & Terverifikasi' : member.membership_status}
                                    </Badge>
                                </div>
                                <div className="flex items-center justify-between border-b border-gray-100 pb-2.5">
                                    <span className="text-[#526058]">Bergabung Sejak</span>
                                    <span className="font-medium text-gray-900">
                                        {member.joined_at ?? '—'}
                                    </span>
                                </div>
                                <div className="flex flex-col gap-1.5">
                                    <span className="text-[#526058]">Proyek Terkait</span>
                                    {member.projects.length === 0 ? (
                                        <span className="text-xs text-gray-500">Belum terhubung ke proyek</span>
                                    ) : (
                                        <div className="flex flex-wrap gap-1.5">
                                            {member.projects.map((prj) => (
                                                <Badge key={prj} variant="sage">
                                                    {prj}
                                                </Badge>
                                            ))}
                                        </div>
                                    )}
                                </div>

                                <div className="mt-4 flex items-center gap-2 rounded-2xl bg-[#E9F5EE] p-3 text-xs text-[#144D29]">
                                    <ShieldCheck className="h-4 w-4 shrink-0" />
                                    <span>
                                        Tanda verifikasi digital resmi {organizationName}. Data kontak pribadi dilindungi dan tidak ditampilkan pada pemindaian umum.
                                    </span>
                                </div>
                            </div>
                        </div>

                        {/* Panel Absensi Cepat — HANYA muncul jika dipindai oleh Super Admin / Project Officer / Ketua Program */}
                        {canRecordAttendance && isVerifiedActive && (
                            <Card className="border-2 border-[#144D29]/25">
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 text-[#144D29]">
                                        <UserCheck className="h-5 w-5" />
                                        Mode Petugas: Catat Absensi Cepat
                                    </CardTitle>
                                    <CardDescription>
                                        Anda masuk sebagai petugas berwenang (Admin / Project Officer / Ketua Program).
                                    </CardDescription>
                                </CardHeader>
                                <CardContent>
                                    {openSessions.length === 0 ? (
                                        <div className="rounded-2xl bg-amber-50 p-4 text-xs text-amber-900 space-y-2">
                                            <p className="font-semibold">
                                                Belum ada sesi absensi yang sedang dibuka saat ini.
                                            </p>
                                            <p>
                                                Buka sesi absensi terlebih dahulu dari menu{' '}
                                                <Link
                                                    href="/calendar"
                                                    className="underline font-semibold"
                                                >
                                                    Kalender & Agenda
                                                </Link>
                                                .
                                            </p>
                                        </div>
                                    ) : (
                                        <form onSubmit={submitCheckIn} className="space-y-4">
                                            <div>
                                                <Label>Pilih Sesi Kegiatan Aktif</Label>
                                                <select
                                                    value={selectedSession?.id ?? ''}
                                                    onChange={(e) =>
                                                        setSelectedSessionId(Number(e.target.value))
                                                    }
                                                    className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                                >
                                                    {openSessions.map((s) => (
                                                        <option key={s.id} value={s.id}>
                                                            {s.event_title}
                                                            {s.location ? ` (${s.location})` : ''}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>

                                            {selectedSession?.require_selfie && (
                                                <div>
                                                    <Label htmlFor="quick_selfie">
                                                        Foto Selfie Kehadiran (Wajib)
                                                    </Label>
                                                    <Input
                                                        id="quick_selfie"
                                                        type="file"
                                                        accept="image/*"
                                                        capture="user"
                                                        onChange={(e) =>
                                                            form.setData(
                                                                'selfie',
                                                                e.target.files?.[0] ?? null,
                                                            )
                                                        }
                                                    />
                                                    {form.errors.selfie && (
                                                        <p className="mt-1 text-xs text-red-700">
                                                            {form.errors.selfie}
                                                        </p>
                                                    )}
                                                </div>
                                            )}

                                            {selectedSession?.require_gps && (
                                                <div className="space-y-1.5">
                                                    <div className="flex flex-wrap items-center gap-3">
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="secondary"
                                                            onClick={captureGpsOnce}
                                                        >
                                                            <MapPin className="h-4 w-4" />
                                                            Ambil Lokasi GPS
                                                        </Button>
                                                        {gpsStatus && (
                                                            <span className="text-xs text-[#526058]">
                                                                {gpsStatus}
                                                            </span>
                                                        )}
                                                    </div>
                                                    {form.errors.latitude && (
                                                        <p className="text-xs text-red-700">
                                                            {form.errors.latitude}
                                                        </p>
                                                    )}
                                                </div>
                                            )}

                                            {form.errors.qr_token && (
                                                <p className="text-xs font-medium text-red-700">
                                                    {form.errors.qr_token}
                                                </p>
                                            )}

                                            <Button
                                                type="submit"
                                                size="lg"
                                                className="w-full"
                                                disabled={form.processing}
                                            >
                                                <Camera className="h-4 w-4" />
                                                {form.processing
                                                    ? 'Mencatat Kehadiran...'
                                                    : `Catat Kehadiran ${member.name}`}
                                            </Button>
                                        </form>
                                    )}
                                </CardContent>
                            </Card>
                        )}
                    </>
                )}
            </div>
        </div>
    );
}
