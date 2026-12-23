<?php

namespace Database\Seeders;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Geospatial\Models\ImplementationSite;
use App\Domains\Impact\Models\ImpactStory;
use App\Domains\Organization\Models\Organization;
use App\Domains\Program\Actions\CreateProgramAction;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Actions\CreateProjectAction;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;

class CapPurbayani2026Seeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::query()->firstOrFail();
        $po = User::role(RoleName::ProjectOfficer->value)->first() ?? User::firstOrFail();
        $board = User::role(RoleName::Board->value)->first();
        $leader = User::role(RoleName::ProgramLeader->value)->first();

        $project = Project::where('code', 'PRJ-CAP-2026')->first();

        if (! $project) {
            $project = app(CreateProjectAction::class)->execute($po, $org, [
                'code' => 'PRJ-CAP-2026',
                'name' => 'Collaborative Action Program Purbayani 2026 (CAP)',
                'description' => 'Intervensi berbasis komunitas yang menggabungkan aksi bersih kawasan pesisir, pengembangan fasilitas pengelolaan sampah, edukasi, penguatan kelompok masyarakat Bale Resik, serta dukungan digitalisasi dan promosi kawasan.',
                'background' => 'Pelaksana: Collaborative Action Program Taskforce, Yayasan Yota & Kelompok Bale Resik. Mitra: Bale Resik, Dinas Lingkungan Hidup (DLH), UMKM, Pelaku Wisata & Hotel/Vila. Sponsor: Yayasan Yota & Kontribusi Swadaya Anggota.',
                'objectives' => 'Penguatan kapasitas komunitas dan sistem lokal untuk mengelola sampah, meningkatkan partisipasi masyarakat, memperluas edukasi, dan mendukung visibilitas ekonomi lokal melalui sarana fisik serta digital.',
                'expected_outputs' => '372 kg sampah pesisir dibawa ke TPS3R, 400 kg residu diproses tungku minim asap, 17 kg maggot, 12 anggota Bale Resik, 127 peserta edukasi, 34 KK permukiman, 83 UMKM & 37 titik GIS terdata.',
                'expected_outcomes' => 'Peningkatan kapasitas pengelolaan sampah mandiri berbasis masyarakat Bale Resik, pengurangan sampah pesisir Purbayani, serta visibilitas digital 83 UMKM & 37 titik wisata/fasilitas lokal.',
                'expected_impact' => 'Kawasan pesisir Desa Purbayani lebih bersih, ekosistem ekonomi lokal & wisata berkelanjutan, serta pengurangan emisi setara 52 kg CO2e dengan keterlibatan 33 relawan aktif.',
                'start_date' => '2026-07-05',
                'end_date' => '2026-08-05',
                'status' => 'completed',
                'project_officer_id' => $po->id,
                'board_supervisor_id' => $board?->id,
                'total_budget' => 0,
                'target_beneficiaries' => 127,
                'carbon_baseline_kg' => 52,
            ]);
        }

        $project->update([
            'redeem_code' => 'YOTA-CAP26',
            'publication_status' => 'published',
            'is_open_for_members' => true,
            'published_at' => $project->published_at ?? now(),
        ]);

        $programSpecs = [
            [
                'code' => 'CAP-01',
                'name' => 'Aksi Bersih Pesisir & Pengelolaan Sampah TPS3R',
                'description' => 'Aksi bersih kawasan pesisir Purbayani, pengangkutan 372 kg sampah pesisir ke TPS3R, pengolahan 400 kg residu menggunakan tungku minim asap, serta budidaya 17 kg maggot untuk sampah organik.',
                'objectives' => 'Mengurangi timbulan sampah pesisir dan mengoperasikan sistem pengolahan sampah terpadu di tingkat desa.',
                'progress_percent' => 100,
                'status' => 'completed',
            ],
            [
                'code' => 'CAP-02',
                'name' => 'Penguatan Kelompok Masyarakat Bale Resik',
                'description' => 'Pendampingan kelembagaan dan operasional 12 anggota Kelompok Bale Resik serta sosialisasi pengelolaan sampah rumah tangga bagi 34 KK permukiman sekitar.',
                'objectives' => 'Membangun kemandirian komunitas lokal Bale Resik dalam pengelolaan fasilitas sampah berkelanjutan.',
                'progress_percent' => 100,
                'status' => 'completed',
            ],
            [
                'code' => 'CAP-03',
                'name' => 'Edukasi Lingkungan & Partisipasi Masyarakat',
                'description' => 'Sesi edukasi pemilahan sampah, pengurangan plastik sekali pakai, dan partisipasi aktif bersama 127 peserta masyarakat, pelajar, dan pelaku wisata lokal.',
                'objectives' => 'Meningkatkan kesadaran dan perubahan perilaku pengelolaan sampah masyarakat Purbayani.',
                'progress_percent' => 100,
                'status' => 'completed',
            ],
            [
                'code' => 'CAP-04',
                'name' => 'Digitalisasi UMKM, Promosi Kawasan & Pemetaan GIS',
                'description' => 'Pendataan 83 UMKM lokal, pelaku wisata & hotel/vila, serta pemetaan 37 titik GIS strategis kawasan Purbayani untuk mendukung promosi ekonomi lokal secara digital.',
                'objectives' => 'Memperluas visibilitas ekonomi lokal dan menyediakan basis data spasial kawasan Purbayani.',
                'progress_percent' => 100,
                'status' => 'completed',
            ],
        ];

        $firstProgram = null;
        foreach ($programSpecs as $spec) {
            $prog = Program::where('project_id', $project->id)->where('code', $spec['code'])->first();
            if (! $prog) {
                $prog = app(CreateProgramAction::class)->execute($po, $project, [
                    ...$spec,
                    'program_leader_id' => $leader?->id,
                    'start_date' => '2026-07-05',
                    'end_date' => '2026-08-05',
                    'budget_allocation' => 0,
                ]);
            }
            if (! $firstProgram) {
                $firstProgram = $prog;
            }
        }

        // Titik Lokasi Peta Publik: Desa Purbayani, Kec. Caringin, Kab. Garut
        ImplementationSite::firstOrCreate(
            ['project_id' => $project->id, 'name' => 'Desa Purbayani & TPS3R Bale Resik (Garut)'],
            [
                'program_id' => $firstProgram?->id,
                'site_leader_id' => $leader?->id ?? $po->id,
                'address' => 'Desa Purbayani, Kecamatan Caringin, Kabupaten Garut, Jawa Barat',
                'latitude' => -7.5089,
                'longitude' => 107.4756,
                'beneficiary_target' => 127,
                'actual_beneficiaries' => 127,
                'status' => 'completed',
                'is_public' => true,
                'consent_verified' => true,
                'last_updated_at' => now(),
            ]
        );

        // Cerita Dampak Arsip CAP Purbayani 2026
        ImpactStory::firstOrCreate(
            ['project_id' => $project->id, 'title' => 'Rekap Capaian Collaborative Action Program Purbayani 2026 (CAP)'],
            [
                'user_id' => $po->id,
                'program_id' => $firstProgram?->id,
                'story' => "Pelaksanaan CAP Purbayani 2026 (5 Juli – 5 Agustus 2026) melibatkan 33 relawan aktif bersama Kelompok Bale Resik, DLH, UMKM, dan pelaku wisata setempat.\n\nCapaian terverifikasi: 372 kg sampah pesisir dibawa ke TPS3R, 400 kg residu diproses tungku minim asap, 17 kg maggot, 12 anggota Bale Resik aktif, 127 peserta edukasi, 34 KK permukiman, 83 UMKM & 37 titik GIS terdata, serta offset karbon 52 kg CO2e.",
                'status' => 'published',
            ]
        );
    }
}
