import * as React from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import { Lock, ShieldAlert } from 'lucide-react';
import { OnboardingLayout } from '@/layouts/OnboardingLayout';
import { Button } from '@/components/ui/Button';
import { Card, CardContent } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';
import type { SharedPageProps } from '@/types';

interface Props {
    googleConfigured: boolean;
    allowLocalBootstrap: boolean;
}

export default function Login({ googleConfigured, allowLocalBootstrap }: Props) {
    const { errors } = usePage<SharedPageProps>().props;
    const { data, setData, post, processing } = useForm({
        email: '',
        password: '',
        remember: true,
    });

    const handleLocalSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/login');
    };

    return (
        <OnboardingLayout
            title="Masuk ke Social Project OS"
            subtitle="Akses khusus undangan (Invitation-Only) untuk anggota, pengurus, dan mitra terverifikasi."
        >
            <Head title="Masuk" />

            <Card>
                <CardContent className="space-y-5">
                    {(errors.email || errors.invitation) && (
                        <div className="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-800">
                            <ShieldAlert className="mt-0.5 h-4 w-4 shrink-0 text-red-700" />
                            <span>{errors.email || errors.invitation}</span>
                        </div>
                    )}

                    <div className="rounded-xl border border-[#6B8E78]/30 bg-[#E9F5EE] p-3.5 text-xs text-[#144D29]">
                        <strong>Akses Khusus Undangan:</strong> Pendaftaran publik ditutup.
                        Anggota baru wajib membuka tautan undangan dari email sebelum masuk menggunakan akun Google.
                    </div>

                    <a
                        href="/auth/yota/redirect"
                        className="flex h-11 w-full items-center justify-center gap-2.5 rounded-full bg-[#144D29] px-5 text-sm font-semibold text-white shadow-sm shadow-[#144D29]/20 transition-colors hover:bg-[#0D381E]"
                    >
                        <Lock className="h-4 w-4" />
                        Masuk / Daftar dengan Google (YOTA ID)
                    </a>

                    <a
                        href="/auth/google/redirect"
                        className="flex h-10 w-full items-center justify-center gap-2 rounded-full border border-[#144D29]/25 bg-white px-5 text-xs font-medium text-[#144D29] transition-colors hover:bg-[#F4F6F3]"
                    >
                        Lanjutkan dengan Google (Direct OS)
                    </a>

                    {!googleConfigured && (
                        <p className="text-center text-xs text-amber-700">
                            Kredensial Google OAuth belum diatur di file <code>.env</code>.
                        </p>
                    )}

                    {allowLocalBootstrap && (
                        <div className="border-t border-gray-100 pt-5">
                            <p className="mb-3 text-xs font-semibold uppercase tracking-wider text-[#526058]">
                                Masuk Mode Pengembangan Lokal
                            </p>
                            <form onSubmit={handleLocalSubmit} className="space-y-3.5">
                                <div>
                                    <Label htmlFor="email">Alamat Email</Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        value={data.email}
                                        onChange={(e) => setData('email', e.target.value)}
                                        placeholder="admin@socialproject.local"
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="password">Kata Sandi</Label>
                                    <Input
                                        id="password"
                                        type="password"
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        placeholder="••••••••"
                                        required
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    variant="secondary"
                                    className="w-full"
                                    disabled={processing}
                                >
                                    {processing ? 'Sedang masuk...' : 'Masuk (Lokal)'}
                                </Button>
                            </form>
                        </div>
                    )}
                </CardContent>
            </Card>
        </OnboardingLayout>
    );
}
