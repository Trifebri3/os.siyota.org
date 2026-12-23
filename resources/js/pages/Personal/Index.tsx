import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Check,
    CheckCircle2,
    Clock,
    ListTodo,
    Lock,
    Minus,
    Pin,
    Plus,
    Search,
    StickyNote,
    Target,
    Trash2,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface PersonalTodoItem {
    id: number;
    title: string;
    notes: string | null;
    category: string;
    priority: string;
    due_date: string | null;
    is_completed: boolean;
    is_overdue: boolean;
    completed_at: string | null;
    created_at: string | null;
}

interface PersonalNoteItem {
    id: number;
    title: string;
    content: string;
    color: string;
    is_pinned: boolean;
    updated_at: string | null;
}

interface PersonalGoalItem {
    id: number;
    title: string;
    category: string;
    target_value: number;
    current_value: number;
    unit: string;
    progress_percent: number;
    target_date: string | null;
}

const CATEGORY_LABELS: Record<string, string> = {
    pribadi: 'Pribadi',
    pekerjaan: 'Pekerjaan',
    belajar: 'Belajar',
    lainnya: 'Lainnya',
};

const NOTE_COLORS: Record<string, string> = {
    mint: 'bg-[#E9F5EE] border-[#144D29]/15',
    sand: 'bg-amber-50 border-amber-200/70',
    sky: 'bg-sky-50 border-sky-200/70',
    rose: 'bg-rose-50 border-rose-200/70',
    white: 'bg-white border-gray-200',
};

