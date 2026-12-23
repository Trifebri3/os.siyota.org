import * as React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { QRCodeSVG } from 'qrcode.react';
import { Camera, CheckCircle2, FolderKanban, Layers, QrCode, ShieldCheck } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface ConnectedProject {
    id: number;
    code: string;
    name: string;
    status_label: string;
}

interface ConnectedProgram {
    id: number;
    code: string;
    name: string;
    project_code: string | null;
    status_label: string;
}

interface Props {
    profile: {
        id: number;
        name: string;
        email: string;
        phone: string;
        domicile?: string;
        education?: string;
        bio: string;
        organization_experience?: string;
        interests?: string;
        avatar_url: string | null;
        qr_token: string | null;
        membership_status: string | null;
        member_code: string | null;
        job_title: string;
        joined_at: string | null;
        role: string | null;
        role_label: string | null;
    };
    connectedProjects?: ConnectedProject[];
    connectedPrograms?: ConnectedProgram[];
    agreement: {
        version: string;
        title: string;
        rights_content: string;
        obligations_content: string;
        code_of_conduct: string;
        confidentiality_content: string;
    } | null;
    latestAcceptance: {
        version: string | null;
        accepted_at: string;
        ip_address: string | null;
    } | null;
}

export default function ProfileShow({
    profile,
    connectedProjects = [],
    connectedPrograms = [],
    agreement,
    latestAcceptance,
}: Props) {
    const [previewUrl, setPreviewUrl] = React.useState<string | null>(profile.avatar_url);

    const { data, setData, post, processing, errors } = useForm<{
        name: string;
        phone: string;
        domicile: string;
        education: string;
        job_title: string;
        bio: string;
        organization_experience: string;
        interests: string;
        avatar: File | null;
    }>({
        name: profile.name,
        phone: profile.phone,
        domicile: profile.domicile ?? '',
        education: profile.education ?? '',
        job_title: profile.job_title,
        bio: profile.bio,
        organization_experience: profile.organization_experience ?? '',
        interests: profile.interests ?? '',
        avatar: null,
    });

    const handleAvatarChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0] ?? null;
        setData('avatar', file);
        if (file) {
            setPreviewUrl(URL.createObjectURL(file));
        }
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/profile', { forceFormData: true });
    };

    const qrVerifyUrl = profile.qr_token
        ? `${typeof window !== 'undefined' ? window.location.origin : ''}/member/verify/${profile.qr_token}`
        : '';

    const initials = profile.name
        .split(' ')
        .slice(0, 2)
        .map((n) => n[0])
        .join('')
        .toUpperCase();

    return (
        <AppLayout
            title="Profil & Pusat Keanggotaan Saya"
            subtitle="Kelola foto profil, biodata pribadi, proyek terkait, identitas QR, dan perjanjian keanggotaan Anda."
        >
            <Head title="Profil & QR Saya" />

            {/* Header Profil Hijau Gelap dengan Foto Profil */}
            <div className="mb-6 rounded-3xl bg-gradient-to-br from-[#0F3B1F] to-[#144D29] p-6 text-white shadow-md shadow-[#144D29]/20">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-center gap-4">
                        <div className="relative shrink-0">
                            {previewUrl ? (
                                <img
                                    src={previewUrl}
                                    alt={profile.name}
                                    className="h-18 w-18 rounded-full object-cover ring-2 ring-white/40"
                                />
                            ) : (
                                <div className="flex h-18 w-18 items-center justify-center rounded-full bg-white/15 text-xl font-bold text-white ring-2 ring-white/30">
                                    {initials}
                                </div>
                            )}
                            <label
                                htmlFor="avatar_upload"
                                className="absolute -bottom-1 -right-1 flex h-7 w-7 items-center justify-center rounded-full bg-white text-[#144D29] shadow-sm cursor-pointer hover:bg-[#E9F5EE]"
                                title="Ubah foto profil"
                            >
                                <Camera className="h-3.5 w-3.5" />
                            </label>
                        </div>
                        <div>
                            <h2 className="text-xl font-bold">{profile.name}</h2>
                            <p className="text-sm text-emerald-100/90">{profile.email}</p>
                            <div className="mt-2 flex flex-wrap items-center gap-2">
                                <span className="rounded-full bg-white/15 px-3 py-0.5 text-xs font-medium">
                                    {profile.role_label}
                                </span>
                                <span className="rounded-full bg-emerald-400/20 px-3 py-0.5 text-xs font-medium text-emerald-100">
                                    {profile.member_code ?? 'ANGGOTA'}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <div className="rounded-2xl bg-white/10 px-4 py-2.5 text-center backdrop-blur-xs">
                            <p className="text-xs text-emerald-100/80">Status</p>
                            <p className="mt-0.5 text-sm font-semibold capitalize">
                                {profile.membership_status === 'active'
                                    ? 'Aktif'
                                    : (profile.membership_status ?? 'Aktif')}
                            </p>
                        </div>
                        <div className="rounded-2xl bg-white/10 px-4 py-2.5 text-center backdrop-blur-xs">
                            <p className="text-xs text-emerald-100/80">Bergabung</p>
                            <p className="mt-0.5 text-sm font-semibold">
                                {profile.joined_at ?? 'Aktif'}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {/* Kartu Proyek & Program Terkait */}
            <Card className="mb-6">
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <FolderKanban className="h-4 w-4 text-[#144D29]" />
                        Proyek & Program Terkait ({connectedProjects.length} Proyek)
                    </CardTitle>
                    <CardDescription>
                        Daftar proyek dan program tempat Anda ditugaskan atau terhubung saat ini.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {connectedProjects.length === 0 ? (
                        <p className="text-sm text-[#526058]">
                            Akun Anda belum terhubung ke proyek tertentu. Hubungi Super Admin atau Project Officer untuk penugasan proyek.
                        </p>
                    ) : (
                        <div className="space-y-4">
                            <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
                                {connectedProjects.map((p) => (
                                    <Link
                                        key={p.id}
                                        href={`/projects/${p.id}`}
                                        className="flex items-center justify-between rounded-2xl border border-gray-100 bg-[#F5F8F6] px-4 py-3 hover:border-[#144D29]/40 transition-colors"
                                    >
                                        <div>
                                            <span className="font-mono text-xs text-[#526058]">
                                                {p.code}
                                            </span>
                                            <p className="text-sm font-semibold text-gray-900">
                                                {p.name}
                                            </p>
                                        </div>
                                        <Badge variant="sage">{p.status_label}</Badge>
                                    </Link>
                                ))}
                            </div>

                            {connectedPrograms.length > 0 && (
                                <div className="border-t border-gray-100 pt-3">
                                    <p className="mb-2 flex items-center gap-1.5 text-xs font-semibold text-[#526058]">
                                        <Layers className="h-3.5 w-3.5 text-[#144D29]" />
                                        Program yang Diikuti
                                    </p>
                                    <div className="flex flex-wrap gap-2">
                                        {connectedPrograms.map((pr) => (
                                            <Link
                                                key={pr.id}
                                                href={`/programs/${pr.id}`}
                                                className="inline-flex items-center gap-1.5 rounded-full bg-[#E9F5EE] px-3.5 py-1 text-xs font-medium text-[#144D29] hover:bg-[#D6ECDF]"
                                            >
                                                <span className="font-mono">{pr.code}</span>
                                                <span>{pr.name}</span>
                                            </Link>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </div>
                    )}
                </CardContent>
            </Card>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                {/* Kartu Identitas QR */}
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <QrCode className="h-4 w-4 text-[#144D29]" />
                            Identitas QR Pribadi
                        </CardTitle>
                        <CardDescription>
                            Scan biasa menampilkan biodata & tanda verifikasi resmi. Scan oleh Admin/PO otomatis menjadi absensi.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col items-center text-center">
                        <div className="rounded-2xl border border-gray-200 bg-white p-4 shadow-xs">
                            {qrVerifyUrl ? (
                                <QRCodeSVG
                                    value={qrVerifyUrl}
                                    size={180}
                                    fgColor="#144D29"
                                    level="M"
                                />
                            ) : (
                                <p className="text-xs text-[#526058]">Token QR belum dibuat</p>
                            )}
                        </div>
                        <p className="mt-4 text-base font-semibold text-gray-900">{profile.name}</p>
                        <p className="font-mono text-xs text-[#526058]">
                            {profile.member_code ?? 'BELUM TERDAFTAR'}
                        </p>
                        <div className="mt-2 flex items-center gap-2">
                            <Badge variant="sage">{profile.role_label}</Badge>
                            <Badge variant="success">
                                {profile.membership_status === 'active'
                                    ? 'Aktif'
                                    : profile.membership_status}
                            </Badge>
                        </div>
                        {profile.joined_at && (
                            <p className="mt-3 text-xs text-[#526058]">
                                Bergabung sejak {profile.joined_at}
                            </p>
                        )}
                        {qrVerifyUrl && (
                            <a
                                href={`/member/verify/${profile.qr_token}`}
                                className="mt-3 inline-flex items-center gap-1.5 rounded-full bg-[#E9F5EE] px-4 py-1.5 text-xs font-semibold text-[#144D29] hover:bg-[#D6ECDF]"
                            >
                                Lihat Kartu Verifikasi →
                            </a>
                        )}
                    </CardContent>
                </Card>

                {/* Form Informasi Pribadi & Upload Foto */}
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Informasi Pribadi & Foto Profil</CardTitle>
                        <CardDescription>
                            Alamat email ({profile.email}) terhubung dengan akun Google terverifikasi Anda.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div>
                                <Label htmlFor="avatar_upload">Foto Profil (JPG/PNG/WebP, maks 4MB)</Label>
                                <Input
                                    id="avatar_upload"
                                    type="file"
                                    accept="image/*"
                                    onChange={handleAvatarChange}
                                />
                                {errors.avatar && (
                                    <p className="mt-1 text-xs text-red-700">{errors.avatar}</p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="name">Nama Lengkap</Label>
                                <Input
                                    id="name"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    required
                                />
                                {errors.name && (
                                    <p className="mt-1 text-xs text-red-700">{errors.name}</p>
                                )}
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label htmlFor="phone">Nomor Telepon / WhatsApp</Label>
                                    <Input
                                        id="phone"
                                        value={data.phone}
                                        onChange={(e) => setData('phone', e.target.value)}
                                        placeholder="0812..."
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="job_title">Posisi / Bidang Tugas</Label>
                                    <Input
                                        id="job_title"
                                        value={data.job_title}
                                        onChange={(e) => setData('job_title', e.target.value)}
                                        placeholder="Relawan Lapangan"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label htmlFor="domicile">Domisili (Kota / Kabupaten)</Label>
                                    <Input
                                        id="domicile"
                                        value={data.domicile}
                                        onChange={(e) => setData('domicile', e.target.value)}
                                        placeholder="Contoh: Bandung, Jawa Barat"
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="education">Riwayat Pendidikan</Label>
                                    <Input
                                        id="education"
                                        value={data.education}
                                        onChange={(e) => setData('education', e.target.value)}
                                        placeholder="Contoh: S1 Kesehatan Masyarakat"
                                    />
                                </div>
                            </div>

                            <div>
                                <Label htmlFor="interests">Bidang Minat</Label>
                                <Input
                                    id="interests"
                                    value={data.interests}
                                    onChange={(e) => setData('interests', e.target.value)}
                                    placeholder="Contoh: Edukasi Anak, Kebencanaan, Lingkungan, WASH"
                                />
                            </div>

                            <div>
                                <Label htmlFor="bio">Keahlian & Kompetensi</Label>
                                <Textarea
                                    id="bio"
                                    value={data.bio}
                                    onChange={(e) => setData('bio', e.target.value)}
                                    placeholder="Ceritakan keahlian atau kompetensi utama Anda..."
                                />
                            </div>

                            <div>
                                <Label htmlFor="organization_experience">Pengalaman Organisasi</Label>
                                <Textarea
                                    id="organization_experience"
                                    value={data.organization_experience}
                                    onChange={(e) =>
                                        setData('organization_experience', e.target.value)
                                    }
                                    placeholder="Tuliskan pengalaman organisasi atau kerelawanan sebelumnya..."
                                />
                            </div>

                            <div className="flex justify-end">
                                <Button type="submit" disabled={processing}>
                                    {processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                {/* Hak, Kewajiban & Perjanjian Keanggotaan */}
                {agreement && (
                    <Card className="lg:col-span-3">
                        <CardHeader className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <CardTitle className="flex items-center gap-2">
                                    <ShieldCheck className="h-4 w-4 text-[#144D29]" />
                                    {agreement.title}
                                </CardTitle>
                                <CardDescription>
                                    Hak, kewajiban, dan kode etik keanggotaan aktif (v{agreement.version}).
                                </CardDescription>
                            </div>
                            {latestAcceptance && (
                                <div className="flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-800 border border-emerald-200">
                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                    Disetujui v{latestAcceptance.version} pada{' '}
                                    {formatDateTime(latestAcceptance.accepted_at)}
                                </div>
                            )}
                        </CardHeader>
                        <CardContent className="grid grid-cols-1 gap-6 md:grid-cols-2 text-sm text-gray-800">
                            <div>
                                <h4 className="font-semibold text-[#144D29]">Hak Anggota</h4>
                                <p className="mt-1.5 whitespace-pre-line">{agreement.rights_content}</p>
                            </div>
                            <div>
                                <h4 className="font-semibold text-[#144D29]">Kewajiban Anggota</h4>
                                <p className="mt-1.5 whitespace-pre-line">{agreement.obligations_content}</p>
                            </div>
                            <div>
                                <h4 className="font-semibold text-[#144D29]">Kode Etik</h4>
                                <p className="mt-1.5 whitespace-pre-line">{agreement.code_of_conduct}</p>
                            </div>
                            <div>
                                <h4 className="font-semibold text-[#144D29]">Kerahasiaan Data</h4>
                                <p className="mt-1.5 whitespace-pre-line">{agreement.confidentiality_content}</p>
                            </div>
                        </CardContent>
                    </Card>
                )}
            </div>
        </AppLayout>
    );
}
