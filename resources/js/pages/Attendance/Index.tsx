import * as React from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Camera, CheckCircle2, MapPin, QrCode } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface AttendanceRecord {
    id: number;
    event_title: string | null;
    checked_in_at: string;
    checked_out_at: string | null;
    status: string;
    verification_status: string;
    has_selfie: boolean;
    has_gps: boolean;
}

interface SessionItem {
    id: number;
    event_title: string | null;
    status: string;
    is_open_now: boolean;
    require_selfie: boolean;
    require_gps: boolean;
    attendances_count: number;
    records: Array<{
        id: number;
        member_name: string | null;
        checked_in_at: string;
        checked_out_at: string | null;
        status: string;
        verification_status: string;
    }>;
}

export default function AttendanceIndex({
    canScan,
    myAttendance,
    sessions,
}: {
    canScan: boolean;
    myAttendance: AttendanceRecord[];
    sessions: SessionItem[];
}) {
    const activeSession = sessions.find((s) => s.is_open_now) ?? sessions[0] ?? null;
    const [gpsStatus, setGpsStatus] = React.useState<string>('');

    const form = useForm<{
        qr_token: string;
        latitude: string;
        longitude: string;
        gps_accuracy_m: string;
        selfie: File | null;
    }>({
        qr_token: '',
        latitude: '',
        longitude: '',
        gps_accuracy_m: '',
        selfie: null,
    });

    const captureGpsOnce = () => {
        if (!navigator.geolocation) {
            setGpsStatus('Geolocation not supported by this browser.');
            return;
        }
        setGpsStatus('Requesting one-time GPS fix...');
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                form.setData((prev) => ({
                    ...prev,
                    latitude: pos.coords.latitude.toFixed(7),
                    longitude: pos.coords.longitude.toFixed(7),
                    gps_accuracy_m: pos.coords.accuracy.toFixed(2),
                }));
                setGpsStatus(`GPS locked (±${Math.round(pos.coords.accuracy)}m)`);
            },
            () => setGpsStatus('Location permission denied.'),
            { enableHighAccuracy: true, timeout: 10000 },
        );
    };

    const submitCheckIn = (e: React.FormEvent) => {
        e.preventDefault();
        if (!activeSession) return;
        form.post(`/attendance/sessions/${activeSession.id}/check-in`, {
            forceFormData: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <AppLayout
            title="QR Attendance & Verification"
            subtitle="Secure attendance combining personal QR identity, selfie evidence, and one-time GPS capture."
            primaryAction={
                <Link
                    href="/profile"
                    className="inline-flex h-10 items-center gap-2 rounded-lg bg-[#144D29] px-4 text-sm font-medium text-white shadow-xs hover:bg-[#0F3B1F]"
                >
                    <QrCode className="h-4 w-4" />
                    Open My Personal QR
                </Link>
            }
        >
            <Head title="QR Attendance" />

            {canScan && activeSession && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>
                            Officer Attendance Scanner — {activeSession.event_title}
                        </CardTitle>
                        <CardDescription>
                            Privacy-first: camera & GPS are requested only during active check-in, never in the background.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitCheckIn} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label htmlFor="qr_token">Scanned Member QR Payload / Token</Label>
                                    <Input
                                        id="qr_token"
                                        value={form.data.qr_token}
                                        onChange={(e) => form.setData('qr_token', e.target.value)}
                                        placeholder="Paste scanned QR JSON or token..."
                                        required
                                    />
                                    {form.errors.qr_token && (
                                        <p className="mt-1 text-xs text-red-700">
                                            {form.errors.qr_token}
                                        </p>
                                    )}
                                </div>
                                <div>
                                    <Label htmlFor="selfie">
                                        Selfie Capture {activeSession.require_selfie ? '(Required)' : '(Optional)'}
                                    </Label>
                                    <Input
                                        id="selfie"
                                        type="file"
                                        accept="image/*"
                                        capture="user"
                                        onChange={(e) =>
                                            form.setData('selfie', e.target.files?.[0] ?? null)
                                        }
                                    />
                                    {form.errors.selfie && (
                                        <p className="mt-1 text-xs text-red-700">
                                            {form.errors.selfie}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="flex flex-wrap items-center gap-3">
                                <Button
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    onClick={captureGpsOnce}
                                >
                                    <MapPin className="h-4 w-4" />
                                    Capture One-Time GPS
                                </Button>
                                {gpsStatus && (
                                    <span className="text-xs text-[#526058]">{gpsStatus}</span>
                                )}
                                {form.errors.latitude && (
                                    <span className="text-xs text-red-700">
                                        {form.errors.latitude}
                                    </span>
                                )}
                            </div>

                            <Button type="submit" disabled={form.processing}>
                                <Camera className="h-4 w-4" />
                                Verify & Record Check-In
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            <Card>
                <CardHeader>
                    <CardTitle>My Attendance History ({myAttendance.length})</CardTitle>
                </CardHeader>
                <CardContent className="p-0 overflow-x-auto">
                    {myAttendance.length === 0 ? (
                        <div className="p-8 text-center text-sm text-[#526058]">
                            No attendance records yet. Present your Personal QR at your next event.
                        </div>
                    ) : (
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-gray-100 bg-[#F8F9F7] text-xs uppercase text-[#526058]">
                                <tr>
                                    <th className="px-4 py-3">Event</th>
                                    <th className="px-4 py-3">Check-In</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Evidence</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {myAttendance.map((rec) => (
                                    <tr key={rec.id}>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {rec.event_title}
                                        </td>
                                        <td className="px-4 py-3 text-xs text-[#526058]">
                                            {formatDateTime(rec.checked_in_at)}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge
                                                variant={
                                                    rec.status === 'present' ? 'success' : 'warning'
                                                }
                                            >
                                                {rec.status}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3 text-xs text-[#526058]">
                                            <span className="inline-flex items-center gap-1">
                                                <CheckCircle2 className="h-3.5 w-3.5 text-[#144D29]" />
                                                QR {rec.has_selfie ? '+ Selfie' : ''}{' '}
                                                {rec.has_gps ? '+ GPS' : ''}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </CardContent>
            </Card>
        </AppLayout>
    );
}
