import * as React from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BookOpen,
    Bot,
    CheckCircle2,
    Compass,
    HelpCircle,
    ListTodo,
    QrCode,
    Search,
    ShieldCheck,
    Sparkles,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input } from '@/components/ui/Input';
import type { SharedPageProps } from '@/types';

interface RoleGuideConfig {
    roleTitle: string;
    subtitle: string;
    flowSteps: Array<{ step: string; desc: string }>;
    tutorials: Array<{
        title: string;
        description: string;
        menuPath: string;
        menuLabel: string;
    }>;
    faqs: Array<{ q: string; a: string }>;
}

const ROLE_CONFIGS: Record<string, RoleGuideConfig> = {
    volunteer: {
        roleTitle: 'Relawan / Anggota',
        subtitle:
            'Panduan praktis menjalankan tugas lapangan, absensi QR, logbook harian, laporan kegiatan, ruang pribadi, dan asisten AI.',
        flowSteps: [
            { step: '1. Profil & QR', desc: 'Lengkapi biodata, foto profil & identitas QR pribadi' },
            { step: '2. Tugas & Dok', desc: 'Kerjakan tugas, tulis catatan & unggah dokumentasi' },
            { step: '3. Absensi QR', desc: 'Tunjukkan QR saat kegiatan (Selfie + GPS)' },
            { step: '4. Logbook', desc: 'Catat aktivitas harian & kirim laporan kegiatan' },
            { step: '5. Kontribusi', desc: 'Lihat rekam kontribusi & kirim Impact Story' },
        ],
        tutorials: [
            {
                title: '1. Lengkapi Profil, Foto & Identitas QR Anda',
                description:
                    'Buka menu Profil & QR Saya untuk mengunggah foto profil, mengisi domisili, pendidikan, keahlian, dan melihat Proyek serta Program tempat Anda bergabung.',
                menuPath: '/volunteer/profile',
                menuLabel: 'Buka Profil & QR',
            },
            {
                title: '2. Kerjakan Tugas, Catatan & Unggah Dokumentasi',
                description:
                    'Buka menu Tugas, klik judul tugas atau tombol "Catatan & Dokumentasi" untuk memperbarui status, mengisi form evaluasi mingguan (jika ada), menulis catatan lapangan, dan mengunggah foto/file bukti kerja.',
                menuPath: '/volunteer/tasks',
                menuLabel: 'Buka Tugas Saya',
            },
            {
                title: '3. Absensi Kegiatan dengan QR Pribadi',
                description:
                    'Buka QR Pribadi Anda saat hadir di lokasi kegiatan. Petugas akan memindai QR Anda bersama verifikasi selfie & GPS. Jika QR dipindai orang umum, hanya muncul kartu biodata terverifikasi.',
                menuPath: '/volunteer/attendance',
                menuLabel: 'Buka Absensi QR',
            },
            {
                title: '4. Isi Logbook Harian & Kirim Laporan Kegiatan',
                description:
                    'Catat aktivitas harian di menu Logbook Harian agar jam kontribusi Anda tercatat otomatis, lalu kirim Laporan Kegiatan Individu atau Acara melalui menu Laporan Progres.',
                menuPath: '/volunteer/logbooks',
                menuLabel: 'Buka Logbook Harian',
            },
            {
                title: '5. Pantau Rekam Kontribusi, Evaluasi Mandiri & Impact Story',
                description:
                    'Lihat total jam kontribusi dan lencana apresiasi terverifikasi di Kontribusi & Dampak, bagikan cerita lapangan (Impact Story), serta isi Evaluasi Mandiri secara berkala.',
                menuPath: '/volunteer/contributions',
                menuLabel: 'Buka Kontribusi & Dampak',
            },
            {
                title: '6. Pengajuan Biaya Operasional Lapangan',
                description:
                    'Jika Anda memiliki pengeluaran operasional terkait tugas, ajukan penggantian biaya beserta bukti transaksi melalui menu Keuangan & RAB.',
                menuPath: '/volunteer/finance',
                menuLabel: 'Buka Pengajuan Biaya',
            },
        ],
        faqs: [
            {
                q: 'Apakah orang lain bisa melihat To-Do List atau Catatan di Ruang Pribadi saya?',
                a: 'Tidak. Seluruh isi Ruang Pribadi (To-Do List, Catatan Pribadi, dan Target Pribadi) 100% privat dan hanya bisa diakses oleh akun Anda.',
            },
            {
                q: 'Bagaimana cara memakai Virtual Asisten agar otomatis masuk ke To-Do atau Logbook?',
                a: 'Klik tombol hijau "Virtual Asisten" di pojok kanan bawah, lalu ucapkan lewat mikrofon atau ketik aktivitas Anda (mis. "Besok jam 10 ngopi" atau "Hasil kegiatan hari ini..."). Sistem otomatis menyimpannya ke menu yang sesuai.',
            },
            {
                q: 'Apakah QR Pribadi saya aman jika difoto atau dipindai orang lain?',
                a: 'Aman. Pemindaian biasa hanya menampilkan nama, foto, status keanggotaan aktif, dan proyek terkait tanpa menampilkan email atau nomor telepon pribadi Anda.',
            },
            {
                q: 'Apakah AI otomatis memublikasikan ke LinkedIn tanpa persetujuan saya?',
                a: 'Tidak. AI hanya menyiapkan draft konten di Content Planner. Anda bebas mengedit dan hanya dipublikasikan jika Anda menekan tombol Publikasikan.',
            },
        ],
    },
    program_leader: {
        roleTitle: 'Project Leader (PL)',
        subtitle:
            'Panduan memimpin pelaksanaan program, membagi tugas relawan, memantau absensi & logbook, serta menyusun laporan program.',
        flowSteps: [
            { step: '1. Program', desc: 'Pahami target, timeline & anggota program Anda' },
            { step: '2. Bagi Tugas', desc: 'Buat tugas & pantau dokumentasi relawan' },
            { step: '3. Absensi', desc: 'Buka sesi absensi & pindai QR relawan' },
            { step: '4. Review Awal', desc: 'Periksa logbook, laporan & biaya relawan' },
            { step: '5. Laporan', desc: 'Kirim laporan mingguan program ke PO' },
        ],
        tutorials: [
            {
                title: '1. Kelola Program & Anggota Tim',
                description:
                    'Buka menu Program untuk memantau progres, target output, dan daftar relawan yang tergabung di dalam program yang Anda pimpin.',
                menuPath: '/program-leader/programs',
                menuLabel: 'Buka Program',
            },
            {
                title: '2. Buat & Pantau Tugas Relawan',
                description:
                    'Buat tugas program, tetapkan prioritas dan deadline, pilih penanggung jawab, lalu periksa catatan progres dan foto dokumentasi dari relawan.',
                menuPath: '/program-leader/tasks',
                menuLabel: 'Buka Tugas',
            },
            {
                title: '3. Buka Sesi Absensi QR & Komunikasi Tim',
                description:
                    'Buka sesi absensi untuk memindai QR anggota saat kegiatan, serta kirim pengumuman, jadwal, atau catatan koordinasi melalui menu Komunikasi Tim.',
                menuPath: '/program-leader/communication',
                menuLabel: 'Buka Komunikasi Tim',
            },
            {
                title: '4. Review Logbook, Laporan Individu & Pengajuan Biaya',
                description:
                    'Lakukan pemeriksaan awal terhadap logbook harian, laporan kegiatan relawan, dan pengajuan biaya program, lalu susun Laporan Mingguan Program untuk Project Officer.',
                menuPath: '/program-leader/reports',
                menuLabel: 'Buka Laporan Progres',
            },
        ],
        faqs: [
            {
                q: 'Apakah saya bisa mengedit atau menghapus program utama?',
                a: 'Program utama dibuat oleh Project Officer. Anda memiliki kewenangan penuh untuk mengelola operasional, tugas, jadwal, komunikasi, dan laporan pada program yang dipimpin.',
            },
            {
                q: 'Bagaimana cara memindai absensi QR relawan?',
                a: 'Buka menu Absensi QR atau langsung pindai QR pribadi relawan saat login sebagai Project Leader — panel Absensi Cepat (Selfie + GPS) akan muncul otomatis.',
            },
        ],
    },
    project_officer: {
        roleTitle: 'Project Officer (PO)',
        subtitle:
            'Panduan mengelola proyek, membuat program & tugas berulang, memantau PO Control Center, risiko, karbon, dan Communication Center.',
        flowSteps: [
            { step: '1. Control Center', desc: 'Pantau program berisiko & persetujuan hari ini' },
            { step: '2. Program & Tim', desc: 'Buat program & tunjuk Project Leader' },
            { step: '3. Tugas & Form', desc: 'Buat tugas berulang & form evaluasi kustom' },
            { step: '4. Komunikasi', desc: 'Kelola WhatsApp, Email & jadwal broadcast' },
            { step: '5. Evaluasi', desc: 'Verifikasi RAB, risiko, karbon & laporan akhir' },
        ],
        tutorials: [
            {
                title: '1. Pantau Kondisi Proyek dari PO Control Center',
                description:
                    'Gunakan PO Control Center untuk melihat perbandingan seluruh program (On Track vs At Risk), persetujuan biaya tertunda, tugas terlambat, dan risiko terbuka.',
                menuPath: '/project-officer/control-center',
                menuLabel: 'Buka PO Control Center',
            },
            {
                title: '2. Buat Tugas Berulang & Form Evaluasi Mingguan',
                description:
                    'Di menu Tugas → Tambah Tugas, aktifkan Pengulangan (Harian/Mingguan/Bulanan) dan gunakan Form Builder atau tombol 1-klik "Pakai Template Evaluasi Mingguan".',
                menuPath: '/project-officer/tasks',
                menuLabel: 'Buka Tugas & Form',
            },
            {
                title: '3. Kelola Communication Center (WhatsApp & Email)',
                description:
                    'Hubungkan WhatsApp Business API & Email Organisasi, buat template dinamis, kirim broadcast tersegmentasi, dan jadwalkan pengingat otomatis.',
                menuPath: '/project-officer/communication-center',
                menuLabel: 'Buka Communication Center',
            },
            {
                title: '4. Kelola Risiko, RAB, Karbon & Arahan Advisor',
                description:
                    'Catat risiko & mitigasi di Risiko & Kendala, kelola RAB di Keuangan, catat emisi di Akuntansi Karbon, serta tindak lanjuti Arahan Advisor.',
                menuPath: '/project-officer/risks',
                menuLabel: 'Buka Risiko & Kendala',
            },
        ],
        faqs: [
            {
                q: 'Bagaimana alur persetujuan pengajuan biaya di atas batas limit PO?',
                a: 'Pengajuan biaya di atas batas limit PO otomatis diteruskan untuk persetujuan tingkat atas dan tercatat di riwayat persetujuan.',
            },
            {
                q: 'Bagaimana cara memberi tahu Advisor jika beban kerja sedang padat?',
                a: 'Di menu Arahan Advisor, klik "Berikan Tanggapan / Kirim Hasil PO" lalu centang opsi "Tandai Peringatan Kapasitas" agar Advisor dapat menyesuaikan prioritas atau deadline.',
            },
        ],
    },
    project_advisor: {
        roleTitle: 'Project Advisor (PA)',
        subtitle:
            'Panduan pengawasan strategis proyek, pemberian arahan & tugas tambahan kepada PO, serta evaluasi kinerja berkala.',
        flowSteps: [
            { step: '1. Monitoring', desc: 'Pantau progres proyek & risiko dari Dashboard PA' },
            { step: '2. Arahan', desc: 'Kirim arahan strategis & tugas tambahan ke PO' },
            { step: '3. Evaluasi PO', desc: 'Nilai kinerja PO berdasarkan 6 aspek berbobot' },
            { step: '4. Rekomendasi', desc: 'Berikan rekomendasi keberlanjutan / penutupan' },
        ],
        tutorials: [
            {
                title: '1. Pantau Proyek di Dashboard Project Advisor',
                description:
                    'Tinjau proyek yang diawasi, program aktif, laporan menunggu review, dan risiko terbuka dari satu layar.',
                menuPath: '/project-advisor/dashboard',
                menuLabel: 'Buka Dashboard PA',
            },
            {
                title: '2. Kelola Advisor Action Center',
                description:
                    'Kirim Arahan Strategis, Tugas Tambahan terukur untuk PO, Tindak Lanjut Evaluasi, atau Rekomendasi Penutupan (Continue/Improve/Restructure/Escalate/Close).',
                menuPath: '/project-advisor/action-center',
                menuLabel: 'Buka Action Center',
            },
            {
                title: '3. Evaluasi Kinerja Project Officer',
                description:
                    'Isi evaluasi 6 aspek berbobot (Planning 25%, Leadership 20%, Communication 15%, Responsibility 15%, Problem Solving 15%, Reporting 10%). Skor tidak dapat diubah oleh PO.',
                menuPath: '/project-advisor/po-evaluations',
                menuLabel: 'Buka Evaluasi PO',
            },
        ],
        faqs: [
            {
                q: 'Apakah PO dapat mengubah skor evaluasi yang saya berikan?',
                a: 'Tidak. PO hanya dapat membaca hasil evaluasi dan menuliskan tanggapan atau rencana perbaikan.',
            },
        ],
    },
    board: {
        roleTitle: 'Dewan Pengawas / Executive Board',
        subtitle:
            'Panduan tata kelola strategis organisasi, Executive Control Center, Decision Log & Mandat, evaluasi Advisor, dan audit.',
        flowSteps: [
            { step: '1. Control Center', desc: 'Tinjau keputusan tertunda & risiko strategis' },
            { step: '2. Decision Log', desc: 'Catat keputusan kolektif, voting & mandat' },
            { step: '3. Otorisasi', desc: 'Setujui anggaran besar & laporan bulanan' },
            { step: '4. Audit', desc: 'Evaluasi Advisor & pantau Audit Trail' },
        ],
        tutorials: [
            {
                title: '1. Executive Control Center',
                description:
                    'Lihat semua keputusan yang menunggu otorisasi Board, risiko kritis, kesehatan anggaran organisasi, dan pelacakan mandat aktif.',
                menuPath: '/board/control-center',
                menuLabel: 'Buka Control Center',
            },
            {
                title: '2. Executive Decision Log & Board Mandate',
                description:
                    'Dokumentasikan keputusan resmi Board (nomor DEC, voting, dissenting opinion) dan terbitkan Mandat Resmi (nomor MND) kepada Advisor atau PO.',
                menuPath: '/board/decisions',
                menuLabel: 'Buka Decision Log & Mandat',
            },
            {
                title: '3. Evaluasi Project Advisor & Audit Trail',
                description:
                    'Nilai kualitas pengawasan Project Advisor (6 aspek berbobot) serta pantau jejak aktivitas sistem secara transparan di Log Audit.',
                menuPath: '/board/advisor-evaluations',
                menuLabel: 'Buka Evaluasi Advisor',
            },
        ],
        faqs: [
            {
                q: 'Apakah catatan di Log Audit bisa diubah?',
                a: 'Tidak. Log Audit bersifat permanen (immutable) untuk menjaga transparansi dan akuntabilitas tata kelola organisasi.',
            },
        ],
    },
    super_admin: {
        roleTitle: 'Super Administrator',
        subtitle:
            'Panduan pengelolaan akun Google baru, penetapan role & proyek, pengaturan organisasi, dan publikasi Portal Publik.',
        flowSteps: [
            { step: '1. Persetujuan', desc: 'Tetapkan Role & Proyek untuk akun Google baru' },
            { step: '2. Organisasi', desc: 'Atur profil organisasi, perjanjian & limit PO' },
            { step: '3. Portal Publik', desc: 'Publikasikan proyek yang disetujui ke /public' },
            { step: '4. Audit', desc: 'Pantau seluruh log keamanan sistem' },
        ],
        tutorials: [
            {
                title: '1. Setujui Akun Google Baru & Hubungkan ke Proyek',
                description:
                    'Setiap pengguna baru yang login via Google akan menunggu persetujuan. Buka menu Undangan Anggota untuk menetapkan Role dan Proyek agar akun langsung aktif.',
                menuPath: '/super-admin/invitations',
                menuLabel: 'Buka Undangan & Persetujuan',
            },
            {
                title: '2. Pengaturan Organisasi & Portal Publik',
                description:
                    'Kelola profil organisasi, versi Perjanjian Keanggotaan, dan tombol Publikasikan di detail proyek agar tampil di Portal Publik.',
                menuPath: '/super-admin/organization',
                menuLabel: 'Buka Pengaturan Organisasi',
            },
        ],
        faqs: [
            {
                q: 'Kapan Portal Publik (/public) mulai menampilkan proyek?',
                a: 'Portal Publik hanya menampilkan proyek yang telah dibuat dan diubah status publikasinya menjadi "Published" secara eksplisit.',
            },
        ],
    },
};