export default function PersonalWorkspace({
    summary,
    todos,
    notes = [],
    goals = [],
}: {
    summary: {
        total: number;
        pending: number;
        completed: number;
        overdue: number;
        progress_percent: number;
        notes_count?: number;
        goals_count?: number;
    };
    todos: PersonalTodoItem[];
    notes?: PersonalNoteItem[];
    goals?: PersonalGoalItem[];
}) {
    const [section, setSection] = React.useState<'todos' | 'notes' | 'goals'>('todos');
    const [filter, setFilter] = React.useState<'all' | 'pending' | 'completed' | 'today'>('all');
    const [search, setSearch] = React.useState('');
    const [showAdvanced, setShowAdvanced] = React.useState(false);

    const todoForm = useForm({
        title: '',
        notes: '',
        category: 'pribadi',
        priority: 'medium',
        due_date: '',
    });

    const noteForm = useForm({
        title: '',
        content: '',
        color: 'mint',
        is_pinned: false,
    });

    const goalForm = useForm({
        title: '',
        category: 'pengembangan',
        target_value: 5,
        unit: 'modul',
        target_date: '',
    });

    const handleTodoSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!todoForm.data.title.trim()) return;
        todoForm.post('/personal/todos', {
            preserveScroll: true,
            onSuccess: () => {
                todoForm.reset('title', 'notes', 'due_date');
                setShowAdvanced(false);
            },
        });
    };

    const handleNoteSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        noteForm.post('/personal/notes', {
            preserveScroll: true,
            onSuccess: () => noteForm.reset('title', 'content', 'is_pinned'),
        });
    };

    const handleGoalSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        goalForm.post('/personal/goals', {
            preserveScroll: true,
            onSuccess: () => goalForm.reset('title', 'target_date'),
        });
    };

    const todayStr = new Date().toISOString().slice(0, 10);

    const filteredTodos = todos.filter((t) => {
        if (search.trim() !== '' && !t.title.toLowerCase().includes(search.toLowerCase())) {
            return false;
        }
        if (filter === 'pending') return !t.is_completed;
        if (filter === 'completed') return t.is_completed;
        if (filter === 'today') return t.due_date?.slice(0, 10) === todayStr;
        return true;
    });

    const ringColor = (priority: string, completed: boolean) => {
        if (completed) return 'border-[#144D29] bg-[#144D29] text-white';
        if (priority === 'high') return 'border-rose-500 text-transparent';
        if (priority === 'low') return 'border-emerald-500 text-transparent';
        return 'border-amber-500 text-transparent';
    };

    const priorityBadge = (priority: string) => {
        if (priority === 'high') return <Badge variant="danger">Tinggi</Badge>;
        if (priority === 'low') return <Badge variant="success">Rendah</Badge>;
        return <Badge variant="warning">Sedang</Badge>;
    };

    const radius = 32;
    const circumference = 2 * Math.PI * radius;
    const dashOffset = circumference - (summary.progress_percent / 100) * circumference;

    return (
        <AppLayout
            title="Ruang Pribadi"
            subtitle="Workspace privat khusus akun Anda: To-Do List, Catatan Cepat, dan Target Pribadi. Tidak dapat dilihat anggota lain."
            primaryAction={
                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#E9F5EE] px-3.5 py-1.5 text-xs font-semibold text-[#144D29]">
                    <Lock className="h-3.5 w-3.5" />
                    100% Privat
                </span>
            }
        >
            <Head title="Ruang Pribadi" />

            {/* Progres Ring + Ringkasan Ruang Pribadi */}
            <div className="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
                <Card className="lg:col-span-1">
                    <CardContent className="p-5 flex items-center gap-4">
                        <div className="relative h-20 w-20 shrink-0">
                            <svg className="h-20 w-20 -rotate-90" viewBox="0 0 80 80">
                                <circle
                                    cx="40"
                                    cy="40"
                                    r={radius}
                                    fill="none"
                                    stroke="#E9F5EE"
                                    strokeWidth="7"
                                />
                                <circle
                                    cx="40"
                                    cy="40"
                                    r={radius}
                                    fill="none"
                                    stroke="#144D29"
                                    strokeWidth="7"
                                    strokeLinecap="round"
                                    strokeDasharray={circumference}
                                    strokeDashoffset={dashOffset}
                                />
                            </svg>
                            <span className="absolute inset-0 flex items-center justify-center text-sm font-bold text-[#144D29]">
                                {summary.progress_percent}%
                            </span>
                        </div>
                        <div>
                            <p className="text-[11px] font-bold uppercase tracking-wider text-[#526058]">
                                Progres To-Do Pribadi
                            </p>
                            <p className="text-lg font-bold text-gray-900">
                                {summary.completed} dari {summary.total} selesai
                            </p>
                            <p className="text-xs text-[#526058]">
                                {notes.length} catatan • {goals.length} target aktif
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <div className="lg:col-span-2 grid grid-cols-2 gap-3.5 sm:grid-cols-4">
                    {[
                        { label: 'Total To-Do', value: summary.total, icon: ListTodo },
                        { label: 'Belum Selesai', value: summary.pending, icon: Clock },
                        { label: 'Catatan Pribadi', value: notes.length, icon: StickyNote },
                        { label: 'Target Pribadi', value: goals.length, icon: Target },
                    ].map((s) => {
                        const Icon = s.icon;
                        return (
                            <Card key={s.label}>
                                <CardContent className="p-4">
                                    <div className="mb-2 flex h-9 w-9 items-center justify-center rounded-2xl bg-[#E9F5EE] text-[#144D29]">
                                        <Icon className="h-4 w-4" />
                                    </div>
                                    <p className="text-2xl font-bold text-gray-900">{s.value}</p>
                                    <p className="text-xs text-[#526058]">{s.label}</p>
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            </div>

            {/* Tab Utama Ruang Pribadi */}
            <div className="mb-5 flex flex-wrap items-center gap-2">
                {[
                    { key: 'todos', label: `To-Do List (${summary.total})`, icon: ListTodo },
                    { key: 'notes', label: `Catatan Pribadi (${notes.length})`, icon: StickyNote },
                    { key: 'goals', label: `Target Pribadi (${goals.length})`, icon: Target },
                ].map((item) => {
                    const Icon = item.icon;
                    return (
                        <button
                            key={item.key}
                            type="button"
                            onClick={() => setSection(item.key as typeof section)}
                            className={`inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-xs font-semibold transition-all cursor-pointer ${
                                section === item.key
                                    ? 'bg-[#144D29] text-white shadow-sm'
                                    : 'bg-white text-gray-600 hover:bg-[#E9F5EE] hover:text-[#144D29]'
                            }`}
                        >
                            <Icon className="h-3.5 w-3.5" />
                            {item.label}
                        </button>
                    );
                })}
            </div>

            {/* TAB 1: TO-DO LIST */}
            {section === 'todos' && (
                <>
                    <Card className="mb-6">
                        <CardHeader className="pb-2">
                            <CardTitle className="text-base">Tambah To-Do Pribadi</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={handleTodoSubmit} className="space-y-3.5">
                                <div className="flex flex-col gap-2.5 sm:flex-row">
                                    <Input
                                        value={todoForm.data.title}
                                        onChange={(e) => todoForm.setData('title', e.target.value)}
                                        placeholder="Tulis to-do baru... (mis. Siapkan bahan presentasi besok)"
                                        className="flex-1"
                                        required
                                    />
                                    <div className="flex items-center gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => setShowAdvanced(!showAdvanced)}
                                        >
                                            {showAdvanced ? 'Sembunyikan Detail' : '+ Detail / Jadwal'}
                                        </Button>
                                        <Button type="submit" disabled={todoForm.processing}>
                                            <Plus className="h-4 w-4" />
                                            Tambah
                                        </Button>
                                    </div>
                                </div>

                                {showAdvanced && (
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3 rounded-2xl bg-[#F8FBF9] p-4 border border-gray-100">
                                        <div>
                                            <Label>Kategori</Label>
                                            <select
                                                value={todoForm.data.category}
                                                onChange={(e) =>
                                                    todoForm.setData('category', e.target.value)
                                                }
                                                className="flex h-10 w-full rounded-2xl border border-gray-200 bg-white px-3 text-sm"
                                            >
                                                <option value="pribadi">Pribadi</option>
                                                <option value="pekerjaan">Pekerjaan</option>
                                                <option value="belajar">Belajar</option>
                                                <option value="lainnya">Lainnya</option>
                                            </select>
                                        </div>
                                        <div>
                                            <Label>Prioritas</Label>
                                            <select
                                                value={todoForm.data.priority}
                                                onChange={(e) =>
                                                    todoForm.setData('priority', e.target.value)
                                                }
                                                className="flex h-10 w-full rounded-2xl border border-gray-200 bg-white px-3 text-sm"
                                            >
                                                <option value="low">Rendah</option>
                                                <option value="medium">Sedang</option>
                                                <option value="high">Tinggi</option>
                                            </select>
                                        </div>
                                        <div>
                                            <Label>Tenggat Waktu (Opsional)</Label>
                                            <Input
                                                type="datetime-local"
                                                value={todoForm.data.due_date}
                                                onChange={(e) =>
                                                    todoForm.setData('due_date', e.target.value)
                                                }
                                                className="bg-white"
                                            />
                                        </div>
                                        <div className="sm:col-span-3">
                                            <Label>Catatan Singkat (Opsional)</Label>
                                            <Textarea
                                                rows={2}
                                                value={todoForm.data.notes}
                                                onChange={(e) =>
                                                    todoForm.setData('notes', e.target.value)
                                                }
                                                placeholder="Tambahkan catatan pendukung..."
                                                className="bg-white min-h-[64px]"
                                            />
                                        </div>
                                    </div>
                                )}
                            </form>
                        </CardContent>
                    </Card>

                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-2">
                            {[
                                { key: 'all', label: 'Semua' },
                                { key: 'today', label: 'Hari Ini' },
                                { key: 'pending', label: 'Belum Selesai' },
                                { key: 'completed', label: 'Selesai' },
                            ].map((tab) => (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => setFilter(tab.key as typeof filter)}
                                    className={`rounded-full px-4 py-1.5 text-xs font-semibold transition-all cursor-pointer ${
                                        filter === tab.key
                                            ? 'bg-[#144D29] text-white shadow-sm'
                                            : 'bg-white text-gray-600 hover:bg-[#E9F5EE] hover:text-[#144D29]'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            ))}
                        </div>

                        <div className="relative w-full sm:w-64">
                            <Search className="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-gray-400" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari to-do..."
                                className="pl-10 bg-white h-10"
                            />
                        </div>
                    </div>

                    <div className="space-y-2.5">
                        {filteredTodos.length === 0 ? (
                            <Card>
                                <CardContent className="py-12 text-center text-sm text-[#526058]">
                                    Belum ada to-do pribadi pada filter ini. Tambahkan to-do pertama Anda di atas!
                                </CardContent>
                            </Card>
                        ) : (
                            filteredTodos.map((t) => (
                                <Card
                                    key={t.id}
                                    className="hover:-translate-y-0.5 transition-transform"
                                >
                                    <CardContent className="flex items-start justify-between gap-3 p-4">
                                        <div className="flex items-start gap-3.5 min-w-0 flex-1">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    router.patch(
                                                        `/personal/todos/${t.id}/toggle`,
                                                        {},
                                                        { preserveScroll: true },
                                                    )
                                                }
                                                className={`mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2 transition-all cursor-pointer ${ringColor(
                                                    t.priority,
                                                    t.is_completed,
                                                )}`}
                                            >
                                                <Check className="h-3.5 w-3.5" />
                                            </button>
                                            <div className="min-w-0">
                                                <p
                                                    className={`text-sm font-semibold ${
                                                        t.is_completed
                                                            ? 'line-through text-gray-400'
                                                            : 'text-gray-900'
                                                    }`}
                                                >
                                                    {t.title}
                                                </p>
                                                {t.notes && (
                                                    <p className="mt-0.5 text-xs text-gray-600 whitespace-pre-line">
                                                        {t.notes}
                                                    </p>
                                                )}
                                                <div className="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-[#526058]">
                                                    <Badge variant="sage">
                                                        {CATEGORY_LABELS[t.category] ?? t.category}
                                                    </Badge>
                                                    {t.due_date && (
                                                        <span className="inline-flex items-center gap-1">
                                                            <Clock className="h-3 w-3" />
                                                            {formatDateTime(t.due_date)}
                                                        </span>
                                                    )}
                                                    {t.is_overdue && (
                                                        <span className="inline-flex items-center gap-0.5 font-semibold text-rose-600">
                                                            <AlertTriangle className="h-3 w-3" />
                                                            Terlambat
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                        </div>

                                        <div className="flex items-center gap-2 shrink-0">
                                            {priorityBadge(t.priority)}
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    router.delete(`/personal/todos/${t.id}`, {
                                                        preserveScroll: true,
                                                    })
                                                }
                                                className="rounded-full p-1.5 text-gray-400 hover:bg-rose-50 hover:text-rose-600 cursor-pointer"
                                                title="Hapus to-do"
                                            >
                                                <Trash2 className="h-4 w-4" />
                                            </button>
                                        </div>
                                    </CardContent>
                                </Card>
                            ))
                        )}
                    </div>
                </>
            )}

            {/* TAB 2: CATATAN PRIBADI (QUICK NOTES) */}
            {section === 'notes' && (
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <Card className="h-fit">
                        <CardHeader>
                            <CardTitle className="text-base">Tulis Catatan Cepat</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={handleNoteSubmit} className="space-y-3.5">
                                <div>
                                    <Label>Judul Catatan</Label>
                                    <Input
                                        value={noteForm.data.title}
                                        onChange={(e) => noteForm.setData('title', e.target.value)}
                                        placeholder="Contoh: Ide Kegiatan Akhir Pekan"
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Isi Catatan</Label>
                                    <Textarea
                                        rows={4}
                                        value={noteForm.data.content}
                                        onChange={(e) =>
                                            noteForm.setData('content', e.target.value)
                                        }
                                        placeholder="Langkah kecil setiap hari menghasilkan dampak besar..."
                                        required
                                    />
                                </div>
                                <div>
                                    <Label>Warna Kartu</Label>
                                    <div className="flex items-center gap-2 pt-1">
                                        {(['mint', 'sand', 'sky', 'rose', 'white'] as const).map(
                                            (c) => (
                                                <button
                                                    key={c}
                                                    type="button"
                                                    onClick={() => noteForm.setData('color', c)}
                                                    className={`h-7 w-7 rounded-full border-2 cursor-pointer ${
                                                        NOTE_COLORS[c]
                                                    } ${
                                                        noteForm.data.color === c
                                                            ? 'ring-2 ring-[#144D29] ring-offset-1'
                                                            : ''
                                                    }`}
                                                    title={c}
                                                />
                                            ),
                                        )}
                                    </div>
                                </div>
                                <label className="flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        checked={noteForm.data.is_pinned}
                                        onChange={(e) =>
                                            noteForm.setData('is_pinned', e.target.checked)
                                        }
                                        className="h-4 w-4 accent-[#144D29]"
                                    />
                                    Sematkan di atas
                                </label>
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={noteForm.processing}
                                >
                                    <Plus className="h-4 w-4" />
                                    Simpan Catatan
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <div className="lg:col-span-2 grid grid-cols-1 gap-3.5 sm:grid-cols-2 h-fit">
                        {notes.length === 0 ? (
                            <Card className="sm:col-span-2">
                                <CardContent className="py-12 text-center text-sm text-[#526058]">
                                    Belum ada catatan pribadi. Tulis ide, refleksi, atau catatan cepat Anda di sebelah kiri.
                                </CardContent>
                            </Card>
                        ) : (
                            notes.map((n) => (
                                <div
                                    key={n.id}
                                    className={`rounded-3xl border p-4 space-y-2 ${
                                        NOTE_COLORS[n.color] ?? NOTE_COLORS.white
                                    }`}
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <h4 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                            {n.is_pinned && (
                                                <Pin className="h-3.5 w-3.5 text-[#144D29]" />
                                            )}
                                            {n.title}
                                        </h4>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                router.delete(`/personal/notes/${n.id}`, {
                                                    preserveScroll: true,
                                                })
                                            }
                                            className="rounded-full p-1 text-gray-400 hover:bg-white/80 hover:text-rose-600 cursor-pointer"
                                        >
                                            <Trash2 className="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                    <p className="text-xs text-gray-700 whitespace-pre-line leading-relaxed">
                                        {n.content}
                                    </p>
                                    <p className="text-[10px] text-[#526058]">
                                        {n.updated_at ? formatDateTime(n.updated_at) : ''}
                                    </p>
                                </div>
                            ))
                        )}
                    </div>
                </div>
            )}

            {/* TAB 3: TARGET PRIBADI (GOALS) */}
            {section === 'goals' && (
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <Card className="h-fit">
                        <CardHeader>
                            <CardTitle className="text-base">Buat Target Pribadi Baru</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={handleGoalSubmit} className="space-y-3.5">
                                <div>
                                    <Label>Nama Target</Label>
                                    <Input
                                        value={goalForm.data.title}
                                        onChange={(e) => goalForm.setData('title', e.target.value)}
                                        placeholder="Contoh: Selesaikan 5 Pelatihan Lapangan"
                                        required
                                    />
                                </div>
                                <div className="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <Label>Angka Target</Label>
                                        <Input
                                            type="number"
                                            min={1}
                                            value={goalForm.data.target_value}
                                            onChange={(e) =>
                                                goalForm.setData(
                                                    'target_value',
                                                    Number(e.target.value),
                                                )
                                            }
                                            required
                                        />
                                    </div>
                                    <div>
                                        <Label>Satuan</Label>
                                        <Input
                                            value={goalForm.data.unit}
                                            onChange={(e) =>
                                                goalForm.setData('unit', e.target.value)
                                            }
                                            placeholder="modul / buku / jam"
                                        />
                                    </div>
                                </div>
                                <div>
                                    <Label>Target Tanggal (Opsional)</Label>
                                    <Input
                                        type="date"
                                        value={goalForm.data.target_date}
                                        onChange={(e) =>
                                            goalForm.setData('target_date', e.target.value)
                                        }
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={goalForm.processing}
                                >
                                    <Plus className="h-4 w-4" />
                                    Tambah Target
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <div className="lg:col-span-2 space-y-3">
                        {goals.length === 0 ? (
                            <Card>
                                <CardContent className="py-12 text-center text-sm text-[#526058]">
                                    Belum ada target pribadi. Buat target pengembangan diri Anda untuk memantau progres secara berkala.
                                </CardContent>
                            </Card>
                        ) : (
                            goals.map((g) => (
                                <Card key={g.id}>
                                    <CardContent className="p-4 space-y-2.5">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <h4 className="text-sm font-bold text-gray-900">
                                                    {g.title}
                                                </h4>
                                                <p className="text-xs text-[#526058]">
                                                    {g.current_value} / {g.target_value} {g.unit} (
                                                    {g.progress_percent}%)
                                                    {g.target_date
                                                        ? ` • Target ${g.target_date}`
                                                        : ''}
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        router.patch(
                                                            `/personal/goals/${g.id}/progress`,
                                                            { step: -1 },
                                                            { preserveScroll: true },
                                                        )
                                                    }
                                                    className="flex h-8 w-8 items-center justify-center rounded-full bg-[#F4F7F5] text-gray-700 hover:bg-[#E9F5EE] cursor-pointer"
                                                    title="Kurangi 1"
                                                >
                                                    <Minus className="h-3.5 w-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        router.patch(
                                                            `/personal/goals/${g.id}/progress`,
                                                            { step: 1 },
                                                            { preserveScroll: true },
                                                        )
                                                    }
                                                    className="flex h-8 w-8 items-center justify-center rounded-full bg-[#144D29] text-white hover:bg-[#0F3A1F] cursor-pointer"
                                                    title="Tambah 1"
                                                >
                                                    <Plus className="h-3.5 w-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        router.delete(`/personal/goals/${g.id}`, {
                                                            preserveScroll: true,
                                                        })
                                                    }
                                                    className="rounded-full p-1.5 text-gray-400 hover:bg-rose-50 hover:text-rose-600 cursor-pointer"
                                                    title="Hapus target"
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </button>
                                            </div>
                                        </div>
                                        <div className="h-2.5 w-full overflow-hidden rounded-full bg-[#E9F5EE]">
                                            <div
                                                className="h-full rounded-full bg-[#144D29] transition-all duration-300"
                                                style={{ width: `${g.progress_percent}%` }}
                                            />
                                        </div>
                                    </CardContent>
                                </Card>
                            ))
                        )}
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
