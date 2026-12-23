import * as React from 'react';
import { Head, Link } from '@inertiajs/react';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import {
    Calendar,
    ChevronLeft,
    ChevronRight,
    Eye,
    Globe,
    Layers,
    Leaf,
    Lock,
    MapPin,
    Pause,
    Play,
    Sparkles,
    Target,
    TrendingUp,
    Users,
    X,
} from 'lucide-react';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';

interface PublicProgram {
    id: number;
    code: string;
    name: string;
    description: string | null;
    objectives: string | null;
    status: string;
    start_date: string | null;
    end_date: string | null;
    progress_percent: number;
    photo_url: string | null;
    gallery?: Array<{ url: string; caption: string }>;
}

interface PublicProject {
    id: number;
    code: string;
    name: string;
    description: string | null;
    objectives: string | null;
    expected_outputs: string | null;
    expected_outcomes: string | null;
    expected_impact: string | null;
    start_date: string | null;
    end_date: string | null;
    status: string;
    target_beneficiaries: number;
    programs: PublicProgram[];
}

interface PublicSite {
    id: number;
    project_id: number;
    project_code: string | null;
    project_name: string | null;
    program_name: string | null;
    name: string;
    address: string | null;
    status: string;
    beneficiary_target: number;
    actual_beneficiaries: number;
    latitude: number;
    longitude: number;
    photo_url: string | null;
}

interface SpotlightSlide {
    id: string;
    imageUrl: string;
    badge: string;
    projectCode: string;
    title: string;
    subtitle: string;
    progress?: number;
    beneficiaries?: number;
    project: PublicProject;
}

function PublicActivityMap({
    sites,
    selectedProjectId,
    onSelectSite,
}: {
    sites: PublicSite[];
    selectedProjectId: number | 'all';
    onSelectSite: (site: PublicSite) => void;
}) {
    const mapContainerRef = React.useRef<HTMLDivElement>(null);
    const mapInstanceRef = React.useRef<L.Map | null>(null);
    const layerGroupRef = React.useRef<L.LayerGroup | null>(null);

    const visibleSites = React.useMemo(
        () =>
            selectedProjectId === 'all'
                ? sites
                : sites.filter((s) => s.project_id === selectedProjectId),
        [sites, selectedProjectId],
    );

    React.useEffect(() => {
        if (!mapContainerRef.current || mapInstanceRef.current) return;

        const map = L.map(mapContainerRef.current, {
            scrollWheelZoom: false,
        }).setView([-6.9175, 107.6191], 7);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);

        mapInstanceRef.current = map;
        layerGroupRef.current = L.layerGroup().addTo(map);

        return () => {
            map.remove();
            mapInstanceRef.current = null;
            layerGroupRef.current = null;
        };
    }, []);

    React.useEffect(() => {
        const map = mapInstanceRef.current;
        const group = layerGroupRef.current;
        if (!map || !group) return;

        group.clearLayers();
        const bounds: L.LatLngExpression[] = [];

        visibleSites.forEach((site) => {
            if (!site.latitude || !site.longitude) return;
            const pos: L.LatLngExpression = [site.latitude, site.longitude];
            bounds.push(pos);

            const marker = L.circleMarker(pos, {
                radius: 10,
                fillColor: '#144D29',
                color: '#ffffff',
                weight: 3,
                opacity: 1,
                fillOpacity: 0.92,
            });

            marker.bindPopup(
                `<div style="min-width:190px;font-family:Inter,sans-serif;">
                    <div style="font-weight:700;color:#144D29;font-size:13px;">${site.name}</div>
                    <div style="font-size:11px;color:#526058;margin-top:2px;">${site.project_name ?? ''}</div>
                    ${site.program_name ? `<div style="font-size:11px;color:#144D29;margin-top:2px;">Program: ${site.program_name}</div>` : ''}
                    <div style="font-size:11px;color:#374151;margin-top:4px;">Penerima Manfaat: <strong>${site.actual_beneficiaries.toLocaleString('id-ID')} / ${site.beneficiary_target.toLocaleString('id-ID')}</strong></div>
                </div>`,
            );
            marker.on('click', () => onSelectSite(site));
            marker.addTo(group);
        });

        if (bounds.length === 1) {
            map.setView(bounds[0], 11);
        } else if (bounds.length > 1) {
            map.fitBounds(L.latLngBounds(bounds), { padding: [40, 40] });
        }
    }, [visibleSites, onSelectSite]);

    return (
        <div
            ref={mapContainerRef}
            className="h-[280px] sm:h-[360px] lg:h-[400px] w-full rounded-2xl overflow-hidden border border-emerald-950/10 z-0"
        />
    );
}