export default function GuideIndex() {
    const { auth } = usePage<SharedPageProps>().props;
    const userRole = auth.user?.role ?? 'volunteer';
    const [searchQuery, setSearchQuery] = React.useState('');

    const config = ROLE_CONFIGS[userRole] ?? ROLE_CONFIGS.volunteer;

    const personalTools = [
        {
            icon: ListTodo,
            title: 'Ruang Pribadi (100% Privat)',
            path: '/personal',
            steps: [
                'Buka menu Ruang Pribadi di sidebar paling atas (di bawah Beranda).',
                'Kelola To-Do List pribadi (prioritas, kategori, tenggat waktu, centang 1-klik).',
                'Simpan Catatan Pribadi (Quick Notes berwarna) dan pantau Target Pribadi Anda.',
            ],
        },
        {
            icon: Bot,
            title: 'Virtual Asisten Otomatis (Suara & Teks)',
            path: '/ai-workspace',
            steps: [
                'Klik tombol hijau "Virtual Asisten" di pojok kanan bawah dari halaman mana saja.',
                'Ucapkan (ikon mikrofon) atau ketik aktivitas Anda — mis. agenda ngopi, rapat, atau hasil kegiatan.',
                'Virtual Asisten otomatis menganalisis dan menginput ke To-Do List, Agenda, Logbook, atau Catatan Pribadi.',
            ],
        },
        {
            icon: Sparkles,
            title: 'Personal AI (Gemini) & LinkedIn OAuth 2.0',
            path: '/ai-workspace',
            steps: [
                'Masukkan Gemini API Key pribadi Anda di tab AI Configuration (disimpan terenkripsi di server).',
                'Hubungkan akun LinkedIn pribadi Anda di tab LinkedIn Integration melalui OAuth 2.0.',
                'Edit draft refleksi kegiatan di Content Planner lalu publikasikan setelah Anda menyetujuinya.',
            ],
        },
        {
            icon: QrCode,
            title: 'Kartu Identitas QR Pribadi',
            path: '/profile',
            steps: [
                'QR Pribadi tersedia di menu Profil & QR Saya.',
                'Scan oleh masyarakat umum hanya menampilkan biodata resmi & proyek terkait (data sensitif terlindungi).',
                'Scan saat absensi kegiatan mencatat kehadiran secara terverifikasi.',
            ],
        },
    ];

    const filteredFaqs = config.faqs.filter(
        (f) =>
            searchQuery.trim() === '' ||
            f.q.toLowerCase().includes(searchQuery.toLowerCase()) ||
            f.a.toLowerCase().includes(searchQuery.toLowerCase()),
    );

    return (
        <AppLayout
            title={`Panduan & Tutorial — ${config.roleTitle}`}
            subtitle={config.subtitle}
        >
            <Head title="Panduan & Tutorial" />

            {/* Alur Kerja Khusus Role Pengguna */}
            <Card className="mb-6 overflow-hidden border-[#144D29]/15">
                <div className="bg-gradient-to-r from-[#144D29] to-[#1E6B3B] px-6 py-5 text-white flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p className="text-base font-bold flex items-center gap-2">
                            <BookOpen className="h-5 w-5" />
                            Alur Kerja Anda sebagai {config.roleTitle}
                        </p>
                        <p className="mt-0.5 text-xs text-emerald-100">
                            Panduan ini disesuaikan khusus dengan hak akses dan fitur pada akun Anda.
                        </p>
                    </div>
                    <Badge variant="sage">{config.roleTitle}</Badge>
                </div>
                <CardContent className="p-5">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        {config.flowSteps.map((item) => (
                            <div
                                key={item.step}
                                className="rounded-2xl border border-[#144D29]/10 bg-[#F8FBF9] p-3.5"
                            >
                                <p className="text-xs font-bold text-[#144D29]">{item.step}</p>
                                <p className="mt-1 text-[11px] text-[#526058] leading-relaxed">
                                    {item.desc}
                                </p>
                            </div>
                        ))}
                    </div>
                </CardContent>
            </Card>

            {/* Tutorial Langkah demi Langkah Khusus Role Ini */}
            <Card className="mb-6">
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <ShieldCheck className="h-4 w-4 text-[#144D29]" />
                        Langkah Penggunaan Fitur Utama Anda
                    </CardTitle>
                    <CardDescription>
                        Ikuti langkah-langkah berikut untuk memaksimalkan ruang kerja Anda.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-3">
                    {config.tutorials.map((step) => (
                        <div
                            key={step.title}
                            className="flex flex-wrap items-start justify-between gap-3 rounded-2xl border border-gray-100 bg-white p-4 shadow-xs"
                        >
                            <div className="min-w-0 flex-1 space-y-1">
                                <p className="text-sm font-semibold text-gray-900 flex items-center gap-2">
                                    <CheckCircle2 className="h-4 w-4 shrink-0 text-[#144D29]" />
                                    {step.title}
                                </p>
                                <p className="text-xs text-[#526058] leading-relaxed pl-6">
                                    {step.description}
                                </p>
                            </div>
                            <Link
                                href={step.menuPath}
                                className="inline-flex items-center gap-1 rounded-full bg-[#E9F5EE] px-3.5 py-1.5 text-xs font-semibold text-[#144D29] hover:bg-[#144D29] hover:text-white transition-colors shrink-0"
                            >
                                {step.menuLabel}
                                <ArrowRight className="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    ))}
                </CardContent>
            </Card>

            {/* Tutorial Fitur Pribadi & Virtual Asisten */}
            <div className="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
                {personalTools.map((tut) => {
                    const Icon = tut.icon;
                    return (
                        <Card key={tut.title}>
                            <CardHeader className="pb-2">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Icon className="h-4 w-4 text-[#144D29]" />
                                    {tut.title}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2.5 text-xs">
                                <ol className="list-decimal space-y-1.5 pl-4 text-gray-700 leading-relaxed">
                                    {tut.steps.map((s) => (
                                        <li key={s}>{s}</li>
                                    ))}
                                </ol>
                                <div className="pt-1">
                                    <Link
                                        href={tut.path}
                                        className="inline-flex items-center gap-1 font-semibold text-[#144D29] hover:underline"
                                    >
                                        Buka fitur ini
                                        <ArrowRight className="h-3.5 w-3.5" />
                                    </Link>
                                </div>
                            </CardContent>
                        </Card>
                    );
                })}
            </div>

            {/* FAQ Khusus Role */}
            <Card>
                <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-3">
                    <div>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <HelpCircle className="h-4 w-4 text-[#144D29]" />
                            Pertanyaan Umum (FAQ)
                        </CardTitle>
                        <CardDescription>
                            Jawaban cepat seputar fitur pada akun {config.roleTitle}.
                        </CardDescription>
                    </div>
                    <div className="relative w-full sm:w-64">
                        <Search className="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-gray-400" />
                        <Input
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            placeholder="Cari pertanyaan..."
                            className="pl-10 h-10"
                        />
                    </div>
                </CardHeader>
                <CardContent className="space-y-3">
                    {filteredFaqs.length === 0 ? (
                        <p className="text-xs text-[#526058]">
                            Tidak ada pertanyaan yang cocok dengan pencarian Anda.
                        </p>
                    ) : (
                        filteredFaqs.map((faq) => (
                            <div
                                key={faq.q}
                                className="rounded-2xl border border-gray-100 bg-[#F8FBF9] p-4 space-y-1 text-xs"
                            >
                                <p className="font-semibold text-[#144D29] flex items-center gap-1.5">
                                    <Compass className="h-3.5 w-3.5 shrink-0" />
                                    {faq.q}
                                </p>
                                <p className="text-gray-700 leading-relaxed pl-5">{faq.a}</p>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>
        </AppLayout>
    );
}
