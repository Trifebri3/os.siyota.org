import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Gavel, Plus, ScrollText } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';

interface DecisionItem {
    id: number;
    decision_number: string;
    decision_date: string;
    topic: string;
    resolution: string;
    votes_for: number;
    votes_against: number;
    votes_abstain: number;
    dissenting_opinion: string | null;
    pic_name: string;
    deadline: string | null;
    status: string;
    recorder_name: string | null;
}

interface MandateItem {
    id: number;
    mandate_number: string;
    project_code: string | null;
    recipient_name: string | null;
    title: string;
    basis: string;
    scope: string;
    target_output: string;
    deadline: string | null;
    status: string;
    issuer_name: string | null;
}

export default function BoardDecisions({
    decisions,
    mandates,
    projects,
    recipients,
    users,
}: {
    decisions: DecisionItem[];
    mandates: MandateItem[];
    projects: Array<{ id: number; code: string; name: string }>;
    recipients: Array<{ id: number; name: string }>;
    users: Array<{ id: number; name: string }>;
}) {
    const [activeTab, setActiveTab] = React.useState<'decisions' | 'mandates'>('decisions');
    const [showForm, setShowForm] = React.useState(false);

    const decForm = useForm({
        decision_date: new Date().toISOString().slice(0, 10),
        topic: '',
        resolution: '',
        votes_for: 3,
        votes_against: 0,
        votes_abstain: 0,
        dissenting_opinion: '',
        pic_user_id: '',
        deadline: '',
        status: 'approved',
    });

    const mndForm = useForm({
        project_id: projects[0]?.id ? String(projects[0].id) : '',
        recipient_user_id: recipients[0]?.id ? String(recipients[0].id) : '',
        title: '',
        basis: '',
        scope: '',
        target_output: '',
        deadline: '',
    });

    const submitDecision = (e: React.FormEvent) => {
        e.preventDefault();
        decForm.post('/board/decisions', {
            preserveScroll: true,
            onSuccess: () => {
                decForm.reset('topic', 'resolution', 'dissenting_opinion');
                setShowForm(false);
            },
        });
    };

    const submitMandate = (e: React.FormEvent) => {
        e.preventDefault();
        mndForm.post('/board/mandates', {
            preserveScroll: true,
            onSuccess: () => {
                mndForm.reset('title', 'basis', 'scope', 'target_output');
                setShowForm(false);
            },
        });
    };

    return (
        <AppLayout
            title="Executive Decision Log & Board Mandate"
            subtitle="Arsip keputusan resmi Board (termasuk voting & dissenting opinion) serta penerbitan mandat resmi kepada Project Advisor atau Project Officer."
            primaryAction={
                <Button type="button" onClick={() => setShowForm(!showForm)}>
                    <Plus className="h-4 w-4" />
                    {showForm
                        ? 'Tutup'
                        : activeTab === 'decisions'
                          ? 'Catat Keputusan Board'
                          : 'Terbitkan Mandat Board'}
                </Button>
            }
        >
            <Head title="Decision Log & Mandat Board" />

            <div className="mb-5 flex items-center gap-2">
                <button
                    type="button"
                    onClick={() => {
                        setActiveTab('decisions');
                        setShowForm(false);
                    }}
                    className={`inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-xs font-semibold cursor-pointer ${
                        activeTab === 'decisions'
                            ? 'bg-[#144D29] text-white'
                            : 'bg-white text-gray-600 hover:bg-[#E9F5EE]'
                    }`}
                >
                    <Gavel className="h-3.5 w-3.5" />
                    Executive Decision Log ({decisions.length})
                </button>
                <button
                    type="button"
                    onClick={() => {
                        setActiveTab('mandates');
                        setShowForm(false);
                    }}
                    className={`inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-xs font-semibold cursor-pointer ${
                        activeTab === 'mandates'
                            ? 'bg-[#144D29] text-white'
                            : 'bg-white text-gray-600 hover:bg-[#E9F5EE]'
                    }`}
                >
                    <ScrollText className="h-3.5 w-3.5" />
                    Board Mandate ({mandates.length})
                </button>
            </div>

            {showForm && activeTab === 'decisions' && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Catat Keputusan Resmi Board</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitDecision} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <Label>Tanggal Keputusan</Label>
                                    <Input
                                        type="date"
                                        value={decForm.data.decision_date}
                                        onChange={(e) =>
                                            decForm.setData('decision_date', e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>PIC Pelaksana</Label>
                                    <select
                                        value={decForm.data.pic_user_id}
                                        onChange={(e) =>
                                            decForm.setData('pic_user_id', e.target.value)
                                        }
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="">Pilih PIC...</option>
                                        {users.map((u) => (
                                            <option key={u.id} value={u.id}>
                                                {u.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Deadline Implementasi</Label>
                                    <Input
                                        type="date"
                                        value={decForm.data.deadline}
                                        onChange={(e) => decForm.setData('deadline', e.target.value)}
                                    />
                                </div>
                            </div>

                            <div>
                                <Label>Pokok Pembahasan</Label>
                                <Input
                                    value={decForm.data.topic}
                                    onChange={(e) => decForm.setData('topic', e.target.value)}
                                    placeholder="Contoh: Pengesahan Ekspansi Program WASH 2026"
                                    required
                                />
                            </div>

                            <div>
                                <Label>Hasil Keputusan (Resolution)</Label>
                                <Textarea
                                    rows={3}
                                    value={decForm.data.resolution}
                                    onChange={(e) => decForm.setData('resolution', e.target.value)}
                                    required
                                />
                            </div>

                            <div className="grid grid-cols-3 gap-4">
                                <div>
                                    <Label>Suara Setuju</Label>
                                    <Input
                                        type="number"
                                        min={0}
                                        value={decForm.data.votes_for}
                                        onChange={(e) =>
                                            decForm.setData('votes_for', Number(e.target.value))
                                        }
                                    />
                                </div>
                                <div>
                                    <Label>Suara Menolak</Label>
                                    <Input
                                        type="number"
                                        min={0}
                                        value={decForm.data.votes_against}
                                        onChange={(e) =>
                                            decForm.setData('votes_against', Number(e.target.value))
                                        }
                                    />
                                </div>
                                <div>
                                    <Label>Abstain</Label>
                                    <Input
                                        type="number"
                                        min={0}
                                        value={decForm.data.votes_abstain}
                                        onChange={(e) =>
                                            decForm.setData('votes_abstain', Number(e.target.value))
                                        }
                                    />
                                </div>
                            </div>

                            <div>
                                <Label>Catatan Dissenting Opinion (Opsional)</Label>
                                <Textarea
                                    rows={2}
                                    value={decForm.data.dissenting_opinion}
                                    onChange={(e) =>
                                        decForm.setData('dissenting_opinion', e.target.value)
                                    }
                                />
                            </div>

                            <div className="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setShowForm(false)}
                                >
                                    Batal
                                </Button>
                                <Button type="submit" disabled={decForm.processing}>
                                    Simpan Keputusan
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            {showForm && activeTab === 'mandates' && (
                <Card className="mb-6">
                    <CardHeader>
                        <CardTitle>Terbitkan Mandat Resmi Board</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitMandate} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <Label>Penerima Mandat (Advisor / PO)</Label>
                                    <select
                                        value={mndForm.data.recipient_user_id}
                                        onChange={(e) =>
                                            mndForm.setData('recipient_user_id', e.target.value)
                                        }
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                        required
                                    >
                                        {recipients.map((r) => (
                                            <option key={r.id} value={r.id}>
                                                {r.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Proyek Terkait (Opsional)</Label>
                                    <select
                                        value={mndForm.data.project_id}
                                        onChange={(e) =>
                                            mndForm.setData('project_id', e.target.value)
                                        }
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="">Tingkat Organisasi</option>
                                        {projects.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.code} — {p.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>Batas Waktu</Label>
                                    <Input
                                        type="date"
                                        value={mndForm.data.deadline}
                                        onChange={(e) => mndForm.setData('deadline', e.target.value)}
                                    />
                                </div>
                            </div>

                            <div>
                                <Label>Judul Mandat</Label>
                                <Input
                                    value={mndForm.data.title}
                                    onChange={(e) => mndForm.setData('title', e.target.value)}
                                    placeholder="Contoh: Evaluasi Menyeluruh Efektivitas Pengelolaan Proyek WASH"
                                    required
                                />
                            </div>

                            <div>
                                <Label>Dasar Pemberian Mandat</Label>
                                <Textarea
                                    rows={2}
                                    value={mndForm.data.basis}
                                    onChange={(e) => mndForm.setData('basis', e.target.value)}
                                    required
                                />
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Ruang Lingkup Mandat</Label>
                                    <Textarea
                                        rows={2}
                                        value={mndForm.data.scope}
                                        onChange={(e) => mndForm.setData('scope', e.target.value)}
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Target Output</Label>
                                    <Textarea
                                        rows={2}
                                        value={mndForm.data.target_output}
                                        onChange={(e) =>
                                            mndForm.setData('target_output', e.target.value)
                                        }
                                        required
                                    />
                                </div>
                            </div>

                            <div className="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setShowForm(false)}
                                >
                                    Batal
                                </Button>
                                <Button type="submit" disabled={mndForm.processing}>
                                    Terbitkan Mandat
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            {activeTab === 'decisions' ? (
                <div className="space-y-3">
                    {decisions.length === 0 ? (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-[#526058]">
                                Belum ada keputusan resmi Board yang tercatat.
                            </CardContent>
                        </Card>
                    ) : (
                        decisions.map((d) => (
                            <Card key={d.id}>
                                <CardContent className="p-5 space-y-2.5">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge variant="success">{d.decision_number}</Badge>
                                            <span className="text-xs text-[#526058]">
                                                {d.decision_date}
                                            </span>
                                            <Badge variant="sage">
                                                Voting: {d.votes_for} Setuju / {d.votes_against}{' '}
                                                Tolak / {d.votes_abstain} Abstain
                                            </Badge>
                                        </div>
                                        <select
                                            value={d.status}
                                            onChange={(e) =>
                                                router.patch(
                                                    `/board/decisions/${d.id}/status`,
                                                    { status: e.target.value },
                                                    { preserveScroll: true },
                                                )
                                            }
                                            className="h-8 rounded-full border border-gray-200 bg-[#F4F7F5] px-3 text-xs"
                                        >
                                            <option value="pending_vote">Menunggu Voting</option>
                                            <option value="approved">Disetujui</option>
                                            <option value="in_progress">Sedang Dijalankan</option>
                                            <option value="implemented">Terealisasi</option>
                                            <option value="rejected">Ditolak</option>
                                        </select>
                                    </div>
                                    <h3 className="text-base font-semibold text-gray-900">
                                        {d.topic}
                                    </h3>
                                    <p className="text-xs text-gray-700 leading-relaxed whitespace-pre-line">
                                        {d.resolution}
                                    </p>
                                    {d.dissenting_opinion && (
                                        <p className="rounded-xl bg-amber-50 p-2.5 text-xs text-amber-900">
                                            <strong>Dissenting Opinion:</strong>{' '}
                                            {d.dissenting_opinion}
                                        </p>
                                    )}
                                    <p className="text-[11px] text-[#526058]">
                                        PIC: <strong>{d.pic_name}</strong>
                                        {d.deadline ? ` • Tenggat: ${d.deadline}` : ''} • Dicatat
                                        oleh {d.recorder_name}
                                    </p>
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>
            ) : (
                <div className="space-y-3">
                    {mandates.length === 0 ? (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-[#526058]">
                                Belum ada mandat resmi Board yang diterbitkan.
                            </CardContent>
                        </Card>
                    ) : (
                        mandates.map((m) => (
                            <Card key={m.id}>
                                <CardContent className="p-5 space-y-2.5">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <Badge variant="success">{m.mandate_number}</Badge>
                                            {m.project_code && (
                                                <Badge variant="sage">{m.project_code}</Badge>
                                            )}
                                        </div>
                                        <select
                                            value={m.status}
                                            onChange={(e) =>
                                                router.patch(
                                                    `/board/mandates/${m.id}/status`,
                                                    { status: e.target.value },
                                                    { preserveScroll: true },
                                                )
                                            }
                                            className="h-8 rounded-full border border-gray-200 bg-[#F4F7F5] px-3 text-xs"
                                        >
                                            <option value="active">Aktif</option>
                                            <option value="in_progress">Sedang Dijalankan</option>
                                            <option value="completed">Selesai</option>
                                            <option value="revoked">Dicabut</option>
                                        </select>
                                    </div>
                                    <h3 className="text-base font-semibold text-gray-900">
                                        {m.title}
                                    </h3>
                                    <div className="grid grid-cols-1 gap-2 sm:grid-cols-3 text-xs">
                                        <div className="rounded-xl bg-[#F8FBF9] p-3">
                                            <p className="font-semibold text-[#144D29]">
                                                Dasar Mandat
                                            </p>
                                            <p className="mt-0.5 text-gray-700">{m.basis}</p>
                                        </div>
                                        <div className="rounded-xl bg-[#F8FBF9] p-3">
                                            <p className="font-semibold text-[#144D29]">
                                                Ruang Lingkup
                                            </p>
                                            <p className="mt-0.5 text-gray-700">{m.scope}</p>
                                        </div>
                                        <div className="rounded-xl bg-[#F8FBF9] p-3">
                                            <p className="font-semibold text-[#144D29]">
                                                Target Output
                                            </p>
                                            <p className="mt-0.5 text-gray-700">
                                                {m.target_output}
                                            </p>
                                        </div>
                                    </div>
                                    <p className="text-[11px] text-[#526058]">
                                        Penerima Mandat: <strong>{m.recipient_name}</strong>
                                        {m.deadline ? ` • Batas Waktu: ${m.deadline}` : ''} •
                                        Diterbitkan oleh {m.issuer_name}
                                    </p>
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>
            )}
        </AppLayout>
    );
}