export default function PublicPortal({
    organizationProfile,
    projects,
    publicSites,
    verifiedImpacts,
    carbonSummary,
}: {
    organizationProfile: {
        name: string;
        tagline: string | null;
        description: string | null;
        vision: string | null;
        mission: string | null;
    } | null;
    projects: PublicProject[];
    publicSites: PublicSite[];
    verifiedImpacts: Array<{ type: string; outcome_name: string; calculated_ratio: number }>;
    carbonSummary: { gross_generated_tonnes: number; avoided_tonnes: number };
}) {
    const [mapProjectFilter, setMapProjectFilter] = React.useState<number | 'all'>('all');
    const [selectedSite, setSelectedSite] = React.useState<PublicSite | null>(
        publicSites[0] ?? null,
    );
    const [detailProject, setDetailProject] = React.useState<PublicProject | null>(null);
    const [slideIndex, setSlideIndex] = React.useState(0);
    const [autoPlay, setAutoPlay] = React.useState(true);

    const allPrograms = React.useMemo(
        () =>
            projects.flatMap((p) =>
                p.programs.map((pr) => ({
                    ...pr,
                    project_id: p.id,
                    project_code: p.code,
                    project_name: p.name,
                    parent_project: p,
                })),
            ),
        [projects],
    );

    // Build interactive slider slides from PO-uploaded gallery photos, program covers, and project showcases
    const slides = React.useMemo<SpotlightSlide[]>(() => {
        const list: SpotlightSlide[] = [];

        projects.forEach((p) => {
            p.programs.forEach((pr) => {
                if (pr.gallery && pr.gallery.length > 0) {
                    pr.gallery.forEach((g, idx) => {
                        list.push({
                            id: `gal-${pr.id}-${idx}`,
                            imageUrl: g.url,
                            badge: `Dokumentasi Program • ${pr.status}`,
                            projectCode: `${p.code} • ${pr.code}`,
                            title: pr.name,
                            subtitle: g.caption || pr.description || p.description || '',
                            progress: pr.progress_percent,
                            beneficiaries: p.target_beneficiaries,
                            project: p,
                        });
                    });
                } else {
                    list.push({
                        id: `prog-${pr.id}`,
                        imageUrl: pr.photo_url || '/images/program-showcase.jpg',
                        badge: `Program Aktif • ${pr.status}`,
                        projectCode: `${p.code} • ${pr.code}`,
                        title: pr.name,
                        subtitle: pr.description || p.description || '',
                        progress: pr.progress_percent,
                        beneficiaries: p.target_beneficiaries,
                        project: p,
                    });
                }
            });

            list.push({
                id: `proj-${p.id}`,
                imageUrl: '/images/public-hero.jpg',
                badge: `Proyek Publik • ${p.status}`,
                projectCode: p.code,
                title: p.name,
                subtitle: p.objectives || p.description || '',
                beneficiaries: p.target_beneficiaries,
                project: p,
            });
        });

        return list;
    }, [projects]);

    React.useEffect(() => {
        if (!autoPlay || slides.length <= 1) return;
        const timer = window.setInterval(() => {
            setSlideIndex((prev) => (prev + 1) % slides.length);
        }, 5000);
        return () => window.clearInterval(timer);
    }, [autoPlay, slides.length]);

    const currentSlide = slides[slideIndex] ?? null;

    return (
        <div className="min-h-screen bg-[#F5F8F6] text-[#111827]">
            <Head title="Portal Transparansi Publik" />

            <header className="border-b border-emerald-950/[0.06] bg-white/95 backdrop-blur sticky top-0 z-30">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                    <div className="flex items-center gap-3">
                        <BrandLogo variant="full" />
                        <span className="hidden sm:inline-block h-5 w-px bg-gray-200" />
                        <p className="hidden sm:block text-xs font-medium text-[#526058]">
                            Portal Transparansi Publik
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <a
                            href="#peta-kegiatan"
                            className="hidden md:inline-flex items-center gap-1 rounded-full px-3.5 py-2 text-xs font-medium text-[#144D29] hover:bg-[#E9F5EE]"
                        >
                            <MapPin className="h-3.5 w-3.5" />
                            Peta Kegiatan
                        </a>
                        <Link
                            href="/login"
                            className="inline-flex items-center gap-1.5 rounded-full bg-[#144D29] px-4 py-2 text-xs font-medium text-white shadow-sm shadow-[#144D29]/20 hover:bg-[#0F3B1F]"
                        >
                            <Lock className="h-3.5 w-3.5" />
                            Masuk Anggota
                        </Link>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-6xl px-4 py-8 sm:px-6 space-y-10">
                {/* HERO DENGAN ILUSTRASI MODERN */}
                <section className="overflow-hidden rounded-3xl border border-[#6B8E78]/25 bg-gradient-to-br from-[#E9F5EE] via-[#F2F9F4] to-white p-5 sm:p-8 shadow-sm">
                    <div className="grid grid-cols-1 items-center gap-6 lg:gap-8 lg:grid-cols-12">
                        <div className="lg:col-span-7 space-y-3.5 sm:space-y-4">
                            <Badge variant="sage">
                                <Globe className="mr-1 h-3 w-3" />
                                Ringkasan Transparansi Publik Terverifikasi
                            </Badge>
                            <h1 className="text-2xl sm:text-3xl lg:text-4xl font-bold tracking-tight text-[#144D29]">
                                {organizationProfile?.name ?? 'Social Project OS'}
                            </h1>
                            {organizationProfile?.tagline && (
                                <p className="text-base text-gray-800 leading-relaxed">
                                    {organizationProfile.tagline}
                                </p>
                            )}
                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 text-xs text-gray-700 pt-1">
                                {organizationProfile?.vision && (
                                    <div className="rounded-2xl bg-white/80 p-3.5 border border-emerald-950/[0.06]">
                                        <h3 className="font-bold text-[#144D29]">Visi</h3>
                                        <p className="mt-0.5 leading-relaxed">
                                            {organizationProfile.vision}
                                        </p>
                                    </div>
                                )}
                                {organizationProfile?.mission && (
                                    <div className="rounded-2xl bg-white/80 p-3.5 border border-emerald-950/[0.06]">
                                        <h3 className="font-bold text-[#144D29]">Misi</h3>
                                        <p className="mt-0.5 leading-relaxed">
                                            {organizationProfile.mission}
                                        </p>
                                    </div>
                                )}
                            </div>
                            <div className="flex flex-wrap gap-2.5 pt-2">
                                <a href="#spotlight-slider">
                                    <Button type="button">
                                        <Sparkles className="h-4 w-4" />
                                        Jelajahi Galeri Program
                                    </Button>
                                </a>
                                <a href="#peta-kegiatan">
                                    <Button type="button" variant="outline">
                                        <MapPin className="h-4 w-4" />
                                        Lihat Peta Lokasi
                                    </Button>
                                </a>
                            </div>
                        </div>

                        <div className="lg:col-span-5">
                            <div className="overflow-hidden rounded-3xl border-4 border-white shadow-lg shadow-[#144D29]/10">
                                <img
                                    src="/images/public-hero.jpg"
                                    alt="Ilustrasi Kolaborasi Relawan & Dampak Sosial"
                                    className="h-60 sm:h-72 w-full object-cover"
                                />
                            </div>
                        </div>
                    </div>
                </section>

                {/* Ringkasan Statistik */}
                <section className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <Card>
                        <CardContent className="p-5">
                            <p className="text-xs font-medium text-[#526058]">
                                Proyek & Program Publik
                            </p>
                            <p className="mt-1 text-2xl font-bold tabular-nums text-gray-900">
                                {projects.length} Proyek • {allPrograms.length} Program
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="p-5 flex items-start justify-between">
                            <div>
                                <p className="text-xs font-medium text-[#526058]">
                                    Jejak Karbon Terverifikasi (Bruto)
                                </p>
                                <p className="mt-1 text-2xl font-bold tabular-nums text-gray-900">
                                    {carbonSummary.gross_generated_tonnes} t CO₂e
                                </p>
                                <p className="text-xs text-[#144D29]">
                                    Emisi Terhindar (Terpisah): {carbonSummary.avoided_tonnes} t CO₂e
                                </p>
                            </div>
                            <Leaf className="h-5 w-5 text-[#144D29]" />
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="p-5 flex items-start justify-between">
                            <div>
                                <p className="text-xs font-medium text-[#526058]">
                                    Titik Lokasi Implementasi Publik
                                </p>
                                <p className="mt-1 text-2xl font-bold tabular-nums text-gray-900">
                                    {publicSites.length} Lokasi
                                </p>
                            </div>
                            <MapPin className="h-5 w-5 text-[#144D29]" />
                        </CardContent>
                    </Card>
                </section>

                {/* SLIDER FOTO & SPOTLIGHT PROGRAM INTERAKTIF */}
                {currentSlide && (
                    <section id="spotlight-slider" className="space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 className="text-xl font-bold text-gray-900 flex items-center gap-2">
                                    <Sparkles className="h-5 w-5 text-[#144D29]" />
                                    Sorotan Foto & Cerita Program
                                </h2>
                                <p className="text-xs text-[#526058]">
                                    Geser untuk melihat dokumentasi kegiatan, progres program, dan dampak nyata di lapangan.
                                </p>
                            </div>
                            {slides.length > 1 && (
                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={() => setAutoPlay(!autoPlay)}
                                        className="inline-flex items-center gap-1 rounded-full bg-white px-3 py-1.5 text-xs font-medium text-gray-700 border border-gray-200 hover:bg-[#E9F5EE] cursor-pointer"
                                    >
                                        {autoPlay ? (
                                            <>
                                                <Pause className="h-3.5 w-3.5" />
                                                Jeda
                                            </>
                                        ) : (
                                            <>
                                                <Play className="h-3.5 w-3.5" />
                                                Putar
                                            </>
                                        )}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setSlideIndex(
                                                (prev) => (prev - 1 + slides.length) % slides.length,
                                            )
                                        }
                                        className="flex h-9 w-9 items-center justify-center rounded-full bg-white border border-gray-200 text-gray-700 hover:bg-[#144D29] hover:text-white transition-colors cursor-pointer"
                                        aria-label="Slide sebelumnya"
                                    >
                                        <ChevronLeft className="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setSlideIndex((prev) => (prev + 1) % slides.length)
                                        }
                                        className="flex h-9 w-9 items-center justify-center rounded-full bg-white border border-gray-200 text-gray-700 hover:bg-[#144D29] hover:text-white transition-colors cursor-pointer"
                                        aria-label="Slide berikutnya"
                                    >
                                        <ChevronRight className="h-4 w-4" />
                                    </button>
                                </div>
                            )}
                        </div>

                        <div className="relative overflow-hidden rounded-3xl border border-emerald-950/10 bg-white shadow-md">
                            <div className="grid grid-cols-1 lg:grid-cols-12">
                                <div className="relative lg:col-span-7 h-64 sm:h-80 lg:h-[360px] bg-gray-100">
                                    <img
                                        key={currentSlide.id}
                                        src={currentSlide.imageUrl}
                                        alt={currentSlide.title}
                                        className="h-full w-full object-cover transition-opacity duration-500"
                                    />
                                    <div className="absolute top-4 left-4 flex flex-wrap gap-2">
                                        <span className="rounded-full bg-[#144D29]/90 px-3 py-1 text-[11px] font-semibold text-white backdrop-blur">
                                            {currentSlide.badge}
                                        </span>
                                    </div>
                                </div>

                                <div className="lg:col-span-5 p-6 sm:p-7 flex flex-col justify-between space-y-4">
                                    <div className="space-y-2.5">
                                        <p className="font-mono text-xs font-semibold text-[#144D29]">
                                            {currentSlide.projectCode}
                                        </p>
                                        <h3 className="text-xl font-bold text-gray-900 leading-snug">
                                            {currentSlide.title}
                                        </h3>
                                        <p className="text-sm text-[#526058] leading-relaxed line-clamp-4">
                                            {currentSlide.subtitle}
                                        </p>

                                        {typeof currentSlide.progress === 'number' && (
                                            <div className="pt-2 space-y-1">
                                                <div className="flex justify-between text-xs">
                                                    <span className="text-[#526058]">
                                                        Capaian Progres Program
                                                    </span>
                                                    <span className="font-bold text-[#144D29]">
                                                        {currentSlide.progress}%
                                                    </span>
                                                </div>
                                                <div className="h-2.5 w-full overflow-hidden rounded-full bg-[#E9F5EE]">
                                                    <div
                                                        className="h-full rounded-full bg-[#144D29] transition-all duration-500"
                                                        style={{
                                                            width: `${Math.min(100, currentSlide.progress)}%`,
                                                        }}
                                                    />
                                                </div>
                                            </div>
                                        )}

                                        {typeof currentSlide.beneficiaries === 'number' && (
                                            <p className="text-xs text-gray-700 pt-1">
                                                Target Penerima Manfaat:{' '}
                                                <strong className="text-[#144D29]">
                                                    {currentSlide.beneficiaries.toLocaleString(
                                                        'id-ID',
                                                    )}{' '}
                                                    jiwa
                                                </strong>
                                            </p>
                                        )}
                                    </div>

                                    <div className="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-gray-100">
                                        <Button
                                            type="button"
                                            size="sm"
                                            onClick={() => setDetailProject(currentSlide.project)}
                                        >
                                            <Eye className="h-3.5 w-3.5" />
                                            Lihat Detail Lengkap
                                        </Button>

                                        {slides.length > 1 && (
                                            <div className="flex items-center gap-1.5">
                                                {slides.map((s, idx) => (
                                                    <button
                                                        key={s.id}
                                                        type="button"
                                                        onClick={() => setSlideIndex(idx)}
                                                        className={`h-2 rounded-full transition-all cursor-pointer ${
                                                            idx === slideIndex
                                                                ? 'w-6 bg-[#144D29]'
                                                                : 'w-2 bg-gray-300 hover:bg-[#144D29]/50'
                                                        }`}
                                                        aria-label={`Slide ${idx + 1}`}
                                                    />
                                                ))}
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                )}

                {/* PETA KEGIATAN & TITIK IMPLEMENTASI PROGRAM */}
                <section id="peta-kegiatan" className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-xl font-bold text-gray-900 flex items-center gap-2">
                                <MapPin className="h-5 w-5 text-[#144D29]" />
                                Peta Kegiatan & Lokasi Program
                            </h2>
                            <p className="text-xs text-[#526058]">
                                Klik titik hijau di peta untuk melihat detail kegiatan, program, dan penerima manfaat pada lokasi tersebut.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-1.5">
                            <button
                                type="button"
                                onClick={() => setMapProjectFilter('all')}
                                className={`rounded-full px-3.5 py-1.5 text-xs font-semibold cursor-pointer ${
                                    mapProjectFilter === 'all'
                                        ? 'bg-[#144D29] text-white'
                                        : 'bg-white text-gray-600 hover:bg-[#E9F5EE]'
                                }`}
                            >
                                Semua Proyek ({publicSites.length})
                            </button>
                            {projects.map((p) => (
                                <button
                                    key={p.id}
                                    type="button"
                                    onClick={() => setMapProjectFilter(p.id)}
                                    className={`rounded-full px-3.5 py-1.5 text-xs font-semibold cursor-pointer ${
                                        mapProjectFilter === p.id
                                            ? 'bg-[#144D29] text-white'
                                            : 'bg-white text-gray-600 hover:bg-[#E9F5EE]'
                                    }`}
                                >
                                    {p.code}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                        <div className="lg:col-span-2">
                            <PublicActivityMap
                                sites={publicSites}
                                selectedProjectId={mapProjectFilter}
                                onSelectSite={setSelectedSite}
                            />
                        </div>

                        <Card className="h-fit">
                            <CardHeader className="pb-2">
                                <CardTitle className="text-base">Detail Lokasi Terpilih</CardTitle>
                                <CardDescription>
                                    Informasi lokasi implementasi yang telah diverifikasi persetujuan privasinya.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-3 text-xs">
                                {selectedSite ? (
                                    <>
                                        <img
                                            src={
                                                selectedSite.photo_url ||
                                                '/images/program-showcase.jpg'
                                            }
                                            alt={selectedSite.name}
                                            className="h-40 w-full rounded-2xl object-cover"
                                        />

                                        <div className="space-y-1.5">
                                            <div className="flex items-center justify-between gap-2">
                                                <h4 className="text-sm font-bold text-gray-900">
                                                    {selectedSite.name}
                                                </h4>
                                                <Badge variant="success">{selectedSite.status}</Badge>
                                            </div>
                                            {selectedSite.address && (
                                                <p className="text-[#526058]">
                                                    {selectedSite.address}
                                                </p>
                                            )}
                                            <p className="text-gray-700">
                                                <strong>Proyek:</strong>{' '}
                                                {selectedSite.project_name}
                                            </p>
                                            {selectedSite.program_name && (
                                                <p className="text-gray-700">
                                                    <strong>Program:</strong>{' '}
                                                    {selectedSite.program_name}
                                                </p>
                                            )}
                                            <div className="rounded-xl bg-[#F4F9F6] p-3 flex items-center justify-between">
                                                <span className="text-[#526058]">
                                                    Penerima Manfaat
                                                </span>
                                                <span className="font-bold text-[#144D29]">
                                                    {selectedSite.actual_beneficiaries.toLocaleString(
                                                        'id-ID',
                                                    )}{' '}
                                                    /{' '}
                                                    {selectedSite.beneficiary_target.toLocaleString(
                                                        'id-ID',
                                                    )}{' '}
                                                    jiwa
                                                </span>
                                            </div>
                                        </div>
                                    </>
                                ) : (
                                    <p className="text-[#526058] py-8 text-center">
                                        Belum ada titik lokasi publik yang ditampilkan.
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </section>

                {/* GALERI PROGRAM & FOTO KEGIATAN */}
                {allPrograms.length > 0 && (
                    <section className="space-y-4">
                        <div>
                            <h2 className="text-xl font-bold text-gray-900 flex items-center gap-2">
                                <Layers className="h-5 w-5 text-[#144D29]" />
                                Program & Dokumentasi Lapangan
                            </h2>
                            <p className="text-xs text-[#526058]">
                                Rincian program aktif, dokumentasi foto, serta capaian progres di lapangan.
                            </p>
                        </div>

                        <div className="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                            {allPrograms.map((pr) => (
                                <Card
                                    key={pr.id}
                                    className="overflow-hidden flex flex-col hover:-translate-y-0.5 transition-transform"
                                >
                                    <div className="relative h-44 w-full bg-gray-100">
                                        <img
                                            src={pr.photo_url || '/images/program-showcase.jpg'}
                                            alt={pr.name}
                                            className="h-full w-full object-cover"
                                        />
                                        <span className="absolute top-3 left-3 rounded-full bg-[#144D29]/90 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-white">
                                            {pr.code}
                                        </span>
                                    </div>

                                    <CardContent className="p-4 flex-1 flex flex-col justify-between space-y-3 text-xs">
                                        <div className="space-y-1.5">
                                            <div className="flex items-center justify-between gap-2">
                                                <Badge variant="sage">{pr.status}</Badge>
                                                <span className="font-bold text-[#144D29]">
                                                    Progres {pr.progress_percent}%
                                                </span>
                                            </div>
                                            <h3 className="text-sm font-bold text-gray-900">
                                                {pr.name}
                                            </h3>
                                            {pr.description && (
                                                <p className="text-[#526058] line-clamp-3 leading-relaxed">
                                                    {pr.description}
                                                </p>
                                            )}
                                        </div>

                                        <div className="space-y-2.5 pt-1">
                                            <div className="h-2 w-full overflow-hidden rounded-full bg-[#E9F5EE]">
                                                <div
                                                    className="h-full rounded-full bg-[#144D29]"
                                                    style={{
                                                        width: `${Math.min(100, pr.progress_percent)}%`,
                                                    }}
                                                />
                                            </div>
                                            <div className="flex items-center justify-between gap-2">
                                                {pr.start_date && (
                                                    <span className="text-[11px] text-[#526058] flex items-center gap-1">
                                                        <Calendar className="h-3 w-3" />
                                                        {pr.start_date}
                                                    </span>
                                                )}
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setDetailProject(pr.parent_project)
                                                    }
                                                    className="font-semibold text-[#144D29] hover:underline cursor-pointer"
                                                >
                                                    Detail →
                                                </button>
                                            </div>
                                        </div>
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    </section>
                )}

                {/* PROYEK PUBLIK YANG DISETUJUI */}
                <section className="space-y-4">
                    <h2 className="text-xl font-bold text-gray-900">
                        Proyek Publik yang Disetujui
                    </h2>
                    {projects.length === 0 ? (
                        <Card>
                            <CardContent className="py-10 text-center text-sm text-[#526058]">
                                Belum ada proyek yang disetujui untuk dipublikasikan ke portal publik.
                            </CardContent>
                        </Card>
                    ) : (
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            {projects.map((p) => (
                                <Card key={p.id}>
                                    <CardHeader>
                                        <div className="flex items-center justify-between">
                                            <span className="font-mono text-xs text-[#526058]">
                                                {p.code}
                                            </span>
                                            <Badge variant="sage">{p.status}</Badge>
                                        </div>
                                        <CardTitle className="text-lg">{p.name}</CardTitle>
                                        {p.description && (
                                            <CardDescription>{p.description}</CardDescription>
                                        )}
                                    </CardHeader>
                                    <CardContent className="space-y-3 text-xs">
                                        <div className="flex flex-wrap items-center gap-4 text-gray-700">
                                            <span className="inline-flex items-center gap-1">
                                                <Users className="h-3.5 w-3.5 text-[#144D29]" />
                                                Target Penerima Manfaat:{' '}
                                                <strong>
                                                    {p.target_beneficiaries.toLocaleString('id-ID')}{' '}
                                                    jiwa
                                                </strong>
                                            </span>
                                            {p.start_date && (
                                                <span className="inline-flex items-center gap-1 text-[#526058]">
                                                    <Calendar className="h-3.5 w-3.5" />
                                                    {p.start_date} – {p.end_date ?? 'Berjalan'}
                                                </span>
                                            )}
                                        </div>

                                        {p.programs.length > 0 && (
                                            <div className="space-y-1.5 border-t border-gray-100 pt-2.5">
                                                {p.programs.map((pr) => (
                                                    <div
                                                        key={pr.code}
                                                        className="flex items-center justify-between text-gray-700"
                                                    >
                                                        <span>{pr.name}</span>
                                                        <span className="font-semibold text-[#144D29]">
                                                            {pr.progress_percent}%
                                                        </span>
                                                    </div>
                                                ))}
                                            </div>
                                        )}

                                        <div className="pt-2">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() => setDetailProject(p)}
                                            >
                                                <Eye className="h-3.5 w-3.5" />
                                                Lihat Detail Proyek & Program
                                            </Button>
                                        </div>
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    )}
                </section>

                {/* Indikator Dampak Terverifikasi */}
                {verifiedImpacts.length > 0 && (
                    <section className="space-y-4">
                        <h2 className="text-xl font-bold text-gray-900 flex items-center gap-2">
                            <TrendingUp className="h-5 w-5 text-[#144D29]" />
                            Indikator Dampak Terverifikasi (ROI & SROI)
                        </h2>
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {verifiedImpacts.map((imp, idx) => (
                                <Card key={idx}>
                                    <CardContent className="p-5">
                                        <Badge variant="success">{imp.type.toUpperCase()}</Badge>
                                        <p className="mt-2 text-sm font-semibold text-gray-900">
                                            {imp.outcome_name}
                                        </p>
                                        <p className="mt-1 text-2xl font-bold text-[#144D29]">
                                            {imp.type === 'sroi'
                                                ? `${imp.calculated_ratio}x`
                                                : `${imp.calculated_ratio}%`}
                                        </p>
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    </section>
                )}
            </main>

            {/* Modal Detail Proyek & Program */}
            {detailProject && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4 backdrop-blur-xs">
                    <div className="max-h-[85vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl space-y-5">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <div className="flex items-center gap-2">
                                    <Badge variant="success">{detailProject.code}</Badge>
                                    <Badge variant="sage">{detailProject.status}</Badge>
                                </div>
                                <h3 className="mt-2 text-xl font-bold text-gray-900">
                                    {detailProject.name}
                                </h3>
                            </div>
                            <button
                                type="button"
                                onClick={() => setDetailProject(null)}
                                className="rounded-full p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700 cursor-pointer"
                            >
                                <X className="h-5 w-5" />
                            </button>
                        </div>

                        {detailProject.description && (
                            <p className="text-sm text-gray-700 leading-relaxed">
                                {detailProject.description}
                            </p>
                        )}

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 text-xs">
                            {detailProject.objectives && (
                                <div className="rounded-2xl bg-[#F8FBF9] p-3.5">
                                    <p className="font-bold text-[#144D29] flex items-center gap-1.5">
                                        <Target className="h-3.5 w-3.5" />
                                        Tujuan Proyek
                                    </p>
                                    <p className="mt-1 text-gray-700">{detailProject.objectives}</p>
                                </div>
                            )}
                            {detailProject.expected_outputs && (
                                <div className="rounded-2xl bg-[#F8FBF9] p-3.5">
                                    <p className="font-bold text-[#144D29]">Output Diharapkan</p>
                                    <p className="mt-1 text-gray-700">
                                        {detailProject.expected_outputs}
                                    </p>
                                </div>
                            )}
                            {detailProject.expected_outcomes && (
                                <div className="rounded-2xl bg-[#F8FBF9] p-3.5">
                                    <p className="font-bold text-[#144D29]">Outcome Diharapkan</p>
                                    <p className="mt-1 text-gray-700">
                                        {detailProject.expected_outcomes}
                                    </p>
                                </div>
                            )}
                            {detailProject.expected_impact && (
                                <div className="rounded-2xl bg-[#F8FBF9] p-3.5">
                                    <p className="font-bold text-[#144D29]">Dampak Jangka Panjang</p>
                                    <p className="mt-1 text-gray-700">
                                        {detailProject.expected_impact}
                                    </p>
                                </div>
                            )}
                        </div>

                        <div className="space-y-2.5">
                            <p className="text-xs font-bold uppercase tracking-wider text-[#526058]">
                                Daftar Program ({detailProject.programs.length})
                            </p>
                            {detailProject.programs.map((pr) => (
                                <div
                                    key={pr.id}
                                    className="rounded-2xl border border-gray-100 bg-[#F8FBF9] p-3.5 text-xs space-y-1.5"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-bold text-gray-900">
                                            {pr.code} — {pr.name}
                                        </span>
                                        <Badge variant="success">{pr.progress_percent}%</Badge>
                                    </div>
                                    {pr.description && (
                                        <p className="text-gray-700">{pr.description}</p>
                                    )}
                                    {pr.objectives && (
                                        <p className="text-[#144D29]">
                                            <strong>Tujuan Program:</strong> {pr.objectives}
                                        </p>
                                    )}
                                    {pr.gallery && pr.gallery.length > 0 && (
                                        <div className="pt-2">
                                            <p className="text-[11px] font-semibold text-[#526058] mb-1.5">
                                                Dokumentasi Foto Dampak ({pr.gallery.length}):
                                            </p>
                                            <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                                {pr.gallery.map((g, gi) => (
                                                    <a
                                                        key={gi}
                                                        href={g.url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="block overflow-hidden rounded-xl border border-gray-200 bg-white"
                                                    >
                                                        <img
                                                            src={g.url}
                                                            alt={g.caption}
                                                            className="h-24 w-full object-cover hover:scale-105 transition-transform"
                                                        />
                                                        {g.caption && (
                                                            <p className="truncate px-2 py-1 text-[10px] text-gray-700">
                                                                {g.caption}
                                                            </p>
                                                        )}
                                                    </a>
                                                ))}
                                            </div>
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>

                        <div className="flex justify-end">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setDetailProject(null)}
                            >
                                Tutup
                            </Button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
