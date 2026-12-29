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
    allowPasswordLogin?: boolean;
}

export default function Login({ allowPasswordLogin = true }: Props) {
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
            title="Masuk ke YOTA OS"
            subtitle="Akses khusus tim, pengurus, advisor, dan mitra terverifikasi."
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

                    <a
                        href="/auth/yota/redirect"
                        className="flex h-11 w-full items-center justify-center gap-2.5 rounded-full bg-[#144D29] px-5 text-sm font-semibold text-white shadow-sm shadow-[#144D29]/20 transition-colors hover:bg-[#0D381E]"
                    >
                        <Lock className="h-4 w-4" />
                        Masuk dengan Google (YOTA ID)
                    </a>

                    {allowPasswordLogin && (
                        <div className="border-t border-gray-100 pt-5">
                            <p className="mb-3 text-center text-xs font-semibold uppercase tracking-wider text-[#526058]">
                                atau Masuk dengan Email &amp; Kata Sandi
                            </p>
                            <form onSubmit={handleLocalSubmit} className="space-y-3.5">
                                <div>
                                    <Label htmlFor="email">Alamat Email</Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        value={data.email}
                                        onChange={(e) => setData('email', e.target.value)}
                                        placeholder="nama@siyota.or.id"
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
                                    {processing ? 'Sedang masuk...' : 'Masuk ke YOTA OS'}
                                </Button>
                            </form>
                        </div>
                    )}
                </CardContent>
            </Card>
        </OnboardingLayout>
    );
}
