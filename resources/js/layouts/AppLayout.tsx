import * as React from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import {
    Award,
    BarChart3,
    Bell,
    BookOpen,
    Building2,
    Calendar,
    CheckCircle2,
    CheckSquare,
    ClipboardCheck,
    Compass,
    FileCheck2,
    FileSpreadsheet,
    FolderKanban,
    FolderOpen,
    Gavel,
    Globe,
    HelpCircle,
    Layers,
    LayoutDashboard,
    Leaf,
    ListTodo,
    LogOut,
    MapPin,
    Megaphone,
    Menu,
    MessageSquareWarning,
    NotebookPen,
    Plus,
    QrCode,
    Radar,
    ShieldAlert,
    ShieldCheck,
    Sparkles,
    TrendingUp,
    UserCheck,
    UserCircle2,
    UserPlus,
    Wallet,
    X,
} from 'lucide-react';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { VirtualAssistantWidget } from '@/components/shared/VirtualAssistantWidget';
import { cn, hasPermission } from '@/lib/utils';
import type { SharedPageProps } from '@/types';

interface NavItem {
    label: string;
    href: string;
    icon: React.ComponentType<{ className?: string }>;
    visible: boolean;
}

export function AppLayout({
    title,
    subtitle,
    primaryAction,
    children,
}: {
    title: string;
    subtitle?: string;
    primaryAction?: React.ReactNode;
    children: React.ReactNode;
}) {
    const { auth, organization, flash, impersonation } = usePage<SharedPageProps>().props;
    const [mobileMenuOpen, setMobileMenuOpen] = React.useState(false);
    const [impersonateOpen, setImpersonateOpen] = React.useState(false);
    const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';

    const handleImpersonate = (userId: number) => {
        setImpersonateOpen(false);
        router.post(`/impersonate/${userId}`);
    };

    const handleLeaveImpersonation = () => {
        setImpersonateOpen(false);
        router.post('/impersonate-leave');
    };

    const permissions = auth.user?.permissions ?? [];

    const rolePrefixMap: Record<string, string> = {
        super_admin: '/super-admin',
        board: '/board',
        project_advisor: '/project-advisor',
        project_officer: '/project-officer',
        program_leader: '/program-leader',
        volunteer: '/volunteer',
        partner: '/partner',
    };
    const rolePrefix = rolePrefixMap[auth.user?.role ?? ''] ?? '';

    const navItems: NavItem[] = [
        { label: 'Beranda', href: `${rolePrefix}/dashboard`, icon: LayoutDashboard, visible: true },
        { label: 'Ruang Pribadi', href: '/personal', icon: ListTodo, visible: true },
        {
            label: 'Jelajah & Redeem',
            href: `${rolePrefix}/explore`,
            icon: Compass,
            visible: auth.user?.role === 'volunteer',
        },
        {
            label: 'Anggota YOTA & Redeem',
            href: `${rolePrefix}/yota-management`,
            icon: ShieldCheck,
            visible: auth.user?.role === 'super_admin',
        },
        {
            label: 'Executive Control Center',
            href: `${rolePrefix}/control-center`,
            icon: Radar,
            visible: auth.user?.role === 'board',
        },
        {
            label: 'Decision Log & Mandat',
            href: `${rolePrefix}/decisions`,
            icon: Gavel,
            visible: auth.user?.role === 'board',
        },
        {
            label: 'Evaluasi Advisor',
            href: `${rolePrefix}/advisor-evaluations`,
            icon: Award,
            visible: auth.user?.role === 'board',
        },
        {
            label: 'PO Control Center',
            href: `${rolePrefix}/control-center`,
            icon: Radar,
            visible: auth.user?.role === 'project_officer',
        },
        {
            label: 'Advisor Action Center',
            href: `${rolePrefix}/action-center`,
            icon: Compass,
            visible: auth.user?.role === 'project_advisor',
        },
        {
            label: 'Arahan Advisor',
            href: `${rolePrefix}/advisor-directions`,
            icon: Compass,
            visible: auth.user?.role === 'project_officer',
        },
        {
            label: 'Evaluasi PO',
            href:
                auth.user?.role === 'project_officer'
                    ? `${rolePrefix}/my-evaluations`
                    : `${rolePrefix}/po-evaluations`,
            icon: Award,
            visible:
                auth.user?.role === 'project_advisor' ||
                auth.user?.role === 'project_officer',
        },
        {
            label: 'Proyek',
            href: `${rolePrefix}/projects`,
            icon: FolderKanban,
            visible: hasPermission(permissions, 'projects.view'),
        },
        {
            label: 'Program',
            href: `${rolePrefix}/programs`,
            icon: Layers,
            visible: hasPermission(permissions, 'programs.view'),
        },
        { label: 'Dokumen & Folder', href: `${rolePrefix}/documents`, icon: FolderOpen, visible: true },
        {
            label: 'Tugas',
            href: `${rolePrefix}/tasks`,
            icon: CheckSquare,
            visible: hasPermission(permissions, 'tasks.view') && auth.user?.role !== 'board',
        },
        {
            label: 'Kalender & Agenda',
            href: `${rolePrefix}/calendar`,
            icon: Calendar,
            visible: hasPermission(permissions, 'events.view'),
        },
        {
            label: 'Absensi QR',
            href: `${rolePrefix}/attendance`,
            icon: QrCode,
            visible:
                hasPermission(permissions, 'attendance.scan') ||
                hasPermission(permissions, 'attendance.view_own'),
        },
        {
            label: 'Logbook Harian',
            href: `${rolePrefix}/logbooks`,
            icon: NotebookPen,
            visible:
                hasPermission(permissions, 'logbooks.submit') ||
                hasPermission(permissions, 'logbooks.review'),
        },
        {
            label: 'Laporan Progres',
            href: `${rolePrefix}/reports`,
            icon: FileSpreadsheet,
            visible:
                hasPermission(permissions, 'reports.individual.submit') ||
                hasPermission(permissions, 'reports.weekly.submit') ||
                hasPermission(permissions, 'reports.weekly.approve') ||
                hasPermission(permissions, 'reports.monthly.submit') ||
                hasPermission(permissions, 'reports.monthly.approve'),
        },
        {
            label: 'Kontribusi & Dampak',
            href: `${rolePrefix}/contributions`,
            icon: Award,
            visible: auth.user?.role === 'volunteer',
        },
        {
            label: 'Evaluasi Mandiri',
            href: `${rolePrefix}/evaluations`,
            icon: ClipboardCheck,
            visible: auth.user?.role === 'volunteer' && hasPermission(permissions, 'evaluations.self.submit'),
        },
        {
            label: 'KPI & Kinerja',
            href: `${rolePrefix}/kpi`,
            icon: BarChart3,
            visible:
                hasPermission(permissions, 'kpi.view_own') ||
                hasPermission(permissions, 'kpi.configure') ||
                hasPermission(permissions, 'kpi.verify'),
        },
        {
            label: 'Keuangan & RAB',
            href: `${rolePrefix}/finance`,
            icon: Wallet,
            visible:
                hasPermission(permissions, 'finance.view_summary') ||
                hasPermission(permissions, 'expenses.request'),
        },
        {
            label: 'Akuntansi Karbon',
            href: `${rolePrefix}/carbon`,
            icon: Leaf,
            visible:
                hasPermission(permissions, 'carbon.manage') ||
                hasPermission(permissions, 'carbon.verify'),
        },
        {
            label: 'Dampak (ROI / SROI)',
            href: `${rolePrefix}/impact`,
            icon: TrendingUp,
            visible:
                hasPermission(permissions, 'impact.manage') ||
                hasPermission(permissions, 'impact.verify'),
        },
        { label: 'Peta Lokasi Proyek', href: `${rolePrefix}/map`, icon: MapPin, visible: true },
        {
            label: 'Laporan Akhir',
            href: `${rolePrefix}/final-reports`,
            icon: FileCheck2,
            visible:
                hasPermission(permissions, 'final_reports.generate') ||
                hasPermission(permissions, 'final_reports.approve'),
        },
        {
            label: 'Risiko & Kendala',
            href: `${rolePrefix}/risks`,
            icon: ShieldAlert,
            visible: auth.user?.role === 'project_officer',
        },
        {
            label: 'Communication Center',
            href: `${rolePrefix}/communication-center`,
            icon: Megaphone,
            visible: auth.user?.role === 'project_officer',
        },
        {
            label: 'Komunikasi Tim',
            href: `${rolePrefix}/communication`,
            icon: Megaphone,
            visible:
                auth.user?.role === 'program_leader' ||
                auth.user?.role === 'volunteer',
        },
        { label: 'Pusat SOP', href: `${rolePrefix}/sops`, icon: BookOpen, visible: auth.user?.role !== 'partner' },
        { label: 'Pengaduan & Masukan', href: `${rolePrefix}/complaints`, icon: MessageSquareWarning, visible: true },
        { label: 'Notifikasi', href: `${rolePrefix}/notifications`, icon: Bell, visible: true },
        { label: 'Personal AI & LinkedIn', href: '/ai-workspace', icon: Sparkles, visible: true },
        { label: 'Panduan & Tutorial', href: '/guide', icon: HelpCircle, visible: true },
        {
            label: 'Atur Portal Publik',
            href: `${rolePrefix}/public-portal`,
            icon: Globe,
            visible: auth.user?.role === 'project_officer',
        },
        { label: 'Portal Publik', href: '/public', icon: Globe, visible: true },
        { label: 'Profil & QR Saya', href: `${rolePrefix}/profile`, icon: UserCircle2, visible: true },
        {
            label: 'Undangan Anggota',
            href: `${rolePrefix}/invitations`,
            icon: UserPlus,
            visible: hasPermission(permissions, 'invitations.manage'),
        },
        {
            label: 'Pengaturan Organisasi',
            href: `${rolePrefix}/organization`,
            icon: Building2,
            visible: hasPermission(permissions, 'organization.manage'),
        },
        {
            label: 'Log Audit Sistem',
            href: `${rolePrefix}/audit-logs`,
            icon: ShieldCheck,
            visible: hasPermission(permissions, 'audit_logs.view'),
        },
    ].filter((item) => item.visible);

    const handleLogout = () => {
        router.post('/logout');
    };

    const userInitials = (auth.user?.name ?? 'U')
        .split(' ')
        .slice(0, 2)
        .map((n) => n[0])
        .join('')
        .toUpperCase();

    return (
        <div className="min-h-screen bg-[#F5F8F6] text-[#111827] flex flex-col lg:flex-row">
            {/* Desktop Sidebar — Impact Project & Social Action OS (Deep Forest Green) */}
            <aside className="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 lg:left-0 z-30 bg-[#0D381E] text-white overflow-hidden">
                {/* Botanical Mountain & Leaf Silhouette */}
                <svg
                    viewBox="0 0 260 220"
                    className="pointer-events-none absolute bottom-0 left-0 w-full h-44 text-[#1A5A34]/45"
                    fill="currentColor"
                    preserveAspectRatio="none"
                >
                    <path d="M0 220 L75 110 L145 165 L220 85 L260 135 L260 220 Z" />
                    <path d="M0 220 L110 140 L185 185 L260 120 L260 220 Z" opacity="0.6" />
                </svg>

                <div className="relative z-10 flex h-16 items-center justify-between border-b border-white/10 px-5">
                    <Link href="/dashboard" className="flex items-center gap-2.5 min-w-0">
                        <img
                            src="/logo.png"
                            alt="Yota Adiwidya Center"
                            className="h-9 w-auto max-w-[110px] object-contain brightness-0 invert shrink-0"
                        />
                        <div className="h-7 w-px bg-white/25 shrink-0" />
                        <div className="min-w-0">
                            <p className="truncate text-base font-extrabold tracking-wider leading-none text-white">OS</p>
                            <p className="truncate text-[10px] text-emerald-200/85 mt-0.5">Project &amp; Action OS</p>
                        </div>
                    </Link>
                </div>

                <div className="relative z-10 px-4 pt-3 pb-1 flex flex-wrap items-center gap-1.5">
                    <span className="inline-flex items-center rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-100">
                        {auth.user?.role_label ?? 'Workspace'}
                    </span>
                    {auth.user?.role === 'volunteer' && auth.user?.membership_type_label && (
                        <span className="inline-flex items-center rounded-full bg-amber-400/20 px-2.5 py-0.5 text-[10px] font-semibold text-amber-200 border border-amber-300/30">
                            {auth.user.membership_type_label}
                        </span>
                    )}
                </div>

                <nav className="relative z-10 flex-1 space-y-1 overflow-y-auto p-3">
                    {navItems.map((item) => {
                        const Icon = item.icon;
                        const active = currentPath.startsWith(item.href);
                        return (
                            <Link
                                key={item.href}
                                href={item.href}
                                className={cn(
                                    'flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-all',
                                    active
                                        ? 'bg-white text-[#0D381E] font-semibold shadow-sm'
                                        : 'text-emerald-100/80 hover:bg-white/10 hover:text-white',
                                )}
                            >
                                <Icon className="h-4 w-4 shrink-0" />
                                <span className="truncate">{item.label}</span>
                            </Link>
                        );
                    })}
                </nav>

                <div className="relative z-10 border-t border-white/10 p-3 bg-[#0A2D18]/80">
                    <Link
                        href="/profile"
                        className="mb-2 flex items-center gap-2.5 rounded-xl bg-white/10 px-3 py-2.5 hover:bg-white/15 transition-colors"
                    >
                        <div className="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-emerald-400/20 border border-white/20 text-xs font-semibold text-white">
                            {auth.user?.avatar_url ? (
                                <img
                                    src={auth.user.avatar_url}
                                    alt={auth.user.name}
                                    className="h-full w-full object-cover"
                                />
                            ) : (
                                userInitials
                            )}
                        </div>
                        <div className="min-w-0">
                            <p className="truncate text-xs font-semibold text-white">
                                {auth.user?.name}
                            </p>
                            <p className="truncate text-[11px] text-emerald-200/80">
                                {auth.user?.email}
                            </p>
                        </div>
                    </Link>
                    <button
                        type="button"
                        onClick={handleLogout}
                        className="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-xs font-medium text-emerald-200/85 hover:bg-rose-500/20 hover:text-white transition-colors cursor-pointer"
                    >
                        <LogOut className="h-4 w-4" />
                        Keluar
                    </button>
                </div>
            </aside>

            {/* Mobile Top Header */}
            <header className="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-emerald-950/[0.06] bg-white/95 backdrop-blur px-4 lg:hidden">
                <Link href="/dashboard" className="flex items-center gap-2">
                    <BrandLogo variant="icon" className="h-9 w-9" />
                    <div className="leading-tight">
                        <p className="text-sm font-semibold text-gray-900">
                            {organization?.name ?? 'Social Project OS'}
                        </p>
                        <p className="text-[11px] text-[#526058]">{auth.user?.role_label}</p>
                    </div>
                </Link>
                <div className="flex items-center gap-2">
                    <Link
                        href="/notifications"
                        className="flex h-9 w-9 items-center justify-center rounded-full bg-[#F5F8F6] text-gray-700 hover:bg-[#E9F5EE] hover:text-[#144D29]"
                        aria-label="Notifications"
                    >
                        <Bell className="h-4 w-4" />
                    </Link>
                    <button
                        type="button"
                        onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
                        className="flex h-9 w-9 items-center justify-center rounded-full bg-[#F5F8F6] text-gray-700 hover:bg-[#E9F5EE]"
                        aria-label="Toggle navigation"
                    >
                        {mobileMenuOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
                    </button>
                </div>
            </header>

            {mobileMenuOpen && (
                <div className="fixed inset-x-0 top-16 bottom-16 z-30 overflow-y-auto border-b border-gray-200 bg-white p-3 shadow-lg lg:hidden">
                    <nav className="space-y-1">
                        {navItems.map((item) => {
                            const Icon = item.icon;
                            const active = currentPath.startsWith(item.href);
                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    onClick={() => setMobileMenuOpen(false)}
                                    className={cn(
                                        'flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium',
                                        active
                                            ? 'bg-[#144D29] text-white'
                                            : 'text-gray-700 hover:bg-[#E9F5EE]/70',
                                    )}
                                >
                                    <Icon className="h-4 w-4" />
                                    {item.label}
                                </Link>
                            );
                        })}
                        <button
                            type="button"
                            onClick={handleLogout}
                            className="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-red-700 hover:bg-red-50"
                        >
                            <LogOut className="h-4 w-4" />
                            Keluar
                        </button>
                    </nav>
                </div>
            )}

            {/* Main Content */}
            <main className="flex-1 min-w-0 lg:pl-64 pb-28 lg:pb-12">
                {/* Desktop Top Bar (Matching Impact OS Mockup) */}
                <div className="hidden lg:flex sticky top-0 z-20 h-16 items-center justify-between border-b border-emerald-950/[0.06] bg-white/95 backdrop-blur px-8">
                    <Link
                        href="/ai-workspace"
                        className="flex w-full max-w-md items-center justify-between rounded-xl bg-[#F4F6F3] border border-slate-200/80 px-4 py-2 text-sm text-slate-500 hover:border-[#144D29]/40 transition"
                    >
                        <span className="truncate">Cari proyek, tugas, dokumen, atau bertanya ke AI...</span>
                        <span className="ml-3 rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[11px] font-mono text-slate-400">
                            ⌘K
                        </span>
                    </Link>

                    <div className="flex items-center gap-3">
                        {impersonation?.can_impersonate && (
                            <div className="relative">
                                <button
                                    type="button"
                                    onClick={() => setImpersonateOpen((prev) => !prev)}
                                    className={cn(
                                        'inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition border',
                                        impersonation.active
                                            ? 'bg-amber-100 border-amber-300 text-amber-950 hover:bg-amber-200'
                                            : 'bg-[#E8F3EB] border-[#144D29]/20 text-[#144D29] hover:bg-emerald-100',
                                    )}
                                >
                                    <UserCheck className="h-4 w-4" />
                                    <span>{impersonation.active ? 'Ganti Akun' : 'Impersonate'}</span>
                                </button>

                                {impersonateOpen && (
                                    <div className="absolute right-0 mt-2 w-72 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl z-50">
                                        <div className="px-2.5 py-1.5 border-b border-slate-100 flex items-center justify-between">
                                            <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                                Masuk Sebagai Akun
                                            </p>
                                            {impersonation.active && (
                                                <button
                                                    type="button"
                                                    onClick={handleLeaveImpersonation}
                                                    className="text-[11px] font-bold text-amber-700 hover:underline"
                                                >
                                                    Kembali Asli
                                                </button>
                                            )}
                                        </div>
                                        <div className="max-h-72 overflow-y-auto py-1 space-y-0.5">
                                            {impersonation.accounts.map((acc) => {
                                                const isCurrent = acc.id === auth.user?.id;
                                                return (
                                                    <button
                                                        key={acc.id}
                                                        type="button"
                                                        disabled={isCurrent}
                                                        onClick={() => handleImpersonate(acc.id)}
                                                        className={cn(
                                                            'w-full text-left px-2.5 py-2 rounded-xl transition flex items-center justify-between gap-2',
                                                            isCurrent
                                                                ? 'bg-emerald-50 text-[#144D29] cursor-default'
                                                                : 'hover:bg-slate-100 text-slate-800',
                                                        )}
                                                    >
                                                        <div className="min-w-0">
                                                            <p className="text-xs font-bold truncate">{acc.name}</p>
                                                            <p className="text-[11px] text-slate-500 truncate">{acc.email}</p>
                                                        </div>
                                                        <span className="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">
                                                            {isCurrent ? 'Aktif' : acc.role_label ?? 'User'}
                                                        </span>
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    </div>
                                )}
                            </div>
                        )}
                        <Link
                            href="/guide"
                            className="flex h-9 w-9 items-center justify-center rounded-full text-slate-600 hover:bg-[#F4F6F3] hover:text-[#144D29]"
                            title="Panduan"
                        >
                            <HelpCircle className="h-5 w-5" />
                        </Link>
                        <Link
                            href="/notifications"
                            className="relative flex h-9 w-9 items-center justify-center rounded-full text-slate-600 hover:bg-[#F4F6F3] hover:text-[#144D29]"
                            title="Notifikasi"
                        >
                            <Bell className="h-5 w-5" />
                            <span className="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-amber-500 ring-2 ring-white" />
                        </Link>
                        <Link
                            href="/profile"
                            className="flex items-center gap-2.5 rounded-full py-1 pl-1 pr-3 hover:bg-[#F4F6F3] transition"
                        >
                            <div className="flex h-8 w-8 items-center justify-center rounded-full bg-[#144D29] text-xs font-bold text-white">
                                {userInitials}
                            </div>
                            <div className="leading-tight">
                                <p className="text-xs font-bold text-slate-900">{auth.user?.name}</p>
                                <p className="text-[11px] text-slate-500">{auth.user?.role_label}</p>
                            </div>
                        </Link>
                    </div>
                </div>

                <div className="mx-auto max-w-6xl px-3.5 py-5 sm:px-6 sm:py-6 lg:px-8">
                    {impersonation?.active && (
                        <div className="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 shadow-2xs">
                            <div className="flex items-center gap-2.5">
                                <UserCheck className="h-4 w-4 shrink-0 text-amber-700" />
                                <span>
                                    <strong>Mode Impersonate:</strong> Anda sedang masuk sebagai{' '}
                                    <strong>{auth.user?.name}</strong> ({auth.user?.role_label}). Akun asli:{' '}
                                    {impersonation.impersonator?.name}.
                                </span>
                            </div>
                            <button
                                type="button"
                                onClick={handleLeaveImpersonation}
                                className="shrink-0 rounded-xl bg-amber-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-amber-700 transition self-start sm:self-center"
                            >
                                Kembali ke {impersonation.impersonator?.name}
                            </button>
                        </div>
                    )}

                    {flash?.success && (
                        <div className="mb-5 flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                            <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-700" />
                            <span>{flash.success}</span>
                        </div>
                    )}

                    {flash?.error && (
                        <div className="mb-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                            {flash.error}
                        </div>
                    )}

                    <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h1 className="text-2xl font-bold tracking-tight text-gray-900">
                                {title}
                            </h1>
                            {subtitle && (
                                <p className="mt-1 text-sm text-[#526058]">{subtitle}</p>
                            )}
                        </div>
                        <div className="flex items-center gap-3 shrink-0">
                            {primaryAction}
                            <Link
                                href="/notifications"
                                className="hidden lg:inline-flex h-10 w-10 items-center justify-center rounded-full bg-white text-gray-600 shadow-xs ring-1 ring-gray-200/80 hover:text-[#144D29]"
                                title="Notifications"
                            >
                                <Bell className="h-4 w-4" />
                            </Link>
                        </div>
                    </div>

                    {children}
                </div>
            </main>

            {/* Mobile Bottom Navigation Bar with Elevated Green Center + FAB (Matching Reference UI) */}
            <nav className="safe-bottom fixed inset-x-0 bottom-0 z-20 flex min-h-16 items-center justify-around border-t border-emerald-950/[0.08] bg-white/95 backdrop-blur px-2 shadow-[0_-4px_20px_rgba(20,77,41,0.06)] lg:hidden">
                <Link
                    href={`${rolePrefix}/dashboard`}
                    className={cn(
                        'flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-medium',
                        currentPath.includes('dashboard') ? 'text-[#144D29]' : 'text-gray-400',
                    )}
                >
                    <LayoutDashboard className="h-5 w-5" />
                    <span>Beranda</span>
                </Link>
                <Link
                    href={
                        hasPermission(permissions, 'tasks.view') && auth.user?.role !== 'board'
                            ? `${rolePrefix}/tasks`
                            : `${rolePrefix}/projects`
                    }
                    className={cn(
                        'flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-medium',
                        currentPath.includes('/tasks') || currentPath.includes('/projects')
                            ? 'text-[#144D29]'
                            : 'text-gray-400',
                    )}
                >
                    <CheckSquare className="h-5 w-5" />
                    <span>{auth.user?.role === 'board' || auth.user?.role === 'partner' ? 'Proyek' : 'Tugas'}</span>
                </Link>
                <Link
                    href={
                        hasPermission(permissions, 'logbooks.submit')
                            ? `${rolePrefix}/logbooks`
                            : `${rolePrefix}/projects`
                    }
                    className="-mt-7 flex h-14 w-14 items-center justify-center rounded-full bg-[#144D29] text-white shadow-lg shadow-[#144D29]/35 ring-4 ring-[#F5F8F6] active:scale-95 transition-transform"
                    aria-label="Aksi Cepat"
                >
                    <Plus className="h-6 w-6" />
                </Link>
                <Link
                    href={`${rolePrefix}/calendar`}
                    className={cn(
                        'flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-medium',
                        currentPath.includes('/calendar') ? 'text-[#144D29]' : 'text-gray-400',
                    )}
                >
                    <Calendar className="h-5 w-5" />
                    <span>Kalender</span>
                </Link>
                <Link
                    href={`${rolePrefix}/profile`}
                    className={cn(
                        'flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-medium',
                        currentPath.includes('/profile') ? 'text-[#144D29]' : 'text-gray-400',
                    )}
                >
                    <UserCircle2 className="h-5 w-5" />
                    <span>Profil</span>
                </Link>
            </nav>

            <VirtualAssistantWidget />
        </div>
    );
}
