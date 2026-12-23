import * as React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { ShieldCheck, UserPlus } from 'lucide-react';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';

export default function RegisterYotaMember({ organizationName }: { organizationName: string }) {
    const form = useForm({
        name: '',
        email: '',
        phone: '',
        domicile: '',
        password: '',
        password_confirmation: '',
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/register/yota-member');
    };

    return (
        <div className="min-h-screen bg-[#F5F8F6] flex flex-col items-center justify-center p-4">
            <Head title="Daftar Akun Anggota YOTA" />

            <div className="w-full max-w-md space-y-5">
                <div className="flex flex-col items-center text-center space-y-2">
                    <BrandLogo variant="full" />
                    <Badge variant="success">
                        <ShieldCheck className="mr-1 h-3 w-3" />
                        Tautan Resmi Pendaftaran Anggota YOTA
                    </Badge>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-lg">Pendaftaran Anggota {organizationName}</CardTitle>
                        <CardDescription>
                            Khusus untuk Anggota YOTA. Setelah disetujui Admin, Anda dapat langsung redeem kode proyek dan memilih program/kegiatan yang tersedia. (Non-anggota wajib melalui undangan resmi).
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSubmit} className="space-y-3.5">
                            <div>
                                <Label htmlFor="name">Nama Lengkap</Label>
                                <Input
                                    id="name"
                                    value={form.data.name}
                                    onChange={(e) => form.setData('name', e.target.value)}
                                    required
                                />
                                {form.errors.name && (
                                    <p className="mt-1 text-xs text-rose-600">{form.errors.name}</p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="email">Alamat Email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    value={form.data.email}
                                    onChange={(e) => form.setData('email', e.target.value)}
                                    required
                                />
                                {form.errors.email && (
                                    <p className="mt-1 text-xs text-rose-600">{form.errors.email}</p>
                                )}
                            </div>

                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <Label htmlFor="phone">No. WhatsApp</Label>
                                    <Input
                                        id="phone"
                                        value={form.data.phone}
                                        onChange={(e) => form.setData('phone', e.target.value)}
                                        placeholder="0812..."
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="domicile">Domisili</Label>
                                    <Input
                                        id="domicile"
                                        value={form.data.domicile}
                                        onChange={(e) => form.setData('domicile', e.target.value)}
                                        placeholder="Kota / Kab"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <Label htmlFor="password">Kata Sandi</Label>
                                    <Input
                                        id="password"
                                        type="password"
                                        value={form.data.password}
                                        onChange={(e) => form.setData('password', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="password_confirmation">Konfirmasi Sandi</Label>
                                    <Input
                                        id="password_confirmation"
                                        type="password"
                                        value={form.data.password_confirmation}
                                        onChange={(e) =>
                                            form.setData('password_confirmation', e.target.value)
                                        }
                                        required
                                    />
                                </div>
                            </div>
                            {form.errors.password && (
                                <p className="text-xs text-rose-600">{form.errors.password}</p>
                            )}

                            <Button type="submit" className="w-full" disabled={form.processing}>
                                <UserPlus className="h-4 w-4" />
                                {form.processing
                                    ? 'Mendaftarkan...'
                                    : 'Daftar sebagai Anggota YOTA'}
                            </Button>
                        </form>

                        <p className="mt-4 text-center text-xs text-[#526058]">
                            Sudah punya akun?{' '}
                            <Link href="/login" className="font-semibold text-[#144D29] hover:underline">
                                Masuk di sini
                            </Link>
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
