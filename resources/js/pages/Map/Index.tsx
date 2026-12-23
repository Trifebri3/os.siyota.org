import * as React from 'react';
import { Head, useForm } from '@inertiajs/react';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { MapPin, Plus } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label } from '@/components/ui/Input';

interface SiteItem {
    id: number;
    name: string;
    address: string | null;
    latitude: number;
    longitude: number;
    project_code: string | null;
    program_name: string | null;
    beneficiary_target: number;
    actual_beneficiaries: number;
    status: string;
    is_public: boolean;
    consent_verified: boolean;
}

export default function MapIndex({
    sites,
    canManageSites,
    projects,
}: {
    sites: SiteItem[];
    canManageSites: boolean;
    projects: Array<{ id: number; code: string; name: string }>;
}) {
    const [showForm, setShowForm] = React.useState(false);
    const mapContainerRef = React.useRef<HTMLDivElement | null>(null);
    const mapInstanceRef = React.useRef<L.Map | null>(null);

    const form = useForm({
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        name: '',
        address: '',
        latitude: -6.2088,
        longitude: 106.8456,
        beneficiary_target: 100,
        actual_beneficiaries: 0,
        status: 'active',
        is_public: false,
        consent_verified: false,
    });

    React.useEffect(() => {
        if (!mapContainerRef.current) return;
        if (mapInstanceRef.current) {
            mapInstanceRef.current.remove();
            mapInstanceRef.current = null;
        }

        const center: [number, number] =
            sites.length > 0 ? [sites[0].latitude, sites[0].longitude] : [-6.2088, 106.8456];

        const map = L.map(mapContainerRef.current).setView(center, 6);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);

        sites.forEach((site) => {
            L.circleMarker([site.latitude, site.longitude], {
                radius: 8,
                color: '#144D29',
                fillColor: '#144D29',
                fillOpacity: 0.85,
            })
                .addTo(map)
                .bindPopup(
                    `<strong>${site.name}</strong><br/>${site.project_code ?? ''} • ${site.status}<br/>Beneficiaries: ${site.actual_beneficiaries}/${site.beneficiary_target}`,
                );
        });

        mapInstanceRef.current = map;

        return () => {
            map.remove();
            mapInstanceRef.current = null;
        };
    }, [sites]);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/map/sites', {
            onSuccess: () => {
                form.reset('name', 'address');
                setShowForm(false);
            },
        });
    };

    return (
        <AppLayout
            title="Geospatial Project Monitoring"
            subtitle="Interactive OpenStreetMap monitoring of project implementation sites with privacy consent safeguards."
            primaryAction={
                canManageSites ? (
                    <Button type="button" onClick={() => setShowForm(!showForm)}>
                        <Plus className="h-4 w-4" />
                        {showForm ? 'Close' : 'Add Implementation Site'}
                    </Button>
                ) : null
            }
        >
            <Head title="Project Map" />

            {canManageSites && showForm && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Pin New Implementation Site</CardTitle>
                        <CardDescription>
                            Sites are only published to the Public Transparency Portal when explicit consent is verified.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                                <div>
                                    <Label>Project</Label>
                                    <select
                                        value={form.data.project_id}
                                        onChange={(e) => form.setData('project_id', e.target.value)}
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                        required
                                    >
                                        {projects.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.code}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="sm:col-span-2">
                                    <Label>Site Name</Label>
                                    <Input
                                        value={form.data.name}
                                        onChange={(e) => form.setData('name', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Status</Label>
                                    <select
                                        value={form.data.status}
                                        onChange={(e) => form.setData('status', e.target.value)}
                                        className="flex h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm"
                                    >
                                        <option value="planned">Planned</option>
                                        <option value="active">Active</option>
                                        <option value="completed">Completed</option>
                                        <option value="paused">Paused</option>
                                    </select>
                                </div>
                                <div>
                                    <Label>Latitude</Label>
                                    <Input
                                        type="number"
                                        step="0.000001"
                                        value={form.data.latitude}
                                        onChange={(e) =>
                                            form.setData('latitude', Number(e.target.value))
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Longitude</Label>
                                    <Input
                                        type="number"
                                        step="0.000001"
                                        value={form.data.longitude}
                                        onChange={(e) =>
                                            form.setData('longitude', Number(e.target.value))
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Target Beneficiaries</Label>
                                    <Input
                                        type="number"
                                        min={0}
                                        value={form.data.beneficiary_target}
                                        onChange={(e) =>
                                            form.setData(
                                                'beneficiary_target',
                                                Number(e.target.value),
                                            )
                                        }
                                    />
                                </div>
                                <div>
                                    <Label>Actual Beneficiaries</Label>
                                    <Input
                                        type="number"
                                        min={0}
                                        value={form.data.actual_beneficiaries}
                                        onChange={(e) =>
                                            form.setData(
                                                'actual_beneficiaries',
                                                Number(e.target.value),
                                            )
                                        }
                                    />
                                </div>
                            </div>
                            <div className="flex flex-wrap items-center gap-5 text-sm">
                                <label className="flex items-center gap-2">
                                    <input
                                        type="checkbox"
                                        checked={form.data.consent_verified}
                                        onChange={(e) =>
                                            form.setData('consent_verified', e.target.checked)
                                        }
                                    />
                                    Location Privacy Consent Verified
                                </label>
                                <label className="flex items-center gap-2">
                                    <input
                                        type="checkbox"
                                        checked={form.data.is_public}
                                        onChange={(e) => form.setData('is_public', e.target.checked)}
                                    />
                                    Publish on Public Portal
                                </label>
                            </div>
                            <Button type="submit" disabled={form.processing}>
                                <MapPin className="h-4 w-4" />
                                Save Site
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            <Card className="mb-6 overflow-hidden">
                <div ref={mapContainerRef} className="h-[420px] w-full z-0" />
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Implementation Sites ({sites.length})</CardTitle>
                </CardHeader>
                <CardContent className="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                    {sites.map((s) => (
                        <div key={s.id} className="rounded-lg border border-gray-200 p-3.5 space-y-1">
                            <div className="flex items-center justify-between">
                                <span className="font-mono text-xs text-[#526058]">
                                    {s.project_code}
                                </span>
                                <Badge variant={s.status === 'active' ? 'success' : 'sage'}>
                                    {s.status}
                                </Badge>
                            </div>
                            <h4 className="font-semibold text-gray-900">{s.name}</h4>
                            <p className="text-xs text-[#526058]">
                                Beneficiaries: {s.actual_beneficiaries} / {s.beneficiary_target}
                            </p>
                            <p className="font-mono text-[11px] text-[#526058]">
                                {s.latitude.toFixed(5)}, {s.longitude.toFixed(5)}
                            </p>
                        </div>
                    ))}
                </CardContent>
            </Card>
        </AppLayout>
    );
}
