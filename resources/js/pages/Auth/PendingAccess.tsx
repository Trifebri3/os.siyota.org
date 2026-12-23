import { Head, router } from '@inertiajs/react';
import { CheckCircle2, Clock, FolderKanban, LogOut, RefreshCw, ShieldAlert, UserCog } from 'lucide-react';
import { OnboardingLayout } from '@/layouts/OnboardingLayout';
import { Button } from '@/components/ui/Button';
import { Card, CardContent } from '@/components/ui/Card';

export default function PendingAccess({
    account,
}: {
    account: {
        name: string;
        email: string;
        member_code: string | null;
        has_role: boolean;
        has_project: boolean;
        created_at: string | null;
    };
}) {
    const refreshStatus = () => {
        router.visit('/dashboard');
    };

    const logout = () => {
        router.post('/logout');
    };

    return (
        <OnboardingLayout
            title="Akses Ruang Kerja Diblokir Sementara"
            subtitle="Akun Google Anda sudah tercatat, namun menunggu aktivasi Role dan koneksi Proyek oleh Super Administrator."
        >
            <Head title="Menunggu Persetujuan Super Admin" />

            <Card>
                <CardContent className="space-y-5">
                    <div className="flex flex-col items-center text-center pt-2">
                        <div className="flex h-16 w-16 items-center justify-center rounded-full bg-amber-50 text-amber-600 ring-8 ring-amber-50/60">
                            <ShieldAlert className="h-8 w-8" />
                        </div>
                        <h2 className="mt-4 text-lg font-bold text-gray-900">
                            Halo, {account.name}
                        </h2>
                        <p className="text-sm text-[#526058]">{account.email}</p>
                        {account.member_code && (
                            <span className="mt-2 inline-block rounded-full bg-[#E9F5EE] px-3 py-0.5 font-mono text-xs font-semibold text-[#144D29]">
                                ID Sementara: {account.member_code}
                            </span>
                        )}
                    </div>

                    <div className="rounded-2xl border border-amber-200/80 bg-amber-50/70 p-4 text-sm text-amber-950 space-y-1.5">
                        <p className="font-semibold flex items-center gap-2">
                            <Clock className="h-4 w-4 text-amber-700" />
                            Mengapa halaman ini diblokir?
                        </p>
                        <p className="text-xs leading-relaxed text-amber-900">
                            Untuk menjaga keamanan data proyek sosial, setiap akun Google baru secara otomatis diblokir sampai <strong>Super Administrator</strong> menetapkan <strong>Role</strong> Anda dan <strong>menghubungkan akun Anda ke Proyek</strong> yang sesuai.
                        </p>
                    </div>

                    <div className="space-y-2.5 text-sm">
                        <div className="flex items-center justify-between rounded-2xl border border-gray-100 bg-[#F5F8F6] px-4 py-3">
                            <span className="flex items-center gap-2.5 font-medium text-gray-800">
                                <CheckCircle2 className="h-4 w-4 text-emerald-600" />
                                1. Autentikasi Akun Google
                            </span>
                            <span className="text-xs font-semibold text-emerald-700">Selesai</span>
                        </div>
                        <div className="flex items-center justify-between rounded-2xl border border-gray-100 bg-[#F5F8F6] px-4 py-3">
                            <span className="flex items-center gap-2.5 font-medium text-gray-800">
                                <UserCog className="h-4 w-4 text-amber-600" />
                                2. Penetapan Role oleh Super Admin
                            </span>
                            <span className="text-xs font-semibold text-amber-700">
                                {account.has_role ? 'Selesai' : 'Menunggu'}
                            </span>
                        </div>
                        <div className="flex items-center justify-between rounded-2xl border border-gray-100 bg-[#F5F8F6] px-4 py-3">
                            <span className="flex items-center gap-2.5 font-medium text-gray-800">
                                <FolderKanban className="h-4 w-4 text-amber-600" />
                                3. Koneksi ke Proyek oleh Super Admin
                            </span>
                            <span className="text-xs font-semibold text-amber-700">
                                {account.has_project ? 'Selesai' : 'Menunggu'}
                            </span>
                        </div>
                    </div>

                    <div className="flex flex-col gap-2.5 sm:flex-row pt-2">
                        <Button type="button" className="flex-1" onClick={refreshStatus}>
                            <RefreshCw className="h-4 w-4" />
                            Periksa Status Akses
                        </Button>
                        <Button type="button" variant="outline" onClick={logout}>
                            <LogOut className="h-4 w-4" />
                            Keluar
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </OnboardingLayout>
    );
}
