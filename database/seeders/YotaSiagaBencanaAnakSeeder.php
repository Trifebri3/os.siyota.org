<?php

namespace Database\Seeders;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Calendar\Models\Event;
use App\Domains\Calendar\Models\EventParticipant;
use App\Domains\Finance\Models\ProgramBudget;
use App\Domains\Finance\Models\ProjectBudget;
use App\Domains\Geospatial\Models\ImplementationSite;
use App\Domains\Governance\Models\AdvisorInstruction;
use App\Domains\Impact\Models\ImpactStory;
use App\Domains\Organization\Models\AgreementAcceptance;
use App\Domains\Organization\Models\MembershipAgreement;
use App\Domains\Organization\Models\Organization;
use App\Domains\Organization\Models\OrganizationMember;
use App\Domains\Program\Actions\CreateProgramAction;
use App\Domains\Program\Models\Program;
use App\Domains\Program\Models\ProgramMember;
use App\Domains\Project\Actions\CreateProjectAction;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Models\ProjectMember;
use App\Domains\Project\Models\ProjectPhase;
use App\Domains\Project\Models\ProjectRisk;
use App\Domains\Task\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class YotaSiagaBencanaAnakSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pastikan organisasi utama adalah YOTA Adiwidya Center (Yayasan Yota Wujudkan Asa)
        $org = Organization::query()->first();
        if (! $org) {
            $this->call([
                RolesAndPermissionsSeeder::class,
                OrganizationSeeder::class,
            ]);
            $org = Organization::query()->firstOrFail();
        }

        $org->update([
            'name' => 'YOTA Adiwidya Center',
            'legal_name' => 'Yayasan Yota Wujudkan Asa',
            'email' => 'contact@siyota.or.id',
        ]);

        $agreement = MembershipAgreement::where('organization_id', $org->id)
            ->where('is_active', true)
            ->first();

        // 2. Buat 6 Akun Tim Inti + Super Admin sesuai struktur HCCD Express 20
        $teamSpecs = [
            'admin' => [
                'name' => 'Admin YOTA',
                'email' => 'hello@siyota.or.id',
                'yota_id' => 'YT-000000',
                'password' => '12344321',
                'member_code' => 'YOTA-ADMIN-01',
                'job_title' => 'Super Administrator YOTA OS',
                'roles' => [RoleName::SuperAdmin->value],
                'project_role' => 'admin',
            ],
            'tri' => [
                'name' => 'Tri Febriansyah',
                'email' => 'trifebriansah321@gmail.com',
                'yota_id' => 'YT-000001',
                'password' => '12344321',
                'member_code' => 'YOTA-YSBA-01',
                'job_title' => 'Project Advisor · Ketua Tim YSBA',
                'roles' => [RoleName::ProjectAdvisor->value],
                'project_role' => 'project_advisor',
            ],
            'eva' => [
                'name' => 'Eva Salsabila',
                'email' => 'eva.salsabila@siyota.or.id',
                'yota_id' => 'YT-000101',
                'member_code' => 'YOTA-YSBA-02',
                'job_title' => 'Project Officer · Bidang 1: Project Management',
                'roles' => [RoleName::ProjectOfficer->value],
                'project_role' => 'project_officer',
            ],
            'nasya' => [
                'name' => 'Nasya Aulia Rahma',
                'email' => 'nasya.aulia@siyota.or.id',
                'yota_id' => 'YT-000102',
                'member_code' => 'YOTA-YSBA-03',
                'job_title' => 'Program Leader · Bidang 2: Education & Learning Development',
                'roles' => [RoleName::ProgramLeader->value],
                'project_role' => 'program_leader',
            ],
            'shandy' => [
                'name' => 'Shandy M Yusuf',
                'email' => 'shandy.yusuf@siyota.or.id',
                'yota_id' => 'YT-000103',
                'member_code' => 'YOTA-YSBA-04',
                'job_title' => 'Program Leader · Bidang 3: Technology & Product Development',
                'roles' => [RoleName::ProgramLeader->value],
                'project_role' => 'program_leader',
            ],
            'rifki' => [
                'name' => 'Rifki Ilhami Fauzi',
                'email' => 'rifki.ilhami@siyota.or.id',
                'yota_id' => 'YT-000104',
                'member_code' => 'YOTA-YSBA-05',
                'job_title' => 'Program Leader · Bidang 4: Community Engagement & Field Implementation',
                'roles' => [RoleName::ProgramLeader->value],
                'project_role' => 'program_leader',
            ],
        ];

        $users = [];
        foreach ($teamSpecs as $key => $spec) {
            $user = User::updateOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'yota_id' => $spec['yota_id'],
                    'password' => Hash::make($spec['password'] ?? 'YotaOs#2026'),
                    'qr_token' => User::where('email', $spec['email'])->value('qr_token')
                        ?? hash('sha256', Str::uuid()->toString().$spec['email']),
                    'membership_status' => MembershipStatus::Active,
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles($spec['roles']);

            OrganizationMember::firstOrCreate(
                ['organization_id' => $org->id, 'user_id' => $user->id],
                [
                    'member_code' => $spec['member_code'],
                    'job_title' => $spec['job_title'],
                    'status' => MembershipStatus::Active,
                    'joined_at' => '2026-12-26',
                ]
            );

            if ($agreement) {
                AgreementAcceptance::firstOrCreate(
                    ['membership_agreement_id' => $agreement->id, 'user_id' => $user->id],
                    [
                        'ip_address' => '127.0.0.1',
                        'user_agent' => 'YotaSiagaBencanaAnakSeeder',
                        'accepted_at' => now(),
                    ]
                );
            }

            $users[$key] = $user;
        }

        // 3. Buat Proyek Utama: PRJ-YSBA-2026 — YOTA Siaga Bencana Anak (HCCD Express 20)
        $project = Project::where('code', 'PRJ-YSBA-2026')->first();

        if (! $project) {
            $project = app(CreateProjectAction::class)->execute($users['eva'], $org, [
                'code' => 'PRJ-YSBA-2026',
                'name' => 'YOTA Siaga Bencana Anak (Strategi HCCD Express 20)',
                'description' => 'Program akselerasi 20 hari berbasis Human-Centered Community Development (HCCD Express 20) untuk membekali anak SD, guru, dan warga kawasan rawan banjir Baleendah–Mekarsari (Kab. Bandung) melalui edukasi mitigasi banjir, Robot Edukasi offline, Kotak Siaga Sekolah, Platform Digital, dan Early Warning System (EWS) banjir.',
                'background' => 'Pelaksana: Tim YOTA Siaga Bencana Anak (PFmuda 2026 — Pertamina Foundation). Sekolah Jawa Barat baru masuk 11 Januari 2027 sehingga hanya tersedia 8 hari sekolah efektif menuju target akhir 20 Januari 2027. Prinsip HCCD: setiap kegiatan harus mengurangi beban guru, anak, dan warga — bukan menambah pekerjaan mereka.',
                'objectives' => 'Mewujudkan 3 sekolah pilot siaga banjir (SD Baleendah, Andir, Wargamekar), membekali ±480 siswa (6 sesi) & 20 guru, melaksanakan 3 simulasi evakuasi aman, menghadirkan 1 Robot Edukasi offline, 3 Kotak Siaga Sekolah, 1 Platform Digital, 1 Modul Mitigasi Banjir, serta 1 unit EWS banjir Kampung Mekarsari dengan operator lokal terlatih.',
                'expected_outputs' => '3 SD pilot, ±480 siswa (6 sesi), 20 guru terbekali (≥6 guru mengajar mandiri), 3 simulasi evakuasi (100% siswa ke titik kumpul), 1 Robot Edukasi offline, 1 EWS banjir Mekarsari (akurasi ≤3 cm, tahan 2 hari tanpa matahari), 3 Kotak Siaga Sekolah, 1 Platform Digital, 1 Modul Mitigasi Banjir, 4 Berita Acara Serah Terima, 8 konten publikasi, & Laporan Akhir (SROI terkoreksi 1,21 / dampak Rp85.005.000).',
                'expected_outcomes' => '≥70% siswa mampu menyebutkan 3 langkah evakuasi aman, kenaikan skor kuis ≥20 poin, ≥80% guru menilai materi mudah dipakai, ≥2 operator lokal mampu menguji dan mengoperasikan EWS, serta terbentuk komitmen perawatan lokal berkelanjutan.',
                'expected_impact' => 'Kesiapsiagaan anak, guru, dan warga kawasan cekungan banjir Kabupaten Bandung meningkat terukur tanpa menambah beban administrasi sekolah maupun warga.',
                'start_date' => '2026-12-26',
                'end_date' => '2027-01-20',
                'status' => 'active',
                'project_officer_id' => $users['eva']->id,
                'board_supervisor_id' => $users['tri']->id,
                'total_budget' => 38500000,
                'target_beneficiaries' => 500,
                'carbon_baseline_kg' => 0,
            ]);
        }

        $project->update([
            'redeem_code' => 'YOTA-YSBA26',
            'publication_status' => 'published',
            'is_open_for_members' => true,
            'published_at' => $project->published_at ?? now(),
        ]);

        foreach ($teamSpecs as $key => $spec) {
            ProjectMember::updateOrCreate(
                ['project_id' => $project->id, 'user_id' => $users[$key]->id],
                ['role_in_project' => $spec['project_role']]
            );
        }

        // Hubungkan Project Advisor (Tri Febriansyah) ke Action Center Proyek YSBA
        AdvisorInstruction::updateOrCreate(
            [
                'project_id' => $project->id,
                'advisor_id' => $users['tri']->id,
                'title' => 'Pengesahan 9 Keputusan Prasyarat & Kawal 4 Gerbang HCCD Express 20',
            ],
            [
                'project_officer_id' => $users['eva']->id,
                'type' => 'instruction',
                'recommendation_code' => 'continue',
                'description' => 'Pastikan 9 keputusan prasyarat selesai disahkan pada rapat kunci 27 Des (termasuk status dana termin 1/talangan & batas 3 SD pilot) dan seluruh bidang melapor ke Eva sebelum diteruskan ke Ketua Tim/Advisor di 4 Gerbang Keputusan (3, 12, 17, 20 Jan).',
                'expected_output' => 'Notulen 9 keputusan prasyarat & laporan 4 gerbang keputusan tepat waktu',
                'priority' => 'critical',
                'deadline' => '2026-12-27 20:00:00',
                'status' => 'open',
            ]
        );

        // 4. 7 Tahap HCCD (Tahap 0 s/d Tahap 6)
        $phases = [
            ['sort_order' => 1, 'name' => 'Tahap 0 · Persiapan', 'start_date' => '2026-12-26', 'end_date' => '2026-12-31', 'status' => 'active', 'description' => 'Mengesahkan 9 keputusan prasyarat, mengirim surat audiensi & izin sekolah, mengunci spesifikasi, dan membeli komponen. Lanjut jika dana dan 3 calon sekolah jelas.'],
            ['sort_order' => 2, 'name' => 'Tahap 1 · Discovery', 'start_date' => '2027-01-01', 'end_date' => '2027-01-02', 'status' => 'pending', 'description' => 'Mengobrol dengan warga, guru, orang tua, dan anak (min. 15 orang dari 4 kelompok) serta survei titik EWS Kampung Mekarsari.'],
            ['sort_order' => 3, 'name' => 'Tahap 2 · Prioritization (Gerbang 1)', 'start_date' => '2027-01-03', 'end_date' => '2027-01-03', 'status' => 'pending', 'description' => 'Memilih paling banyak 3 beban prioritas yang akan dikurangi. Gerbang 1: Ketua Tim menyetujui rumusan masalah prioritas.'],
            ['sort_order' => 4, 'name' => 'Tahap 3 · Design', 'start_date' => '2027-01-04', 'end_date' => '2027-01-05', 'status' => 'pending', 'description' => 'Menyederhanakan modul, 4 pos belajar, alat, dan panduan guru agar muat 1 halaman & persiapan guru ≤15 menit per sesi.'],
            ['sort_order' => 5, 'name' => 'Tahap 4 · Small-scale Test (Gerbang 2)', 'start_date' => '2027-01-06', 'end_date' => '2027-01-12', 'status' => 'pending', 'description' => 'Uji robot & modul pada ±10 anak, uji bengkel EWS (selisih ≤3 cm, tahan 2 hari tanpa matahari), pembekalan 20 guru (11 Jan), dan sesi siswa pertama. Gerbang 2: EWS lulus uji bengkel & sesi pertama aman.'],
            ['sort_order' => 6, 'name' => 'Tahap 5 · Community Validation (Gerbang 3)', 'start_date' => '2027-01-13', 'end_date' => '2027-01-16', 'status' => 'pending', 'description' => 'Menjalankan 5 sesi siswa berikutnya, memasang & uji lokasi EWS, mengumpulkan masukan harian guru & warga. Gerbang 3 (17 Jan): jalur evakuasi disetujui sekolah & keputusan mode sirene EWS.'],
            ['sort_order' => 7, 'name' => 'Tahap 6 · Institutionalization (Gerbang 4)', 'start_date' => '2027-01-17', 'end_date' => '2027-01-20', 'status' => 'pending', 'description' => '3 simulasi evakuasi (18–19 Jan), observasi ≥6 guru mengajar mandiri, dan penandatanganan 4 berita acara serah terima + laporan akhir (20 Jan).'],
        ];

        foreach ($phases as $phase) {
            ProjectPhase::updateOrCreate(
                ['project_id' => $project->id, 'name' => $phase['name']],
                $phase
            );
        }

        // 5. 4 Program / Bidang + Pemetaan Leader & Anggaran (Total Rp38.500.000)
        $programSpecs = [
            'pm' => [
                'code' => 'YSBA-01',
                'name' => 'Bidang 1: Project Management & Tata Kelola',
                'leader' => 'eva',
                'budget' => 750000,
                'description' => 'Menjaga waktu, tata kelola anggaran, keputusan prasyarat (9/9), 4 gerbang keputusan, serah terima antarbidang, 4 berita acara, dan laporan akhir PFmuda 2026.',
                'objectives' => 'Keputusan prasyarat disahkan 9/9 pada 31 Des, tugas tepat waktu ≥90%, hambatan dijawab ≤24 jam, nota tercatat 100% dalam 1 hari, laporan akhir selesai 20 Jan.',
                'targets_summary' => '4 berita acara serah terima, 1 laporan akhir terverifikasi, koreksi SROI menjadi 1,21.',
                'budgets' => [
                    ['category' => 'Operasional PM', 'line_item' => 'ATK & kebutuhan koordinasi harian', 'amount' => 300000],
                    ['category' => 'Dokumentasi', 'line_item' => 'Cetak laporan akhir & berita acara serah terima', 'amount' => 200000],
                    ['category' => 'Perlengkapan Tim', 'line_item' => 'Kit tim pelaksana', 'amount' => 250000],
                ],
            ],
            'edu' => [
                'code' => 'YSBA-02',
                'name' => 'Bidang 2: Education & Learning Development',
                'leader' => 'nasya',
                'budget' => 7700000,
                'description' => 'Menyusun modul mitigasi banjir, panduan guru 1 halaman, naskah robot edukasi, kuis awal-akhir, membekali 20 guru, memimpin 6 sesi ±480 siswa, serta mengamati ≥6 guru mengajar mandiri.',
                'objectives' => 'Modul & kuis siap 8 Jan, 6 sesi ±480 siswa, kuis terisi ≥90%, ≥70% siswa sebut 3 langkah evakuasi, kenaikan skor ≥20 poin, ≥6 guru mengajar mandiri, ≥80% guru nilai mudah dipakai.',
                'targets_summary' => '1 modul mitigasi banjir, 20 guru terbekali, ±480 siswa (6 sesi), laporan evaluasi belajar.',
                'budgets' => [
                    ['category' => 'Pelatihan Siswa', 'line_item' => 'Pelatihan 480 siswa dalam 6 sesi (4 pos belajar & lembar kuis)', 'amount' => 4500000],
                    ['category' => 'Pelatihan Guru', 'line_item' => 'Pembekalan 20 guru (2,5 jam praktik langsung)', 'amount' => 3200000],
                ],
            ],
            'tech' => [
                'code' => 'YSBA-03',
                'name' => 'Bidang 3: Technology & Product Development',
                'leader' => 'shandy',
                'budget' => 22700000,
                'description' => 'Menghasilkan 4 produk teknologi siap pakai guru & warga tanpa internet: 1 Robot Edukasi offline, 1 Platform Digital, 3 Kotak Siaga Sekolah, dan 1 unit EWS Banjir Kampung Mekarsari lulus uji bengkel & lokasi.',
                'objectives' => 'Robot dipakai guru offline (11 Jan), Platform & 3 Kotak Siaga siap (10 Jan), EWS lulus uji bengkel selisih ≤3 cm & tahan 2 hari tanpa matahari (12 Jan), uji lokasi & paket serah terima (17–19 Jan).',
                'targets_summary' => '1 Robot Edukasi, 1 Platform Digital, 3 Kotak Siaga Sekolah, 1 EWS Banjir Mekarsari + panduan bergambar.',
                'budgets' => [
                    ['category' => 'Hardware EWS', 'line_item' => 'Komponen, sensor cadangan, box kedap air, panel surya & sirene EWS', 'amount' => 6000000],
                    ['category' => 'Kotak Siaga', 'line_item' => '3 unit Kotak Siaga Sekolah lengkap (penakar hujan, sensor level, P3K)', 'amount' => 4500000],
                    ['category' => 'Robot Edukasi', 'line_item' => '1 unit Robot Edukasi offline (bodi cetak, speaker, daya, tablet)', 'amount' => 5000000],
                    ['category' => 'Platform & Kit', 'line_item' => 'Paket platform digital, cetak modul, dan kit edukasi (disepakati Shandy & Nasya)', 'amount' => 6000000],
                    ['category' => 'Logistik Pengadaan', 'line_item' => 'Ongkos kirim percepatan komponen pemasok', 'amount' => 1200000],
                ],
            ],
            'comm' => [
                'code' => 'YSBA-04',
                'name' => 'Bidang 4: Community Engagement & Field Implementation',
                'leader' => 'rifki',
                'budget' => 7350000,
                'description' => 'Membangun kepercayaan & izin 3 sekolah pilot (Baleendah, Andir, Wargamekar), 5 audiensi instansi, rekrutmen 6 relawan, izin lahan & sosialisasi EWS Mekarsari, 3 simulasi evakuasi, dan 8 konten publikasi.',
                'objectives' => '3 sekolah pilot setuju tertulis (8 Jan), 5 audiensi bernotulen, 100% izin orang tua terkumpul, 3 simulasi tanpa cedera, ≥2 operator lokal EWS, 8 konten terbit (28 Des–20 Jan).',
                'targets_summary' => '3 SD pilot, 5 audiensi instansi, 6 relawan, 3 simulasi evakuasi, ≥2 operator lokal EWS, 8 konten publikasi.',
                'budgets' => [
                    ['category' => 'Simulasi Evakuasi', 'line_item' => 'Pelaksanaan 3 simulasi evakuasi (Baleendah, Andir, Wargamekar)', 'amount' => 1750000],
                    ['category' => 'Distribusi', 'line_item' => 'Distribusi 3 Kotak Siaga, alat robot, dan logistik lapangan', 'amount' => 1800000],
                    ['category' => 'Konsumsi', 'line_item' => 'Konsumsi prioritas 200 orang (guru, relawan, pertemuan warga)', 'amount' => 2000000],
                    ['category' => 'Operasional Lapangan', 'line_item' => 'Transportasi survei, audiensi, dan koordinasi RT/RW', 'amount' => 600000],
                    ['category' => 'Publikasi', 'line_item' => 'Produksi & publikasi 8 konten edukasi dan dokumentasi', 'amount' => 1200000],
                ],
            ],
        ];

        $programs = [];
        foreach ($programSpecs as $key => $spec) {
            $leaderUser = $users[$spec['leader']];
            $prog = Program::where('project_id', $project->id)->where('code', $spec['code'])->first();

            if (! $prog) {
                $prog = app(CreateProgramAction::class)->execute($users['eva'], $project, [
                    'code' => $spec['code'],
                    'name' => $spec['name'],
                    'description' => $spec['description'],
                    'objectives' => $spec['objectives'],
                    'targets_summary' => $spec['targets_summary'],
                    'program_leader_id' => $leaderUser->id,
                    'start_date' => '2026-12-26',
                    'end_date' => '2027-01-20',
                    'budget_allocation' => $spec['budget'],
                    'progress_percent' => 0,
                    'status' => 'active',
                ]);
            }

            $prog->update(['publication_status' => 'published']);
            $programs[$key] = $prog;

            ProgramMember::firstOrCreate(
                ['program_id' => $prog->id, 'user_id' => $leaderUser->id],
                ['role_in_program' => 'program_leader']
            );
            ProgramMember::firstOrCreate(
                ['program_id' => $prog->id, 'user_id' => $users['eva']->id],
                ['role_in_program' => 'project_officer']
            );
            ProgramMember::firstOrCreate(
                ['program_id' => $prog->id, 'user_id' => $users['tri']->id],
                ['role_in_program' => 'advisor']
            );

            // Seed RAB ke project_budgets & program_budgets
            foreach ($spec['budgets'] as $b) {
                $projBudget = ProjectBudget::firstOrCreate(
                    [
                        'project_id' => $project->id,
                        'category' => $b['category'],
                        'line_item' => $b['line_item'],
                    ],
                    [
                        'fiscal_period' => '2026-2027',
                        'planned_amount' => $b['amount'],
                        'approved_amount' => $b['amount'],
                        'status' => 'approved',
                        'approved_by' => $users['tri']->id,
                    ]
                );

                ProgramBudget::firstOrCreate(
                    [
                        'program_id' => $prog->id,
                        'line_item' => $b['line_item'],
                    ],
                    [
                        'project_budget_id' => $projBudget->id,
                        'category' => $b['category'],
                        'planned_amount' => $b['amount'],
                        'approved_amount' => $b['amount'],
                        'status' => 'approved',
                    ]
                );
            }
        }

        // 6. PECAHAN TUGAS KECIL (MICRO-TASKS) PER BIDANG & PIC (108 Micro-Tasks!)
        // Format: [programKey, assigneeKey, reviewerKey, title, deadline, priority, expected_output, description]
        $microTasks = [
            // =========================================================================
            // BIDANG 1: PROJECT MANAGEMENT (EVA SALSABILA & TRI FEBRIANSYAH) — E1..E10
            // =========================================================================
            ['pm', 'eva', 'tri', '[E1.1] Siapkan agenda & draf 9 keputusan prasyarat rapat kunci', '2026-12-26 18:00:00', 'critical', 'Lembar agenda 9 poin keputusan siap dibahas', 'Menyusun daftar 9 hal belum seragam di proposal, TOR, dan notulen (dana, percepatan, 3 SD, audiensi, alur lapor, tim, kemah, portable EWS, koreksi SROI).'],
            ['pm', 'eva', 'tri', '[E1.2] Pimpin rapat kunci 27 Des & catat 9 keputusan resmi', '2026-12-27 17:00:00', 'critical', 'Notulen rapat kunci disahkan Ketua Tim (Tri Febriansyah)', 'Memastikan kesepakatan alur pelaporan semua bidang ke Eva lalu ke Tri Febriansyah, serta keputusan kemah tidak dikerjakan sampai 20 Jan.'],
            ['pm', 'tri', 'tri', '[E1.3] Pengesahan Ketua Tim atas 9 keputusan prasyarat & batas talangan', '2026-12-27 20:00:00', 'critical', 'Tanda tangan/persetujuan tertulis Ketua Tim', 'Mengesahkan 9 keputusan kunci agar pembelian komponen bisa dimulai 28 Desember.'],

            ['pm', 'eva', 'tri', '[E2.1] Cek status pencairan dana termin 1 PFmuda 2026', '2026-12-27 14:00:00', 'critical', 'Konfirmasi status pencairan dana termin 1', 'Verifikasi ke bendahara/Pertamina Foundation apakah dana sudah masuk sebelum belanja komponen 28 Desember.'],
            ['pm', 'eva', 'tri', '[E2.2] Tetapkan mekanisme & batas plafon dana talangan tertulis', '2026-12-27 19:00:00', 'critical', 'Konfirmasi tertulis penanggung jawab & batas nominal talangan', 'Jika termin 1 belum cair pada 27 Des, kunci siapa yang menalangi komponen berwaktu kirim lama dan batas maksimalnya.'],

            ['pm', 'eva', 'tri', '[E3.1] Susun surat/email permohonan percepatan jadwal ke Pertamina Foundation', '2026-12-28 11:00:00', 'high', 'Draf surat percepatan jadwal & penyelarasan tim', 'Menyelaraskan perbedaan durasi 6 bulan/12 bulan/Feb–Jul menjadi akselerasi HCCD Express 20 berakhir 20 Januari 2027.'],
            ['pm', 'eva', 'tri', '[E3.2] Kirim permohonan percepatan & simpan bukti kirim ke PFmuda', '2026-12-28 16:00:00', 'high', 'Surat/email resmi terkirim & tercatat di folder administrasi', 'Meminta persetujuan tertulis Pertamina Foundation atas jadwal percepatan dan susunan tim resmi.'],

            ['pm', 'eva', 'tri', '[E4.1] Siapkan satu papan kerja & satu folder bersama lintas 4 bidang', '2026-12-28 13:00:00', 'high', 'Satu tautan papan kerja & folder terstruktur untuk seluruh tim', 'Menerapkan batas beban tim pelaksana: 1 papan kerja, 1 folder, kabar harian 4 baris ≤10 menit/hari.'],
            ['pm', 'eva', 'tri', '[E4.2] Buat template rekap nota harian & SOP pencatatan 1x24 jam', '2026-12-28 17:00:00', 'high', 'Sheet rekap nota & bukti bayar aktif', 'Target KPI PM: 100% nota tercatat dalam 1 hari, total realisasi ≤Rp38.500.000.'],

            ['pm', 'eva', 'tri', '[E5.1] Finalisasi redaksi 5 surat audiensi instansi bersama Rifki', '2026-12-28 12:00:00', 'high', '5 file surat resmi (BPBD, BBWS Citarum, Disdik, BRIN, DLH)', 'Dahulukan BPBD Kab. Bandung, BBWS Citarum, dan Dinas Pendidikan untuk jadwal 4–8 Januari.'],
            ['pm', 'eva', 'tri', '[E5.2] Nomor surat, tanda tangan Ketua Tim & serahkan ke Rifki untuk pengiriman', '2026-12-28 15:00:00', 'high', '5 surat bertanda tangan siap kirim hari ini', 'Koordinasi cepat agar audiensi maju ke 4–8 Jan sebelum keputusan teknis dibutuhkan.'],

            ['pm', 'eva', 'tri', '[E6.1] Koreksi perhitungan SROI pada dokumen resmi proposal', '2026-12-31 12:00:00', 'high', 'Tabel SROI terkoreksi (EWS Rp23.625.000, total dampak Rp85.005.000, SROI 1,21)', 'Memperbaiki kekeliruan perkalian dampak EWS Rp2.362.500 menjadi Rp23.625.000 (rasio bruto 2,21:1).'],
            ['pm', 'eva', 'tri', '[E6.2] Samakan susunan tim resmi (Eva = PO, Nasya = Edukasi) di dokumen PF', '2026-12-31 16:00:00', 'high', 'Proposal & dokumen tim resmi terkoreksi & sinkron', 'Menyamakan perbedaan penempatan Eva & Nasya antara proposal lama dan notulen Rapat 1.'],

            ['pm', 'eva', 'tri', '[E7.1] Rekap hasil obrolan Discovery (1–2 Jan) dari 4 kelompok sasaran', '2027-01-02 20:00:00', 'high', 'Ringkasan peta beban lapangan (≥15 orang didengar)', 'Menggabungkan catatan obrolan warga, guru, orang tua, dan anak sebelum Gerbang 1.'],
            ['pm', 'eva', 'tri', '[E7.2] Pimpin rapat Gerbang 1 & tetapkan maks. 3 masalah prioritas', '2027-01-03 17:00:00', 'critical', 'Keputusan Gerbang 1 disetujui Ketua Tim', 'Syarat masuk Tahap 3 Design: maksimal 3 beban prioritas yang akan dikurangi disepakati.'],

            ['pm', 'eva', 'tri', '[E8.1] Pimpin rapat Gerbang 2 (12 Jan): evaluasi uji bengkel EWS & sesi 1', '2027-01-12 19:00:00', 'critical', 'Keputusan Gerbang 2 (lanjut, perbaiki, atau tunda)', 'Memastikan EWS lulus uji bengkel (selisih ≤3 cm, tahan 2 hari) & sesi 1 SD Baleendah aman.'],
            ['pm', 'eva', 'tri', '[E8.2] Pimpin rapat Gerbang 3 (17 Jan): validasi jalur evakuasi & mode sirene', '2027-01-17 19:00:00', 'critical', 'Keputusan Gerbang 3: jalur evakuasi disetujui & status sirene EWS', 'Sirene hanya aktif jika 5 syarat terpenuhi; jika kurang satu saja, EWS masuk mode pantau.'],

            ['pm', 'eva', 'tri', '[E9.1] Susun draf 4 Berita Acara Serah Terima (3 SD & 1 warga Mekarsari)', '2027-01-15 15:00:00', 'high', '4 dokumen BA Serah Terima & komitmen perawatan lokal', 'Mencantumkan daftar alat, jadwal cek bulanan Kotak Siaga, dan jadwal uji mingguan EWS.'],
            ['pm', 'eva', 'tri', '[E9.2] Review & cetak 4 Berita Acara siap tanda tangan serah terima', '2027-01-16 17:00:00', 'medium', '4 berkas BA cetak lengkap bermaterai/siap tanda tangan', 'Diserahkan ke Rifki & Shandy untuk penandatanganan 19–20 Januari.'],

            ['pm', 'eva', 'tri', '[E10.1] Kumpulkan seluruh data KPI, dokumentasi & nota dari semua bidang (19 Jan)', '2027-01-19 19:00:00', 'critical', 'Paket data KPI, foto berizin, & 100% nota terkumpul', 'Serah terima wajib antarbidang ke Eva batas 19 Januari.'],
            ['pm', 'eva', 'tri', '[E10.2] Susun Laporan Akhir HCCD Express 20 & rekap realisasi biaya ≤Rp38,5 jt', '2027-01-20 15:00:00', 'critical', 'Laporan akhir final + rekap nota 100%', 'Hanya melaporkan hasil yang benar-benar terukur dalam 8 hari sekolah.'],
            ['pm', 'eva', 'tri', '[E10.3] Pimpin Gerbang 4 & finalisasi arsip serah terima 4 Berita Acara', '2027-01-20 18:00:00', 'critical', 'Gerbang 4 selesai & seluruh berkas terarsip rapi', 'Menandai selesainya target akhir 20 Januari 2027 + jadwalkan pemantauan 20 Februari.'],

            // =========================================================================
            // BIDANG 2: EDUCATION & LEARNING DEVELOPMENT (NASYA AULIA RAHMA) — N1..N14
            // =========================================================================
            ['edu', 'nasya', 'eva', '[N1.1] Susun panduan obrolan lapangan 5 pertanyaan HCCD (1 lembar)', '2026-12-29 17:00:00', 'high', '1 lembar panduan obrolan ramah anak/guru/warga', 'Memuat 5 pertanyaan kunci HCCD; anak hanya diajak mengobrol bersama orang tua/guru.'],
            ['edu', 'nasya', 'eva', '[N1.2] Buat 5 soal kuis awal–akhir skala 100 (durasi ≤10 menit)', '2026-12-30 17:00:00', 'high', '1 lembar soal kuis awal & akhir pakai kode siswa (tanpa nama)', 'Mengukur pemahaman 3 langkah evakuasi & kenaikan skor ≥20 poin.'],

            ['edu', 'nasya', 'eva', '[N2.1] Tetapkan tujuan belajar & alur 4 pos belajar (90 menit)', '2026-12-29 17:00:00', 'high', 'Kerangka tujuan belajar & struktur 4 pos praktik', 'Pos 1 Robot YOTA, Pos 2 Kotak Siaga, Pos 3 Tas Siaga, Pos 4 Jalur Aman.'],
            ['edu', 'nasya', 'eva', '[N2.2] Finalisasi kerangka Modul Mitigasi Banjir Anak', '2026-12-30 17:00:00', 'high', 'Dokumen kerangka modul disetujui untuk penulisan', 'Menyelaraskan isi modul agar bebas ceramah panjang dan siap cetak bersama porsi anggaran Shandy.'],

            ['edu', 'nasya', 'eva', '[N3.1] Tulis naskah dialog Robot YOTA (penyebab banjir, tanda bahaya, langkah selamat)', '2026-12-31 12:00:00', 'critical', 'Naskah suara robot bagian materi & jalur evakuasi', 'Bahasa ramah anak kelas 4–6 SD, durasi ringkas untuk pos 15 menit.'],
            ['edu', 'nasya', 'eva', '[N3.2] Tulis naskah kuis interaktif robot & serahkan ke Shandy (serah terima 31 Des)', '2026-12-31 17:00:00', 'critical', 'Naskah robot & soal kuis diterima Shandy tepat 31 Des', 'Serah terima antarbidang kritis: Nasya → Shandy batas 31 Desember.'],

            ['edu', 'nasya', 'eva', '[N4.1] Ikuti obrolan lapangan bersama anak & orang tua (1 Jan)', '2027-01-01 17:00:00', 'high', 'Catatan suara & beban nyata anak/orang tua', 'Menguji dugaan beban awal: rasa takut/bingung saat banjir dan izin orang tua Rp0.'],
            ['edu', 'nasya', 'eva', '[N4.2] Olah hasil obrolan menjadi dokumen Assessment Singkat (2 halaman)', '2027-01-03 14:00:00', 'high', 'Dokumen assessment 2 halaman siap untuk Gerbang 1', 'Menjadi masukan utama rapat Gerbang 1 pada 3 Januari.'],

            ['edu', 'nasya', 'eva', '[N5.1] Tulis draf lengkap Modul Mitigasi Banjir & Lembar Kegiatan Siswa', '2027-01-05 18:00:00', 'high', 'Draf modul & lembar kegiatan versi uji', 'Termasuk lembar pencatatan hujan/tinggi air kelas (target ≥3 hari catatan/sekolah).'],
            ['edu', 'nasya', 'eva', '[N5.2] Susun Panduan Guru 1 Halaman (persiapan guru ≤15 menit/sesi)', '2027-01-06 16:00:00', 'critical', 'Panduan guru 1 halaman siap uji (syarat Tahap 3 Design)', 'Memastikan guru bisa mengajar mandiri tanpa laporan tambahan.'],

            ['edu', 'nasya', 'eva', '[N6.1] Kirim draf isi keselamatan & langkah evakuasi ke BPBD Kab. Bandung', '2027-01-04 15:00:00', 'high', 'Draf materi diperiksa saat audiensi BPBD 4 Jan', 'Memastikan tidak ada kesalahan prosedur keselamatan anak saat banjir.'],
            ['edu', 'nasya', 'eva', '[N6.2] Integrasikan catatan perbaikan teknis keselamatan dari BPBD', '2027-01-07 15:00:00', 'high', 'Daftar revisi keselamatan selesai diterapkan', 'Menjamin fakta keselamatan tervalidasi sebelum cetak final 8 Jan.'],

            ['edu', 'nasya', 'eva', '[N7.1] Rancang alur rotasi 4 pos belajar (80 siswa = 4x20 anak, 15 menit/pos)', '2027-01-07 13:00:00', 'high', 'Rundown rinci 90 menit sesi siswa & panduan 4 fasilitator', '0–10 mnt kuis awal, 10–70 mnt rotasi 4 pos, 70–80 mnt latihan bersama, 80–90 mnt kuis akhir.'],
            ['edu', 'nasya', 'eva', '[N7.2] Susun skenario simulasi evakuasi 45 menit bersama Rifki', '2027-01-07 18:00:00', 'high', 'Skenario simulasi 45 menit (pakai peluit sekolah, bukan sirene EWS)', 'Mencakup peran guru, petugas P3K, hitung kepala, dan refleksi 10 menit.'],

            ['edu', 'nasya', 'eva', '[N8.1] Kunci materi final & siapkan paket cadangan kartu bergambar + audio ponsel', '2027-01-08 13:00:00', 'critical', 'File final modul + kartu bergambar cadangan jika robot rusak', 'Rencana cadangan: semua pesan robot tersedia sebagai kartu bergambar & audio di ponsel fasilitator.'],
            ['edu', 'nasya', 'eva', '[N8.2] Kirim file cetak ke percetakan & serahkan rundown + daftar alat ke Rifki', '2027-01-08 17:00:00', 'critical', 'Modul final tercetak & diterima Rifki (serah terima 8 Jan)', 'Serah terima antarbidang kritis: Nasya → Rifki batas 8 Januari.'],

            ['edu', 'nasya', 'eva', '[N9.1] Uji coba materi & robot pada ±10 anak didampingi orang tua (9 Jan)', '2027-01-09 15:00:00', 'high', 'Catatan uji kecil (pemahaman anak & kelancaran robot)', 'Tahap 4 Small-scale Test sebelum masuk sekolah 11 Jan.'],
            ['edu', 'nasya', 'eva', '[N9.2] Terapkan perbaikan cepat materi dari hasil uji ±10 anak', '2027-01-10 17:00:00', 'high', 'Materi & alur sesi diperbarui sebelum pembekalan guru', 'Perbaikan kecil langsung diterapkan tanpa menunggu tahap validasi.'],

            ['edu', 'nasya', 'eva', '[N10.1] Pimpin pembekalan 20 guru selama 2,5 jam (praktik langsung 4 pos & robot)', '2027-01-11 15:00:00', 'critical', 'Presensi 20 guru & pembagian 6 guru mengajar mandiri', '20 mnt pengalaman, 40 mnt coba 4 pos, 50 mnt praktik robot/pos, 25 mnt peran evakuasi, 15 mnt masukan.'],
            ['edu', 'nasya', 'eva', '[N10.2] Rekap pertanyaan beban guru (target ≥80% menilai mudah dipakai)', '2027-01-11 19:00:00', 'high', 'Rekap skor kemudahan guru & penyesuaian cepat', '1 pertanyaan singkat setelah sesi agar tidak membebani guru.'],

            ['edu', 'nasya', 'eva', '[N11.1] Pimpin Sesi Siswa 1 & 2 di SD Baleendah (±160 siswa)', '2027-01-13 15:00:00', 'critical', 'Presensi, lembar kuis awal-akhir, & catatan sesi Baleendah', '12 Jan Sesi 1 (evaluasi Gerbang 2), 13 Jan Sesi 2. Tim yang input hasil kuis ke platform, bukan guru.'],
            ['edu', 'nasya', 'eva', '[N11.2] Pimpin Sesi Siswa 3 & 4 di SD Andir (±160 siswa)', '2027-01-14 15:00:00', 'critical', 'Presensi, lembar kuis awal-akhir, & catatan sesi Andir', 'Perbaikan masukan dari SD Baleendah langsung diterapkan di SD Andir.'],
            ['edu', 'nasya', 'eva', '[N11.3] Pimpin Sesi Siswa 5 & 6 di SD Wargamekar (±160 siswa)', '2027-01-15 15:00:00', 'critical', 'Presensi total ±480 siswa & seluruh lembar kuis terkumpul', 'Menuntaskan seluruh 6 sesi siswa tepat 15 Januari.'],

            ['edu', 'nasya', 'eva', '[N12.1] Amati ≥6 guru (2 per sekolah) mengajar mandiri tanpa didampingi', '2027-01-20 12:00:00', 'high', '6 lembar observasi guru mengajar mandiri (18–20 Jan)', 'Membuktikan keberlanjutan pembelajaran di tingkat sekolah tanpa tim YOTA.'],

            ['edu', 'nasya', 'eva', '[N13.1] Input seluruh hasil kuis berkode siswa ke platform & hitung kenaikan skor', '2027-01-16 18:00:00', 'high', 'Dataset kuis awal-akhir terinput (≥90% peserta terisi)', 'Siswa memakai kode tanpa nama demi perlindungan data anak.'],
            ['edu', 'nasya', 'eva', '[N13.2] Susun Laporan Evaluasi Belajar & serahkan ke Eva (19 Jan)', '2027-01-19 17:00:00', 'critical', 'Laporan evaluasi belajar (target ≥70% sebut 3 langkah, naik ≥20 poin)', 'Diserahkan sebagai bagian paket KPI laporan akhir.'],

            ['edu', 'nasya', 'eva', '[N14.1] Tulis & cek fakta 4 naskah konten minggu 1–2 (28 Des–10 Jan)', '2027-01-08 17:00:00', 'medium', '4 naskah terverifikasi fakta (Perkenalan, Relawan, Audiensi, BTS Robot/EWS)', '2 naskah per minggu setiap Jumat untuk diproduksi Rifki.'],
            ['edu', 'nasya', 'eva', '[N14.2] Tulis & cek fakta 4 naskah konten minggu 3–4 (11–20 Jan)', '2027-01-15 17:00:00', 'medium', '4 naskah terverifikasi fakta (Belajar Robot, Mitos/Fakta, Simulasi, Hasil)', 'Total 8 naskah konten edukasi bebas klaim berlebihan.'],

            // =========================================================================
            // BIDANG 3: TECHNOLOGY & PRODUCT DEVELOPMENT (SHANDY M YUSUF) — S1..S14
            // =========================================================================
            ['tech', 'shandy', 'eva', '[S1.1] Finalisasi spesifikasi teknis 4 produk & putuskan sensor portable EWS di Kotak Siaga', '2026-12-27 18:00:00', 'critical', 'Dokumen spesifikasi teknis 4 produk selaras RAB', 'Menjawab keputusan prasyarat #8: pakai sensor level sederhana di Kotak Siaga sebagai alat peraga.'],
            ['tech', 'shandy', 'eva', '[S1.2] Kunci daftar belanja komponen & sepakati porsi paket Rp6 jt bersama Nasya', '2026-12-28 11:00:00', 'critical', 'Daftar belanja disetujui Ketua Tim & pembagian porsi platform/modul', 'Harus dikunci sebelum transaksi belanja 28 Desember dimulai.'],

            ['tech', 'shandy', 'eva', '[S2.1] Order komponen EWS (termasuk sensor cadangan, box kedap air, panel surya)', '2026-12-28 16:00:00', 'critical', 'Bukti pesan, resi, & estimasi tiba ≤4 Jan', 'Prioritaskan pemasok tercepat (Bandung/Jabodetabek) untuk hindari keterlambatan 5 Jan.'],
            ['tech', 'shandy', 'eva', '[S2.2] Order komponen Robot Edukasi, 3 Kotak Siaga & kirim seluruh nota ke Eva', '2026-12-29 17:00:00', 'critical', 'Seluruh bukti pembelian & nota tercatat 100% di rekap Eva', 'Jika ada ongkir percepatan di atas pos, minta persetujuan Ketua Tim dulu.'],

            ['tech', 'shandy', 'eva', '[S3.1] Bangun aplikasi Robot Edukasi offline di tablet (tombol besar untuk guru)', '2027-01-02 18:00:00', 'high', 'Prototipe aplikasi robot berjalan tanpa internet', 'Menerapkan desain HCCD: tombol besar, anti-ribet bagi guru di kelas.'],
            ['tech', 'shandy', 'eva', '[S3.2] Masukkan rekaman audio naskah & soal kuis dari Nasya ke aplikasi robot', '2027-01-04 17:00:00', 'high', 'Aplikasi robot versi uji siap di tablet', 'Terintegrasi dengan naskah yang diserahkan Nasya pada 31 Des.'],

            ['tech', 'shandy', 'eva', '[S4.1] Survei teknis titik pemasangan EWS Kampung Mekarsari bersama Rifki', '2027-01-02 16:00:00', 'critical', 'Lembar survei titik EWS (tinggi banjir historis, tiang, sinyal, matahari) + foto', 'Menerima akses titik & kontak RT/RW dari Rifki pada 1 Jan.'],

            ['tech', 'shandy', 'eva', '[S5.1] Cetak bodi Robot Edukasi & rakit sistem speaker serta catu daya', '2027-01-05 18:00:00', 'high', 'Casing bodi robot, audio, & baterai terpasang rapi', 'Dikerjakan paralel saat libur sekolah 31 Des–5 Jan.'],
            ['tech', 'shandy', 'eva', '[S5.2] Integrasikan tablet ke bodi robot & uji fungsi mandiri (serah terima uji ke Nasya)', '2027-01-07 17:00:00', 'critical', '1 unit Robot Edukasi siap uji (serah terima Shandy → Nasya 7 Jan)', 'Uji ketahanan baterai & volume suara di ruang kelas tanpa internet.'],

            ['tech', 'shandy', 'eva', '[S6.1] Bangun Platform Digital (halaman modul, form input kuis kode siswa, dasbor sensor)', '2027-01-06 18:00:00', 'high', 'Platform versi uji terbuka mulus di ponsel', 'Fitur gamifikasi lanjutan ditunda jika waktu mepet (sesuai urutan prioritas).'],
            ['tech', 'shandy', 'eva', '[S6.2] Deploy Platform Digital online & uji simpan kuis + tampilan timestamp sensor', '2027-01-07 18:00:00', 'high', 'Platform versi awal online & siap uji bersama Nasya (target final 10 Jan)', 'Memenuhi KPI: terbuka di ponsel, kuis tersimpan, data sensor tampil dengan waktunya.'],

            ['tech', 'shandy', 'eva', '[S7.1] Rakit EWS per modul (sensor jarak air, mikrokontroler, panel surya, sirene, tombol manual)', '2027-01-06 18:00:00', 'critical', 'Setiap modul EWS berfungsi terpisah', 'Wajib ada tombol uji dan tombol mati manual (kill switch) bagi operator lokal.'],
            ['tech', 'shandy', 'eva', '[S7.2] Gabungkan seluruh modul EWS ke box kedap air (IP-rated)', '2027-01-08 17:00:00', 'critical', '1 unit EWS utuh siap masuk tahap uji bengkel', 'Pastikan kabel dan sambungan terlindungi dari hujan deras.'],

            ['tech', 'shandy', 'eva', '[S8.1] Ikuti audiensi BBWS Citarum (6 Jan) & BRIN (8 Jan) bersama Rifki', '2027-01-08 13:00:00', 'high', 'Masukan resmi data muka air, ambang status, & keselamatan alat', 'Syarat wajib sebelum aktivasi sirene EWS.'],
            ['tech', 'shandy', 'eva', '[S8.2] Tetapkan tabel ambang status air (Normal/Waspada/Siaga/Awas) EWS Mekarsari', '2027-01-08 18:00:00', 'high', 'Tabel ambang status EWS disetujui berdasarkan survei & BBWS', 'Menjadi dasar konfigurasi lampu indikator dan sirene.'],

            ['tech', 'shandy', 'eva', '[S9.1] Isi 3 unit Kotak Siaga Sekolah (penakar hujan, sensor level air, P3K, perlengkapan)', '2027-01-09 17:00:00', 'high', '3 Kotak Siaga terisi lengkap', 'Pastikan tidak ada satu pun isi P3K/baterai yang kedaluwarsa.'],
            ['tech', 'shandy', 'eva', '[S9.2] Periksa kelengkapan & tanda tangani daftar periksa 3 Kotak Siaga', '2027-01-10 17:00:00', 'high', 'Daftar periksa bertanda tangan untuk 3 unit Kotak Siaga', 'Siap diantar Rifki pada hari sesi pertama sekolah (12 Jan).'],

            ['tech', 'shandy', 'eva', '[S10.1] Uji bengkel akurasi sensor EWS vs papan ukur (target selisih ≤3 cm)', '2027-01-10 17:00:00', 'critical', 'Log kalibrasi akurasi sensor ≤3 cm', 'Jika selisih >3 cm, perbaiki sebelum pemasangan; jangan pasang ke warga jika gagal.'],
            ['tech', 'shandy', 'eva', '[S10.2] Uji ketahanan daya EWS 48 jam tanpa matahari, uji siram air, sirene & mode putus internet', '2027-01-12 14:00:00', 'critical', 'Laporan uji bengkel lengkap untuk Gerbang 2 (12 Jan)', 'Memastikan box tidak kemasukan air dan EWS tetap bekerja saat internet padam.'],

            ['tech', 'shandy', 'eva', '[S11.1] Pasang tiang, panel surya & unit EWS di titik Kampung Mekarsari (setelah izin tertulis)', '2027-01-14 17:00:00', 'critical', 'Unit EWS terpasang kokoh di lokasi (sirene belum diaktifkan)', 'Dilakukan 13–14 Jan saat relawan mengoperasikan robot di sekolah agar Shandy fokus di Mekarsari.'],

            ['tech', 'shandy', 'eva', '[S12.1] Uji lokasi EWS (pembacaan muka air, pengiriman data, lampu, tombol mati manual)', '2027-01-16 17:00:00', 'critical', 'Laporan uji lokasi lapangan EWS', 'Verifikasi sinyal dan visibilitas lampu indikator oleh warga sekitar.'],
            ['tech', 'shandy', 'eva', '[S12.2] Uji sirene setelah pemberitahuan warga & verifikasi 5 syarat aktivasi sirene (17 Jan)', '2027-01-17 16:00:00', 'critical', 'Laporan uji sirene & keputusan mode Aktif atau Mode Pantau di Gerbang 3', 'Jika 1 syarat saja belum terpenuhi, serahkan dalam mode pantau berlabel "masih uji coba".'],

            ['tech', 'shandy', 'eva', '[S13.1] Dampingi operasional robot & perangkat saat pembekalan guru (11 Jan) dan sesi/simulasi', '2027-01-18 16:00:00', 'high', 'Log gangguan & perbaikan cepat alat', 'Latih relawan pendamping agar bisa mengoperasikan robot pada 12–15 Jan.'],

            ['tech', 'shandy', 'eva', '[S14.1] Buat panduan bergambar operator EWS & poster 1 halaman arti lampu/sirene (serahkan ke Rifki 15 Jan)', '2027-01-15 17:00:00', 'critical', 'Panduan operator & poster arti sirene diterima Rifki (15 Jan)', 'Serah terima antarbidang kritis: Shandy → Rifki batas 15 Jan sebelum sosialisasi warga 16 Jan.'],
            ['tech', 'shandy', 'eva', '[S14.2] Finalisasi paket dokumen teknis, jadwal perawatan mingguan EWS & serah terima teknis', '2027-01-19 17:00:00', 'high', 'Paket dokumen serah terima teknis lengkap', 'Mencantumkan kontak Shandy untuk dukungan teknis pasca-20 Januari.'],

            // =========================================================================
            // BIDANG 4: COMMUNITY ENGAGEMENT & FIELD IMPLEMENTATION (RIFKI ILHAMI FAUZI) — R1..R13
            // =========================================================================
            ['comm', 'rifki', 'eva', '[R1.1] Data 3 SD pilot utama (Baleendah, Andir, Wargamekar) + 3 SD cadangan di kelurahan sama', '2026-12-28 16:00:00', 'critical', 'Daftar 3 calon utama & 3 sekolah cadangan beserta kontak Kepsek', 'Mitigasi risiko: jika 1 sekolah belum beri izin sampai 8 Jan, langsung pakai sekolah cadangan.'],
            ['comm', 'rifki', 'eva', '[R1.2] Hubungi kepala sekolah saat libur & jadwalkan 1 kunjungan per sekolah (1 lembar data)', '2026-12-30 17:00:00', 'critical', 'Konfirmasi awal 3 calon sekolah & jadwal temu', 'Prinsip HCCD: 1 kunjungan, 1 lembar data, 1 narahubung tim agar tidak membebani kepala sekolah.'],

            ['comm', 'rifki', 'eva', '[R2.1] Kirim 5 surat audiensi resmi (BPBD, BBWS Citarum, Disdik, BRIN, DLH)', '2026-12-28 17:00:00', 'critical', 'Tanda terima pengiriman 5 surat audiensi', 'Dahulukan BPBD, BBWS Citarum, dan Dinas Pendidikan Kab. Bandung.'],
            ['comm', 'rifki', 'eva', '[R2.2] Konfirmasi jadwal & narahubung untuk 5 audiensi (target 4–8 Jan)', '2026-12-30 17:00:00', 'high', 'Jadwal terkonfirmasi & kontak narahubung 5 instansi', 'Catat 5 Januari libur nasional; BRIN & DLH dilakukan daring 8 Januari.'],

            ['comm', 'rifki', 'eva', '[R3.1] Rekrut 6 relawan pendamping sesi & pembagian peran 4 pos belajar + operator robot', '2027-01-05 17:00:00', 'high', 'Daftar 6 relawan terkunci & matriks pembagian tugas', 'Relawan wajib siap mengoperasikan robot pada 12–15 Jan saat Shandy memasang EWS di Mekarsari.'],

            ['comm', 'rifki', 'eva', '[R4.1] Atur obrolan lapangan warga, guru, orang tua & anak (min. 15 orang dari 4 kelompok)', '2027-01-02 17:00:00', 'critical', 'Catatan obrolan ≥15 orang + akses titik EWS & kontak RT/RW (ke Shandy 1 Jan)', 'Serah terima antarbidang kritis: Rifki → Shandy (akses titik EWS & kontak RT/RW) batas 1 Januari.'],

            ['comm', 'rifki', 'eva', '[R5.1] Dampingi audiensi BPBD (4 Jan), BBWS Citarum (6 Jan) & Dinas Pendidikan (7 Jan)', '2027-01-07 18:00:00', 'critical', 'Notulen resmi maksimal H+1 untuk 3 instansi prioritas', 'Shandy ikut BBWS; Eva ikut BPBD & Disdik; cari izin tertulis 3 sekolah & data muka air.'],
            ['comm', 'rifki', 'eva', '[R5.2] Dampingi audiensi daring BRIN & DLH Kab. Bandung (8 Jan) + susun notulen', '2027-01-08 18:00:00', 'medium', 'Notulen audiensi BRIN & DLH lengkap', 'Jika BRIN/DLH baru bisa setelah 8 Jan, kegiatan tetap berjalan sesuai rencana cadangan.'],

            ['comm', 'rifki', 'eva', '[R6.1] Urus izin tertulis 3 sekolah pilot (target 3 sekolah setuju tertulis pada 8 Jan)', '2027-01-08 16:00:00', 'critical', '3 surat persetujuan tertulis SD pilot + jumlah siswa/guru/ruang (ke Nasya 6 Jan)', 'Serah terima antarbidang kritis: Rifki → Nasya (jumlah siswa, guru, ruang/sekolah) batas 6 Jan.'],
            ['comm', 'rifki', 'eva', '[R6.2] Urus izin lahan & RT/RW tertulis untuk titik EWS Kampung Mekarsari', '2027-01-08 17:00:00', 'critical', 'Surat izin lahan EWS tertulis dari pemilik lahan/RT/RW/Kelurahan', 'Syarat mutlak sebelum pemasangan EWS (13–14 Jan) dan aktivasi sirene.'],

            ['comm', 'rifki', 'eva', '[R7.1] Pastikan kesiapan ruang, listrik, daftar peserta & 100% lembar izin orang tua', '2027-01-11 17:00:00', 'critical', 'Daftar cek kesiapan 3 sekolah & 100% izin orang tua (biaya Rp0)', 'Satu lembar izin mencakup kegiatan dan dokumentasi foto anak tanpa nama lengkap.'],

            ['comm', 'rifki', 'eva', '[R8.1] Petakan jalur evakuasi & titik kumpul bersama pihak 3 sekolah', '2027-01-14 17:00:00', 'critical', '3 denah jalur evakuasi disetujui kepala sekolah', 'Menjadi syarat lulus Gerbang 3 pada 17 Januari sebelum simulasi.'],

            ['comm', 'rifki', 'eva', '[R9.1] Antar 3 unit Kotak Siaga & logistik sesi pada hari sesi pertama tiap sekolah', '2027-01-15 12:00:00', 'high', '3 tanda terima serah terima Kotak Siaga & logistik sesi lancar', '12 Jan SD Baleendah, 14 Jan SD Andir, 15 Jan SD Wargamekar; prioritas konsumsi guru & relawan.'],

            ['comm', 'rifki', 'eva', '[R10.1] Gelar sosialisasi EWS warga Mekarsari di pertemuan RW (≤60 menit) & bagikan poster', '2027-01-16 17:00:00', 'critical', 'Presensi warga & pemahaman arti lampu/sirene (EWS bukan pengganti peringatan resmi)', 'Menggunakan poster 1 halaman dari Shandy (15 Jan).'],
            ['comm', 'rifki', 'eva', '[R10.2] Latih & uji praktik langsung minimal 2 operator lokal EWS bersama Shandy', '2027-01-17 15:00:00', 'critical', '≥2 operator lokal mampu menguji & mematikan sirene secara manual', 'Syarat wajib aktivasi sirene pada Gerbang 3 (17 Jan).'],

            ['comm', 'rifki', 'eva', '[R11.1] Jalankan Simulasi Evakuasi 1 di SD Baleendah (18 Jan, 45 menit)', '2027-01-18 12:00:00', 'critical', 'Berita acara simulasi, catatan waktu stopwatch, 100% siswa ke titik kumpul tanpa cedera', 'Tanda latihan pakai peluit sekolah (bukan sirene EWS), ada petugas P3K & refleksi 10 menit.'],
            ['comm', 'rifki', 'eva', '[R11.2] Jalankan Simulasi Evakuasi 2 (SD Andir) & 3 (SD Wargamekar) pada 19 Jan', '2027-01-19 15:00:00', 'critical', '2 berita acara simulasi & catatan waktu lengkap tanpa cedera', 'Menuntaskan KPI 3 simulasi evakuasi sekolah pilot.'],

            ['comm', 'rifki', 'eva', '[R12.1] Sepakati mekanisme perawatan lokal & tanda tangani 4 Berita Acara Serah Terima', '2027-01-20 14:00:00', 'critical', '4 Berita Acara bertanda tangan (3 sekolah + 1 warga Mekarsari)', 'Mencatat 1 guru narahubung/sekolah untuk cek bulanan Kotak Siaga & 2 operator EWS cek mingguan.'],

            ['comm', 'rifki', 'eva', '[R13.1] Produksi & unggah 4 konten minggu 1–2 (28 Des–10 Jan)', '2027-01-10 18:00:00', 'medium', '4 konten terbit & terarsip rapi (izin foto anak 100% terverifikasi)', 'Perkenalan YSBA, Ajakan Relawan, Rekap Audiensi, BTS Robot & EWS.'],
            ['comm', 'rifki', 'eva', '[R13.2] Produksi & unggah 4 konten minggu 3–4 (11–20 Jan) + arsip dokumentasi ke Eva', '2027-01-20 16:00:00', 'medium', 'Total 8 konten terbit & folder dokumentasi rapi diserahkan ke Eva', 'Belajar Robot, Mitos/Fakta Banjir, Video Simulasi, Hasil Sementara & Langkah Berikutnya.'],
        ];

        foreach ($microTasks as [$progKey, $assigneeKey, $reviewerKey, $title, $deadline, $priority, $expectedOutput, $description]) {
            $task = Task::updateOrCreate(
                [
                    'project_id' => $project->id,
                    'program_id' => $programs[$progKey]->id,
                    'title' => $title,
                ],
                [
                    'scope' => 'program',
                    'description' => $description,
                    'expected_output' => $expectedOutput,
                    'priority' => $priority,
                    'status' => 'todo',
                    'deadline' => $deadline,
                    'created_by' => $users['eva']->id,
                    'reviewer_id' => $users[$reviewerKey]->id,
                ]
            );

            $task->assignees()->syncWithoutDetaching([$users[$assigneeKey]->id]);
        }

        // 7. 8 Risiko & Rencana Cadangan (Halaman 16)
        $risks = [
            ['pm', 'eva', 'budget', 'high', 'Dana termin 1 belum cair pada 27 Des', 'Tanda awal: belum ada kepastian pencairan dana pada 27 Desember saat komponen harus mulai dibeli 28 Desember.', 'Beli komponen berwaktu kirim lama lebih dulu menggunakan dana talangan yang disetujui tertulis oleh Ketua Tim.'],
            ['tech', 'shandy', 'logistics', 'critical', 'Komponen EWS terlambat tiba melewati 5 Jan', 'Tanda awal: komponen utama EWS belum tiba sampai 5 Januari sehingga mengancam uji bengkel 9–12 Jan.', 'Beli komponen pengganti langsung di Bandung; jika tetap mepet, EWS masuk mode pantau atau dipasang setelah 20 Jan.'],
            ['tech', 'shandy', 'technical', 'critical', 'EWS gagal lulus uji bengkel (selisih >3 cm / mati <2 hari)', 'Tanda awal: akurasi sensor meleset >3 cm dari papan ukur atau daya baterai mati sebelum 48 jam tanpa matahari.', 'Tidak dipasang untuk warga (jangan paksakan alarm palsu); perbaiki alat dan tulis apa adanya di laporan akhir.'],
            ['comm', 'rifki', 'stakeholder', 'critical', 'Sekolah pilot belum memberikan izin tertulis sampai 8 Jan', 'Tanda awal: belum ada surat persetujuan tertulis dari salah satu SD pilot pada 8 Januari.', 'Segera beralih ke 3 sekolah cadangan di kelurahan yang sama yang sudah didata sejak 30 Desember.'],
            ['edu', 'nasya', 'schedule', 'high', 'Guru sibuk di minggu pertama masuk sekolah (11 Jan)', 'Tanda awal: kurang dari 20 guru mendaftar untuk sesi pembekalan terpusat 2,5 jam pada 11 Jan.', 'Ubah format menjadi pembekalan ringkas 45 menit langsung di masing-masing sekolah pada hari sesi.'],
            ['comm', 'rifki', 'stakeholder', 'medium', 'Instansi baru bisa ditemui pada 11–15 Jan', 'Tanda awal: belum ada konfirmasi jadwal audiensi dari instansi pada 30 Desember.', 'Minta masukan tertulis atau pertemuan daring; sirene EWS tetap menunggu masukan resmi BBWS/BPBD.'],
            ['pm', 'eva', 'safety', 'critical', 'Terjadi banjir nyata saat program sedang berjalan', 'Tanda awal: peringatan resmi BPBD/BBWS atau muka air sungai mulai naik di kawasan kegiatan.', 'Hentikan kegiatan lapangan segera, ikuti arahan BPBD dan pihak sekolah, lalu jadwalkan ulang. Telepon Eva & Ketua Tim langsung.'],
            ['pm', 'eva', 'team', 'high', 'Tim pelaksana kelelahan karena jadwal padat 20 hari', 'Tanda awal: dua tugas berturut-turut terlambat di papan kerja harian.', 'Pindahkan dukungan relawan, serta korbankan secara berurutan: fitur gamifikasi platform, konten tambahan, audiensi BRIN/DLH, lalu pengaktifan sirene (keselamatan anak, guru, sesi, & simulasi tidak dikurangi).'],
        ];

        foreach ($risks as [$progKey, $picKey, $category, $urgency, $title, $desc, $mitigation]) {
            ProjectRisk::updateOrCreate(
                ['project_id' => $project->id, 'title' => $title],
                [
                    'program_id' => $programs[$progKey]->id,
                    'category' => $category,
                    'description' => $desc,
                    'urgency' => $urgency,
                    'status' => 'open',
                    'mitigation_plan' => $mitigation,
                    'pic_user_id' => $users[$picKey]->id,
                    'reported_by' => $users['eva']->id,
                ]
            );
        }

        // 8. Agenda Kunci, 4 Gerbang Keputusan & 5 Audiensi Instansi
        $events = [
            ['pm', 'eva', 'Rapat Kunci Pengesahan 9 Keputusan Prasyarat', 'meeting', '2026-12-27 13:00:00', '2026-12-27 15:00:00', 'Online / Basecamp YOTA', 'Mengesahkan 9 keputusan kunci sebelum mulai belanja 28 Des.', ['tri', 'eva', 'nasya', 'shandy', 'rifki']],
            ['pm', 'eva', 'Gerbang Keputusan 1 · Penetapan 3 Beban Prioritas HCCD', 'milestone', '2027-01-03 15:00:00', '2027-01-03 16:30:00', 'Online / Google Meet', 'Review hasil Discovery (1–2 Jan) & persetujuan Ketua Tim masuk Tahap Design.', ['tri', 'eva', 'nasya', 'shandy', 'rifki']],
            ['comm', 'rifki', 'Audiensi 1: BPBD Kabupaten Bandung', 'audiensi', '2027-01-04 09:30:00', '2027-01-04 11:30:00', 'Kantor BPBD Kab. Bandung', 'Keputusan dicari: verifikasi isi materi keselamatan, prosedur evakuasi, & narasumber simulasi.', ['rifki', 'eva', 'nasya']],
            ['comm', 'rifki', 'Audiensi 2: BBWS Citarum', 'audiensi', '2027-01-06 09:30:00', '2027-01-06 11:30:00', 'Kantor BBWS Citarum', 'Keputusan dicari: data muka air, titik lokasi, dan ambang status EWS Kampung Mekarsari.', ['rifki', 'shandy']],
            ['comm', 'rifki', 'Audiensi 3: Dinas Pendidikan Kabupaten Bandung', 'audiensi', '2027-01-07 09:30:00', '2027-01-07 11:30:00', 'Kantor Disdik Kab. Bandung', 'Keputusan dicari: surat izin kegiatan resmi di 3 sekolah pilot (Baleendah, Andir, Wargamekar).', ['rifki', 'eva']],
            ['comm', 'rifki', 'Audiensi 4: BRIN (Daring)', 'audiensi', '2027-01-08 09:00:00', '2027-01-08 10:30:00', 'Daring (Zoom/Meet)', 'Keputusan dicari: metode pengujian dan standar keselamatan perangkat EWS & robot.', ['rifki', 'shandy']],
            ['comm', 'rifki', 'Audiensi 5: DLH Kabupaten Bandung (Daring)', 'audiensi', '2027-01-08 13:30:00', '2027-01-08 15:00:00', 'Daring (Zoom/Meet)', 'Keputusan dicari: pengayaan materi keterkaitan sampah dan banjir.', ['rifki', 'nasya']],
            ['edu', 'nasya', 'Pembekalan 20 Guru Sekolah Pilot (2,5 Jam Praktik Langsung)', 'training', '2027-01-11 08:30:00', '2027-01-11 11:00:00', 'Aula SD Pilot Baleendah', 'Coba 4 pos belajar, praktik mengoperasikan robot offline, & penentuan 6 guru mengajar mandiri.', ['nasya', 'shandy', 'eva', 'rifki']],
            ['pm', 'eva', 'Gerbang Keputusan 2 · Evaluasi Uji Bengkel EWS & Sesi 1', 'milestone', '2027-01-12 19:00:00', '2027-01-12 20:00:00', 'Online / Google Meet', 'Memutuskan kelayakan pasang EWS (lulus uji bengkel) dan keamanan sesi 1 SD Baleendah.', ['tri', 'eva', 'nasya', 'shandy', 'rifki']],
            ['comm', 'rifki', 'Sosialisasi EWS Warga Kampung Mekarsari & Latihan Operator', 'community', '2027-01-16 14:00:00', '2027-01-16 16:00:00', 'Balai RW Kampung Mekarsari', 'Pertemuan warga ≤60 menit arti lampu/sirene + latihan langsung ≥2 operator lokal.', ['rifki', 'shandy']],
            ['pm', 'eva', 'Gerbang Keputusan 3 · Validasi Jalur Evakuasi & Mode Sirene EWS', 'milestone', '2027-01-17 19:00:00', '2027-01-17 20:00:00', 'Online / Google Meet', 'Memastikan 3 denah evakuasi disetujui sekolah & mengecek 5 syarat aktivasi sirene EWS.', ['tri', 'eva', 'nasya', 'shandy', 'rifki']],
            ['comm', 'rifki', '3 Simulasi Evakuasi Sekolah Pilot (Baleendah, Andir, Wargamekar)', 'field_activity', '2027-01-18 08:00:00', '2027-01-19 15:00:00', '3 SD Pilot Kab. Bandung', 'Simulasi 45 menit/sekolah memakai peluit sekolah, hitung kepala 100%, & refleksi 10 menit.', ['rifki', 'nasya', 'shandy', 'eva']],
            ['pm', 'eva', 'Gerbang Keputusan 4 · Serah Terima 4 Berita Acara & Laporan Akhir', 'milestone', '2027-01-20 13:00:00', '2027-01-20 17:00:00', 'Baleendah / Kab. Bandung', 'Penandatanganan 4 Berita Acara serah terima + finalisasi laporan akhir PFmuda 2026.', ['tri', 'eva', 'nasya', 'shandy', 'rifki']],
            ['pm', 'eva', 'Pemantauan Pasca-Program (1 Bulan Setelah Serah Terima)', 'monitoring', '2027-02-20 09:00:00', '2027-02-20 12:00:00', 'Kunjungan / Telepon 3 SD & Mekarsari', 'Memastikan Kotak Siaga, EWS, modul, dan robot masih dipakai & guru mengajar mandiri sebelum perluasan.', ['eva', 'rifki', 'shandy', 'nasya']],
        ];

        foreach ($events as [$progKey, $orgKey, $title, $category, $startsAt, $endsAt, $location, $desc, $participantKeys]) {
            $event = Event::updateOrCreate(
                ['project_id' => $project->id, 'title' => $title],
                [
                    'program_id' => $programs[$progKey]->id,
                    'description' => $desc,
                    'category' => $category,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'location' => $location,
                    'organizer_id' => $users[$orgKey]->id,
                    'attendance_required' => true,
                ]
            );

            foreach ($participantKeys as $pk) {
                EventParticipant::firstOrCreate(
                    ['event_id' => $event->id, 'user_id' => $users[$pk]->id],
                    ['requirement_type' => 'required', 'rsvp_status' => 'accepted']
                );
            }
        }

        // 9. 4 Titik Lokasi Implementasi Publik (Peta Transparansi OS & siyota.or.id)
        $sites = [
            ['SD Pilot Baleendah (Kab. Bandung)', 'edu', 'rifki', 'Kelurahan Baleendah, Kecamatan Baleendah, Kabupaten Bandung, Jawa Barat', -7.0052, 107.6305, 167],
            ['SD Pilot Andir (Kab. Bandung)', 'edu', 'rifki', 'Kelurahan Andir, Kecamatan Baleendah, Kabupaten Bandung, Jawa Barat', -7.0014, 107.6198, 167],
            ['SD Pilot Wargamekar (Kab. Bandung)', 'edu', 'rifki', 'Kelurahan Wargamekar, Kecamatan Baleendah, Kabupaten Bandung, Jawa Barat', -7.0128, 107.6412, 166],
            ['Titik EWS Banjir Kampung Mekarsari', 'tech', 'shandy', 'Kampung Mekarsari, Kecamatan Baleendah, Kabupaten Bandung, Jawa Barat', -7.0078, 107.6249, 200],
        ];

        foreach ($sites as [$siteName, $progKey, $leaderKey, $address, $lat, $lng, $targetBenef]) {
            ImplementationSite::updateOrCreate(
                ['project_id' => $project->id, 'name' => $siteName],
                [
                    'program_id' => $programs[$progKey]->id,
                    'site_leader_id' => $users[$leaderKey]->id,
                    'address' => $address,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'beneficiary_target' => $targetBenef,
                    'actual_beneficiaries' => 0,
                    'status' => 'active',
                    'is_public' => true,
                    'consent_verified' => true,
                    'last_updated_at' => now(),
                ]
            );
        }

        // 10. Cerita Dampak Publik (Transparansi OS & siyota.or.id)
        ImpactStory::updateOrCreate(
            ['project_id' => $project->id, 'title' => 'Peluncuran Strategi HCCD Express 20: YOTA Siaga Bencana Anak'],
            [
                'user_id' => $users['eva']->id,
                'program_id' => $programs['pm']->id,
                'story' => "YOTA Siaga Bencana Anak (HCCD Express 20) mengakselerasi kesiapsiagaan banjir anak di 3 SD pilot Baleendah, Andir, dan Wargamekar serta pemasangan EWS banjir di Kampung Mekarsari pada 26 Desember 2026 – 20 Januari 2027.\n\nProgram ini menargetkan ±480 siswa (6 sesi 4 pos praktik), 20 guru terbekali dengan panduan 1 halaman, 3 simulasi evakuasi aman, 1 Robot Edukasi offline, 3 Kotak Siaga Sekolah, 1 Platform Digital, serta 1 unit EWS banjir dengan minimal 2 operator lokal terlatih.",
                'status' => 'published',
            ]
        );
    }
}
