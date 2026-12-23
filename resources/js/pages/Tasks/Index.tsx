import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Check,
    ChevronDown,
    ChevronUp,
    ClipboardList,
    Clock,
    Columns3,
    FileText,
    Image as ImageIcon,
    List,
    MessageSquareText,
    Paperclip,
    Plus,
    Repeat,
    Search,
    Send,
    Sparkles,
    Trash2,
    Upload,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/Card';
import { Input, Label, Textarea } from '@/components/ui/Input';
import { formatDateTime } from '@/lib/utils';

interface TaskUpdateItem {
    id: number;
    user_name: string;
    from_status: string | null;
    to_status: string | null;
    comment: string | null;
    created_at: string | null;
}

interface TaskAttachmentItem {
    id: number;
    original_name: string;
    mime_type: string;
    file_size: number;
    is_image: boolean;
    url: string;
    uploader_name: string;
    can_delete: boolean;
    created_at: string | null;
}

interface FormFieldSchema {
    key?: string;
    label: string;
    type: 'text' | 'textarea' | 'number' | 'rating' | 'select';
    required: boolean;
    options?: string[];
}

interface FormSubmissionItem {
    id: number;
    user_name: string;
    answers: Record<string, string>;
    submitted_at: string | null;
}

interface TaskItem {
    id: number;
    scope: string;
    title: string;
    description: string | null;
    expected_output: string | null;
    priority: string;
    status: string;
    status_label: string;
    deadline: string | null;
    recurrence_type: string;
    recurrence_end_date: string | null;
    next_occurrence_at: string | null;
    form_schema: FormFieldSchema[];
    form_submissions: FormSubmissionItem[];
    is_overdue: boolean;
    project_code: string | null;
    program_name: string | null;
    assignees: Array<{ id: number; name: string }>;
    can_update: boolean;
    updates: TaskUpdateItem[];
    attachments: TaskAttachmentItem[];
}

interface Option {
    value: string;
    label: string;
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function recurrenceLabel(type: string): string {
    if (type === 'daily') return 'Setiap Hari';
    if (type === 'weekly') return 'Setiap Minggu';
    if (type === 'monthly') return 'Setiap Bulan';
    return 'Tidak Berulang';
}

const WEEKLY_EVAL_TEMPLATE: FormFieldSchema[] = [
    {
        label: 'Capaian Utama Minggu Ini',
        type: 'textarea',
        required: true,
    },
    {
        label: 'Kendala & Tantangan di Lapangan',
        type: 'textarea',
        required: true,
    },
    {
        label: 'Skala Kelancaran Pelaksanaan (1–5)',
        type: 'rating',
        required: true,
    },
    {
        label: 'Rencana Tindak Lanjut Minggu Depan',
        type: 'textarea',
        required: false,
    },
];

function TaskNotesPanel({
    task,
    canCreate,
    onClose,
}: {
    task: TaskItem;
    canCreate: boolean;
    onClose?: () => void;
}) {
    const [comment, setComment] = React.useState('');
    const [files, setFiles] = React.useState<File[]>([]);
    const [submitting, setSubmitting] = React.useState(false);
    const [errorMsg, setErrorMsg] = React.useState<string | null>(null);
    const fileInputRef = React.useRef<HTMLInputElement>(null);

    const [formAnswers, setFormAnswers] = React.useState<Record<string, string>>({});
    const [submittingForm, setSubmittingForm] = React.useState(false);
    const [formError, setFormError] = React.useState<string | null>(null);

    const handleFilesChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const selected = Array.from(e.target.files ?? []);
        if (selected.length === 0) return;
        setFiles((prev) => [...prev, ...selected].slice(0, 5));
        setErrorMsg(null);
        if (fileInputRef.current) {
            fileInputRef.current.value = '';
        }
    };

    const removeFile = (index: number) => {
        setFiles((prev) => prev.filter((_, i) => i !== index));
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (comment.trim() === '' && files.length === 0) {
            setErrorMsg('Tulis catatan atau pilih minimal satu file dokumentasi.');
            return;
        }

        setSubmitting(true);
        setErrorMsg(null);

        router.post(
            `/tasks/${task.id}/notes`,
            {
                comment: comment.trim(),
                attachments: files,
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setComment('');
                    setFiles([]);
                },
                onError: (errors) => {
                    const first = Object.values(errors)[0];
                    setErrorMsg(
                        typeof first === 'string' ? first : 'Gagal menyimpan catatan/dokumentasi.',
                    );
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handleFormSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSubmittingForm(true);
        setFormError(null);
        router.post(
            `/tasks/${task.id}/form-submit`,
            { answers: formAnswers },
            {
                preserveScroll: true,
                onSuccess: () => setFormAnswers({}),
                onError: (errors) => {
                    const first = Object.values(errors)[0];
                    setFormError(typeof first === 'string' ? first : 'Periksa kembali isian form.');
                },
                onFinish: () => setSubmittingForm(false),
            },
        );
    };

    const handleDeleteAttachment = (attachmentId: number) => {
        if (!window.confirm('Hapus file dokumentasi ini?')) return;
        router.delete(`/tasks/${task.id}/attachments/${attachmentId}`, {
            preserveScroll: true,
        });
    };

    const handleGenerateNext = () => {
        router.post(`/tasks/${task.id}/generate-next`, {}, { preserveScroll: true });
    };

    const statusName = (code: string | null) => {
        const map: Record<string, string> = {
            todo: 'Belum Dimulai',
            in_progress: 'Sedang Berjalan',
            review: 'Menunggu Review',
            completed: 'Selesai',
            blocked: 'Terkendala',
        };
        return code ? map[code] ?? code : '';
    };

    return (
        <div className="border-t border-emerald-950/[0.06] bg-[#F8FBF9] px-4 py-4 sm:px-5 rounded-b-3xl space-y-5">
            {/* Info Tugas, Pengulangan & Output */}
            {(task.description ||
                task.expected_output ||
                task.project_code ||
                task.program_name ||
                task.recurrence_type !== 'none') && (
                <div className="rounded-2xl bg-white p-3.5 border border-emerald-950/[0.05] space-y-2 text-xs">
                    <div className="flex flex-wrap items-center gap-2">
                        {task.project_code && <Badge variant="success">{task.project_code}</Badge>}
                        {task.program_name && <Badge variant="sage">{task.program_name}</Badge>}
                        {task.recurrence_type !== 'none' && (
                            <Badge variant="success">
                                <Repeat className="mr-1 inline h-3 w-3" />
                                Berulang: {recurrenceLabel(task.recurrence_type)}
                            </Badge>
                        )}
                        {onClose && (
                            <button
                                type="button"
                                onClick={onClose}
                                className="ml-auto text-gray-400 hover:text-gray-700 cursor-pointer"
                                title="Tutup panel"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        )}
                    </div>
                    {task.description && (
                        <p className="text-gray-700 leading-relaxed">{task.description}</p>
                    )}
                    {task.expected_output && (
                        <p className="text-[#526058]">
                            <span className="font-semibold text-[#144D29]">Output Diharapkan:</span>{' '}
                            {task.expected_output}
                        </p>
                    )}
                    {task.recurrence_type !== 'none' && (
                        <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#F4F9F6] px-3 py-2">
                            <span className="text-[#144D29]">
                                Jadwal otomatis berikutnya:{' '}
                                <strong>
                                    {task.next_occurrence_at
                                        ? formatDateTime(task.next_occurrence_at)
                                        : 'Selesai'}
                                </strong>
                                {task.recurrence_end_date
                                    ? ` (hingga ${task.recurrence_end_date})`
                                    : ''}
                            </span>
                            {canCreate && task.next_occurrence_at && (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={handleGenerateNext}
                                >
                                    <Repeat className="h-3.5 w-3.5" />
                                    Buat Jadwal Berikutnya Sekarang
                                </Button>
                            )}
                        </div>
                    )}
                </div>
            )}

            {/* Form Evaluasi / Isian Kustom dari Project Officer */}
            {task.form_schema && task.form_schema.length > 0 && (
                <div className="rounded-2xl bg-white p-4 border border-[#144D29]/15 space-y-4">
                    <div className="flex items-center justify-between gap-2">
                        <p className="text-xs font-bold text-[#144D29] flex items-center gap-1.5">
                            <ClipboardList className="h-4 w-4" />
                            Formulir Tugas / Evaluasi ({task.form_schema.length} Pertanyaan)
                        </p>
                        <Badge variant="sage">{task.form_submissions.length} Pengisian</Badge>
                    </div>

                    {task.can_update && (
                        <form onSubmit={handleFormSubmit} className="space-y-3">
                            {task.form_schema.map((field, idx) => {
                                const fieldKey = field.key ?? `field_${idx}`;
                                const val = formAnswers[fieldKey] ?? '';
                                return (
                                    <div key={fieldKey}>
                                        <Label className="text-xs">
                                            {idx + 1}. {field.label}{' '}
                                            {field.required && (
                                                <span className="text-rose-600">*</span>
                                            )}
                                        </Label>
                                        {field.type === 'textarea' ? (
                                            <Textarea
                                                rows={2}
                                                required={field.required}
                                                value={val}
                                                onChange={(e) =>
                                                    setFormAnswers((prev) => ({
                                                        ...prev,
                                                        [fieldKey]: e.target.value,
                                                    }))
                                                }
                                                placeholder="Tuliskan jawaban Anda..."
                                                className="min-h-[68px] bg-[#F4F7F5]"
                                            />
                                        ) : field.type === 'rating' ? (
                                            <div className="flex items-center gap-2 pt-1">
                                                {['1', '2', '3', '4', '5'].map((num) => (
                                                    <button
                                                        key={num}
                                                        type="button"
                                                        onClick={() =>
                                                            setFormAnswers((prev) => ({
                                                                ...prev,
                                                                [fieldKey]: num,
                                                            }))
                                                        }
                                                        className={`h-9 w-9 rounded-full text-xs font-bold transition-all cursor-pointer ${
                                                            val === num
                                                                ? 'bg-[#144D29] text-white shadow-sm'
                                                                : 'bg-[#F4F7F5] text-gray-700 hover:bg-[#E9F5EE]'
                                                        }`}
                                                    >
                                                        {num}
                                                    </button>
                                                ))}
                                                <span className="text-[11px] text-[#526058]">
                                                    (1 = Kurang, 5 = Sangat Baik)
                                                </span>
                                            </div>
                                        ) : field.type === 'select' &&
                                          field.options &&
                                          field.options.length > 0 ? (
                                            <select
                                                required={field.required}
                                                value={val}
                                                onChange={(e) =>
                                                    setFormAnswers((prev) => ({
                                                        ...prev,
                                                        [fieldKey]: e.target.value,
                                                    }))
                                                }
                                                className="flex h-10 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                            >
                                                <option value="">Pilih jawaban...</option>
                                                {field.options.map((opt) => (
                                                    <option key={opt} value={opt}>
                                                        {opt}
                                                    </option>
                                                ))}
                                            </select>
                                        ) : (
                                            <Input
                                                type={field.type === 'number' ? 'number' : 'text'}
                                                required={field.required}
                                                value={val}
                                                onChange={(e) =>
                                                    setFormAnswers((prev) => ({
                                                        ...prev,
                                                        [fieldKey]: e.target.value,
                                                    }))
                                                }
                                                placeholder="Masukkan jawaban..."
                                            />
                                        )}
                                    </div>
                                );
                            })}

                            {formError && (
                                <p className="text-xs font-medium text-rose-600">{formError}</p>
                            )}

                            <div className="flex justify-end">
                                <Button type="submit" size="sm" disabled={submittingForm}>
                                    <Send className="h-3.5 w-3.5" />
                                    {submittingForm ? 'Mengirim...' : 'Kirim Jawaban Form'}
                                </Button>
                            </div>
                        </form>
                    )}

                    {/* Riwayat Jawaban Form */}
                    {task.form_submissions.length > 0 && (
                        <div className="border-t border-gray-100 pt-3 space-y-2.5">
                            <p className="text-xs font-semibold text-gray-800">
                                Hasil Pengisian Form ({task.form_submissions.length})
                            </p>
                            {task.form_submissions.map((sub) => (
                                <div
                                    key={sub.id}
                                    className="rounded-xl bg-[#F8FBF9] p-3 border border-gray-100 space-y-1.5 text-xs"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-semibold text-[#144D29]">
                                            {sub.user_name}
                                        </span>
                                        <span className="text-[11px] text-[#526058]">
                                            {sub.submitted_at ? formatDateTime(sub.submitted_at) : ''}
                                        </span>
                                    </div>
                                    <div className="space-y-1">
                                        {task.form_schema.map((f, idx) => {
                                            const k = f.key ?? `field_${idx}`;
                                            return (
                                                <p key={k} className="text-gray-700">
                                                    <span className="font-medium text-gray-900">
                                                        {f.label}:
                                                    </span>{' '}
                                                    {sub.answers[k] || '—'}
                                                </p>
                                            );
                                        })}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            )}

            {/* Form Input Catatan & Upload Dokumentasi */}
            {task.can_update && (
                <form
                    onSubmit={handleSubmit}
                    className="rounded-2xl bg-white p-4 border border-emerald-950/[0.06] space-y-3"
                >
                    <div className="flex items-center justify-between gap-2">
                        <p className="text-xs font-semibold text-[#144D29] flex items-center gap-1.5">
                            <MessageSquareText className="h-3.5 w-3.5" />
                            Tambah Catatan & Unggah Dokumentasi
                        </p>
                        <span className="text-[11px] text-[#526058]">
                            Maks. 5 file (Foto, PDF, Word, Excel — 10 MB/file)
                        </span>
                    </div>

                    <Textarea
                        rows={2}
                        value={comment}
                        onChange={(e) => {
                            setComment(e.target.value);
                            setErrorMsg(null);
                        }}
                        placeholder="Tulis catatan progres, kendala lapangan, atau keterangan dokumentasi..."
                        className="min-h-[72px] bg-[#F4F7F5]"
                    />

                    {files.length > 0 && (
                        <div className="flex flex-wrap gap-2">
                            {files.map((file, idx) => (
                                <span
                                    key={`${file.name}-${idx}`}
                                    className="inline-flex items-center gap-1.5 rounded-full bg-[#E9F5EE] px-3 py-1 text-xs font-medium text-[#144D29]"
                                >
                                    {file.type.startsWith('image/') ? (
                                        <ImageIcon className="h-3.5 w-3.5 shrink-0" />
                                    ) : (
                                        <FileText className="h-3.5 w-3.5 shrink-0" />
                                    )}
                                    <span className="max-w-[180px] truncate">{file.name}</span>
                                    <span className="text-[10px] opacity-75">
                                        ({formatFileSize(file.size)})
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() => removeFile(idx)}
                                        className="ml-0.5 rounded-full p-0.5 hover:bg-[#144D29]/15 cursor-pointer"
                                        title="Hapus file ini"
                                    >
                                        <X className="h-3 w-3" />
                                    </button>
                                </span>
                            ))}
                        </div>
                    )}

                    {errorMsg && (
                        <p className="text-xs font-medium text-rose-600">{errorMsg}</p>
                    )}

                    <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div>
                            <input
                                ref={fileInputRef}
                                type="file"
                                multiple
                                accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                                onChange={handleFilesChange}
                                className="hidden"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => fileInputRef.current?.click()}
                            >
                                <Upload className="h-3.5 w-3.5" />
                                Pilih Foto / Dokumentasi
                            </Button>
                        </div>

                        <Button type="submit" size="sm" disabled={submitting}>
                            <Send className="h-3.5 w-3.5" />
                            {submitting ? 'Menyimpan...' : 'Simpan Catatan & Dokumentasi'}
                        </Button>
                    </div>
                </form>
            )}

            {/* Galeri Dokumentasi */}
            <div className="space-y-2">
                <p className="text-xs font-semibold text-gray-800 flex items-center gap-1.5">
                    <Paperclip className="h-3.5 w-3.5 text-[#144D29]" />
                    Dokumentasi Terlampir ({task.attachments.length})
                </p>

                {task.attachments.length === 0 ? (
                    <p className="text-xs text-[#526058]">
                        Belum ada foto atau dokumen yang diunggah.
                    </p>
                ) : (
                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                        {task.attachments.map((att) => (
                            <div
                                key={att.id}
                                className="group relative overflow-hidden rounded-2xl border border-gray-100 bg-white p-2.5 shadow-xs"
                            >
                                {att.is_image ? (
                                    <a
                                        href={att.url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="block overflow-hidden rounded-xl bg-gray-100 aspect-[16/10]"
                                    >
                                        <img
                                            src={att.url}
                                            alt={att.original_name}
                                            className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                        />
                                    </a>
                                ) : (
                                    <a
                                        href={att.url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="flex items-center gap-2.5 rounded-xl bg-[#F4F7F5] p-3 hover:bg-[#E9F5EE] transition-colors"
                                    >
                                        <FileText className="h-6 w-6 shrink-0 text-[#144D29]" />
                                        <div className="min-w-0">
                                            <p className="truncate text-xs font-semibold text-gray-900">
                                                {att.original_name}
                                            </p>
                                            <p className="text-[11px] text-[#526058]">
                                                {formatFileSize(att.file_size)}
                                            </p>
                                        </div>
                                    </a>
                                )}

                                <div className="mt-2 flex items-center justify-between gap-2 px-0.5">
                                    <div className="min-w-0">
                                        {att.is_image && (
                                            <p className="truncate text-xs font-medium text-gray-800">
                                                {att.original_name}
                                            </p>
                                        )}
                                        <p className="truncate text-[11px] text-[#526058]">
                                            {att.uploader_name} •{' '}
                                            {att.created_at ? formatDateTime(att.created_at) : ''}
                                        </p>
                                    </div>
                                    {att.can_delete && (
                                        <button
                                            type="button"
                                            onClick={() => handleDeleteAttachment(att.id)}
                                            className="shrink-0 rounded-full p-1.5 text-gray-400 hover:bg-rose-50 hover:text-rose-600 cursor-pointer"
                                            title="Hapus dokumentasi"
                                        >
                                            <Trash2 className="h-3.5 w-3.5" />
                                        </button>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {/* Riwayat Catatan & Status */}
            <div className="space-y-2">
                <p className="text-xs font-semibold text-gray-800 flex items-center gap-1.5">
                    <MessageSquareText className="h-3.5 w-3.5 text-[#144D29]" />
                    Riwayat Catatan & Aktivitas ({task.updates.length})
                </p>

                {task.updates.length === 0 ? (
                    <p className="text-xs text-[#526058]">Belum ada catatan pada tugas ini.</p>
                ) : (
                    <div className="space-y-2">
                        {task.updates.map((upd) => (
                            <div
                                key={upd.id}
                                className="rounded-2xl border border-gray-100 bg-white px-3.5 py-2.5 text-xs"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="font-semibold text-gray-900">
                                        {upd.user_name}
                                    </span>
                                    <span className="text-[11px] text-[#526058]">
                                        {upd.created_at ? formatDateTime(upd.created_at) : ''}
                                    </span>
                                </div>
                                {upd.from_status &&
                                    upd.to_status &&
                                    upd.from_status !== upd.to_status && (
                                        <p className="mt-1 text-[11px] text-[#144D29]">
                                            Mengubah status:{' '}
                                            <strong>{statusName(upd.from_status)}</strong> →{' '}
                                            <strong>{statusName(upd.to_status)}</strong>
                                        </p>
                                    )}
                                {upd.comment && (
                                    <p className="mt-1 text-gray-700 whitespace-pre-line">
                                        {upd.comment}
                                    </p>
                                )}
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}

export default function TasksIndex({
    tasks,
    filters,
    statusOptions,
    canCreate,
    programs,
    users,
}: {
    tasks: TaskItem[];
    filters: { filter: string; status: string };
    statusOptions: Option[];
    canCreate: boolean;
    projects: Array<{ id: number; code: string; name: string }>;
    programs: Array<{ id: number; project_id: number; code: string; name: string }>;
    users: Array<{ id: number; name: string }>;
}) {
    const [viewMode, setViewMode] = React.useState<'list' | 'kanban'>('list');
    const [showCreate, setShowCreate] = React.useState(false);
    const [searchQuery, setSearchQuery] = React.useState('');
    const [expandedTaskId, setExpandedTaskId] = React.useState<number | null>(null);

    const form = useForm<{
        scope: string;
        project_id: string;
        program_id: string;
        title: string;
        description: string;
        expected_output: string;
        priority: string;
        deadline: string;
        recurrence_type: string;
        recurrence_end_date: string;
        assignee_ids: number[];
        form_schema: FormFieldSchema[];
    }>({
        scope: 'program',
        project_id: '',
        program_id: '',
        title: '',
        description: '',
        expected_output: '',
        priority: 'medium',
        deadline: '',
        recurrence_type: 'none',
        recurrence_end_date: '',
        assignee_ids: [],
        form_schema: [],
    });

    const addFormField = () => {
        form.setData('form_schema', [
            ...form.data.form_schema,
            { label: '', type: 'text', required: true, options: [] },
        ]);
    };

    const updateFormField = (index: number, patch: Partial<FormFieldSchema>) => {
        const next = form.data.form_schema.map((item, idx) =>
            idx === index ? { ...item, ...patch } : item,
        );
        form.setData('form_schema', next);
    };

    const removeFormField = (index: number) => {
        form.setData(
            'form_schema',
            form.data.form_schema.filter((_, idx) => idx !== index),
        );
    };

    const applyWeeklyEvalTemplate = () => {
        if (!form.data.title) {
            form.setData('title', 'Evaluasi Mingguan Program & Relawan');
        }
        form.setData('recurrence_type', 'weekly');
        form.setData('form_schema', WEEKLY_EVAL_TEMPLATE);
    };

    const handleCreate = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/tasks', {
            onSuccess: () => {
                form.reset();
                setShowCreate(false);
            },
        });
    };

    const handleStatusChange = (taskId: number, status: string) => {
        router.patch(`/tasks/${taskId}/status`, { status }, { preserveScroll: true });
    };

    const applyFilter = (filter: string) => {
        router.get(window.location.pathname, { filter }, { preserveState: true });
    };

    const filteredTasks = tasks.filter((t) =>
        searchQuery.trim() === ''
            ? true
            : t.title.toLowerCase().includes(searchQuery.toLowerCase()),
    );

    const selectedKanbanTask =
        viewMode === 'kanban' && expandedTaskId !== null
            ? tasks.find((t) => t.id === expandedTaskId) ?? null
            : null;

    const priorityLabel = (priority: string) => {
        if (priority === 'urgent') return 'Mendesak';
        if (priority === 'high') return 'Tinggi';
        if (priority === 'low') return 'Rendah';
        return 'Sedang';
    };

    const priorityRingColor = (priority: string, completed: boolean) => {
        if (completed) return 'border-[#144D29] bg-[#144D29] text-white';
        if (priority === 'urgent' || priority === 'high') return 'border-rose-500 text-transparent';
        if (priority === 'low') return 'border-emerald-500 text-transparent';
        return 'border-amber-500 text-transparent';
    };

    const priorityBadge = (priority: string) => {
        if (priority === 'urgent' || priority === 'high') {
            return <Badge variant="danger">{priorityLabel(priority)}</Badge>;
        }
        if (priority === 'low') {
            return <Badge variant="success">{priorityLabel(priority)}</Badge>;
        }
        return <Badge variant="warning">{priorityLabel(priority)}</Badge>;
    };

    return (
        <AppLayout
            title="Tugas Saya & Tim"
            subtitle="Kelola tugas reguler, tugas berulang (harian/mingguan/bulanan), formulir evaluasi, catatan, dan dokumentasi lapangan."
            primaryAction={
                canCreate ? (
                    <Button type="button" onClick={() => setShowCreate(!showCreate)}>
                        <Plus className="h-4 w-4" />
                        {showCreate ? 'Tutup' : 'Tambah Tugas'}
                    </Button>
                ) : null
            }
        >
            <Head title="Tugas" />

            {canCreate && showCreate && (
                <Card className="mb-6">
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                        <CardTitle>Buat Tugas Baru / Tugas Berulang</CardTitle>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={applyWeeklyEvalTemplate}
                        >
                            <Sparkles className="h-3.5 w-3.5" />
                            Pakai Template Evaluasi Mingguan
                        </Button>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleCreate} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                                <div>
                                    <Label htmlFor="scope">Tingkat Tugas</Label>
                                    <select
                                        id="scope"
                                        value={form.data.scope}
                                        onChange={(e) => form.setData('scope', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="project">Tingkat Proyek</option>
                                        <option value="program">Tingkat Program</option>
                                        <option value="individual">Individu</option>
                                    </select>
                                </div>
                                <div>
                                    <Label htmlFor="priority">Prioritas</Label>
                                    <select
                                        id="priority"
                                        value={form.data.priority}
                                        onChange={(e) => form.setData('priority', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="low">Rendah</option>
                                        <option value="medium">Sedang</option>
                                        <option value="high">Tinggi</option>
                                        <option value="urgent">Mendesak</option>
                                    </select>
                                </div>
                                <div>
                                    <Label htmlFor="program_id">Program (Opsional)</Label>
                                    <select
                                        id="program_id"
                                        value={form.data.program_id}
                                        onChange={(e) => form.setData('program_id', e.target.value)}
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="">Umum</option>
                                        {programs.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.code} — {p.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label htmlFor="deadline">Tenggat Waktu</Label>
                                    <Input
                                        id="deadline"
                                        type="datetime-local"
                                        value={form.data.deadline}
                                        onChange={(e) => form.setData('deadline', e.target.value)}
                                    />
                                </div>
                            </div>

                            {/* Pengulangan Jadwal (Harian / Mingguan / Bulanan) */}
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3 rounded-2xl bg-[#F4F9F6] p-3.5 border border-[#144D29]/10">
                                <div>
                                    <Label htmlFor="recurrence_type">Pengulangan Tugas</Label>
                                    <select
                                        id="recurrence_type"
                                        value={form.data.recurrence_type}
                                        onChange={(e) =>
                                            form.setData('recurrence_type', e.target.value)
                                        }
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-white px-3.5 text-sm"
                                    >
                                        <option value="none">Tidak Berulang (Sekali)</option>
                                        <option value="daily">Berulang Setiap Hari</option>
                                        <option value="weekly">Berulang Setiap Minggu</option>
                                        <option value="monthly">Berulang Setiap Bulan</option>
                                    </select>
                                </div>
                                <div>
                                    <Label htmlFor="recurrence_end_date">
                                        Berakhir Pada Tanggal (Opsional)
                                    </Label>
                                    <Input
                                        id="recurrence_end_date"
                                        type="date"
                                        disabled={form.data.recurrence_type === 'none'}
                                        value={form.data.recurrence_end_date}
                                        onChange={(e) =>
                                            form.setData('recurrence_end_date', e.target.value)
                                        }
                                        className="bg-white"
                                    />
                                </div>
                                <div className="flex items-end">
                                    <p className="text-xs text-[#526058] leading-relaxed">
                                        {form.data.recurrence_type === 'none'
                                            ? 'Aktifkan pengulangan untuk membuat jadwal harian, mingguan (mis. Evaluasi Mingguan), atau bulanan secara otomatis.'
                                            : `Sistem otomatis menjadwalkan ulang tugas ini ${recurrenceLabel(form.data.recurrence_type).toLowerCase()} beserta formulirnya.`}
                                    </p>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <Label htmlFor="title">Judul Tugas</Label>
                                    <Input
                                        id="title"
                                        value={form.data.title}
                                        onChange={(e) => form.setData('title', e.target.value)}
                                        placeholder="Contoh: Evaluasi Mingguan Relawan Lapangan"
                                        required
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="assignee">Penanggung Jawab</Label>
                                    <select
                                        id="assignee"
                                        value={form.data.assignee_ids[0] ?? ''}
                                        onChange={(e) =>
                                            form.setData(
                                                'assignee_ids',
                                                e.target.value ? [Number(e.target.value)] : [],
                                            )
                                        }
                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3.5 text-sm"
                                    >
                                        <option value="">Belum ditugaskan</option>
                                        {users.map((u) => (
                                            <option key={u.id} value={u.id}>
                                                {u.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div>
                                <Label htmlFor="description">Deskripsi & Instruksi Tugas</Label>
                                <Textarea
                                    id="description"
                                    value={form.data.description}
                                    onChange={(e) => form.setData('description', e.target.value)}
                                />
                            </div>

                            {/* Pembuat Form Kustom (Form Builder untuk Project Officer) */}
                            <div className="rounded-2xl border border-gray-200 bg-[#F8FBF9] p-4 space-y-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p className="text-xs font-bold text-[#144D29] flex items-center gap-1.5">
                                            <ClipboardList className="h-4 w-4" />
                                            Pembuat Form Evaluasi / Isian Tugas (Opsional)
                                        </p>
                                        <p className="text-[11px] text-[#526058]">
                                            Tambahkan pertanyaan form yang wajib diisi oleh relawan/anggota saat mengerjakan tugas ini.
                                        </p>
                                    </div>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        onClick={addFormField}
                                    >
                                        <Plus className="h-3.5 w-3.5" />
                                        Tambah Pertanyaan Form
                                    </Button>
                                </div>

                                {form.data.form_schema.length > 0 && (
                                    <div className="space-y-2.5">
                                        {form.data.form_schema.map((field, idx) => (
                                            <div
                                                key={idx}
                                                className="grid grid-cols-1 gap-2 sm:grid-cols-12 items-center rounded-xl bg-white p-3 border border-gray-100"
                                            >
                                                <div className="sm:col-span-6">
                                                    <Input
                                                        value={field.label}
                                                        onChange={(e) =>
                                                            updateFormField(idx, {
                                                                label: e.target.value,
                                                            })
                                                        }
                                                        placeholder={`Pertanyaan #${idx + 1} (mis. Capaian minggu ini)`}
                                                        required
                                                    />
                                                </div>
                                                <div className="sm:col-span-3">
                                                    <select
                                                        value={field.type}
                                                        onChange={(e) =>
                                                            updateFormField(idx, {
                                                                type: e.target
                                                                    .value as FormFieldSchema['type'],
                                                            })
                                                        }
                                                        className="flex h-11 w-full rounded-2xl border border-gray-200 bg-[#F4F7F5] px-3 text-xs"
                                                    >
                                                        <option value="text">Teks Singkat</option>
                                                        <option value="textarea">Paragraf</option>
                                                        <option value="number">Angka</option>
                                                        <option value="rating">
                                                            Skala Rating (1–5)
                                                        </option>
                                                    </select>
                                                </div>
                                                <div className="sm:col-span-2 flex items-center gap-1.5 px-1">
                                                    <input
                                                        type="checkbox"
                                                        id={`req_${idx}`}
                                                        checked={field.required}
                                                        onChange={(e) =>
                                                            updateFormField(idx, {
                                                                required: e.target.checked,
                                                            })
                                                        }
                                                        className="h-4 w-4 rounded accent-[#144D29]"
                                                    />
                                                    <label
                                                        htmlFor={`req_${idx}`}
                                                        className="text-xs text-gray-700"
                                                    >
                                                        Wajib
                                                    </label>
                                                </div>
                                                <div className="sm:col-span-1 flex justify-end">
                                                    <button
                                                        type="button"
                                                        onClick={() => removeFormField(idx)}
                                                        className="rounded-full p-2 text-gray-400 hover:bg-rose-50 hover:text-rose-600 cursor-pointer"
                                                        title="Hapus pertanyaan"
                                                    >
                                                        <Trash2 className="h-4 w-4" />
                                                    </button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>

                            <div className="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setShowCreate(false)}
                                >
                                    Batal
                                </Button>
                                <Button type="submit" disabled={form.processing}>
                                    Simpan Tugas
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            {/* Search Bar & Pill Tabs */}
            <div className="mb-5 space-y-3.5">
                <div className="relative">
                    <Search className="pointer-events-none absolute left-4 top-3.5 h-4 w-4 text-gray-400" />
                    <Input
                        value={searchQuery}
                        onChange={(e) => setSearchQuery(e.target.value)}
                        placeholder="Cari tugas..."
                        className="pl-11 bg-white shadow-[0_2px_10px_rgba(20,77,41,0.03)]"
                    />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-2">
                        {[
                            { key: 'all', label: 'Semua' },
                            { key: 'mine', label: 'Tugas Saya' },
                            { key: 'overdue', label: 'Terlambat' },
                        ].map((tab) => (
                            <button
                                key={tab.key}
                                type="button"
                                onClick={() => applyFilter(tab.key)}
                                className={`rounded-full px-4 py-1.5 text-xs font-semibold transition-all cursor-pointer ${
                                    filters.filter === tab.key
                                        ? 'bg-[#144D29] text-white shadow-sm shadow-[#144D29]/25'
                                        : 'bg-white text-gray-600 hover:bg-[#E9F5EE] hover:text-[#144D29]'
                                }`}
                            >
                                {tab.label}
                            </button>
                        ))}
                    </div>

                    <div className="flex items-center gap-1 rounded-full bg-white p-1 shadow-xs border border-gray-100">
                        <button
                            type="button"
                            onClick={() => setViewMode('list')}
                            className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition-colors cursor-pointer ${
                                viewMode === 'list'
                                    ? 'bg-[#E9F5EE] text-[#144D29]'
                                    : 'text-gray-500 hover:text-gray-800'
                            }`}
                        >
                            <List className="h-3.5 w-3.5" />
                            Daftar
                        </button>
                        <button
                            type="button"
                            onClick={() => setViewMode('kanban')}
                            className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition-colors cursor-pointer ${
                                viewMode === 'kanban'
                                    ? 'bg-[#E9F5EE] text-[#144D29]'
                                    : 'text-gray-500 hover:text-gray-800'
                            }`}
                        >
                            <Columns3 className="h-3.5 w-3.5" />
                            Kanban
                        </button>
                    </div>
                </div>
            </div>

            {viewMode === 'list' ? (
                <div className="space-y-3">
                    {filteredTasks.length === 0 ? (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-[#526058]">
                                Belum ada tugas yang sesuai dengan filter Anda.
                            </CardContent>
                        </Card>
                    ) : (
                        filteredTasks.map((t) => {
                            const isCompleted = t.status === 'completed';
                            const isExpanded = expandedTaskId === t.id;
                            return (
                                <Card key={t.id} className="overflow-hidden">
                                    <CardContent className="flex flex-wrap items-center justify-between gap-4 p-4">
                                        <div className="flex items-center gap-3.5 min-w-0 flex-1">
                                            <button
                                                type="button"
                                                disabled={!t.can_update}
                                                onClick={() =>
                                                    t.can_update &&
                                                    handleStatusChange(
                                                        t.id,
                                                        isCompleted ? 'in_progress' : 'completed',
                                                    )
                                                }
                                                className={`flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2 transition-all cursor-pointer ${priorityRingColor(
                                                    t.priority,
                                                    isCompleted,
                                                )}`}
                                                title={
                                                    isCompleted
                                                        ? 'Tandai sedang berjalan'
                                                        : 'Tandai selesai'
                                                }
                                            >
                                                <Check className="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setExpandedTaskId(isExpanded ? null : t.id)
                                                }
                                                className="min-w-0 text-left cursor-pointer"
                                            >
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <p
                                                        className={`truncate text-sm font-semibold hover:text-[#144D29] transition-colors ${
                                                            isCompleted
                                                                ? 'line-through text-gray-400'
                                                                : 'text-gray-900'
                                                        }`}
                                                    >
                                                        {t.title}
                                                    </p>
                                                    {t.recurrence_type !== 'none' && (
                                                        <Badge variant="success">
                                                            <Repeat className="mr-1 inline h-3 w-3" />
                                                            {recurrenceLabel(t.recurrence_type)}
                                                        </Badge>
                                                    )}
                                                    {t.form_schema.length > 0 && (
                                                        <Badge variant="sage">
                                                            <ClipboardList className="mr-1 inline h-3 w-3" />
                                                            Form ({t.form_schema.length})
                                                        </Badge>
                                                    )}
                                                </div>
                                                <div className="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-[#526058]">
                                                    <span className="inline-flex items-center gap-1">
                                                        <Clock className="h-3 w-3" />
                                                        {t.deadline
                                                            ? formatDateTime(t.deadline)
                                                            : 'Tanpa tenggat'}
                                                    </span>
                                                    <span>•</span>
                                                    <span>
                                                        {t.assignees.map((a) => a.name).join(', ') ||
                                                            'Belum ditugaskan'}
                                                    </span>
                                                    {t.is_overdue && (
                                                        <span className="inline-flex items-center gap-0.5 font-semibold text-rose-600">
                                                            <AlertTriangle className="h-3 w-3" />
                                                            Terlambat
                                                        </span>
                                                    )}
                                                </div>
                                            </button>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2 shrink-0">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setExpandedTaskId(isExpanded ? null : t.id)
                                                }
                                                className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer ${
                                                    isExpanded
                                                        ? 'bg-[#144D29] text-white'
                                                        : 'bg-[#E9F5EE] text-[#144D29] hover:bg-[#144D29] hover:text-white'
                                                }`}
                                            >
                                                <MessageSquareText className="h-3.5 w-3.5" />
                                                <span>{t.updates.length}</span>
                                                <Paperclip className="h-3.5 w-3.5 ml-0.5" />
                                                <span>{t.attachments.length}</span>
                                                <span className="hidden md:inline">
                                                    •{' '}
                                                    {t.form_schema.length > 0
                                                        ? 'Form, Catatan & Dok'
                                                        : 'Catatan & Dokumentasi'}
                                                </span>
                                                {isExpanded ? (
                                                    <ChevronUp className="h-3.5 w-3.5" />
                                                ) : (
                                                    <ChevronDown className="h-3.5 w-3.5" />
                                                )}
                                            </button>

                                            {priorityBadge(t.priority)}

                                            {t.can_update && (
                                                <select
                                                    value={t.status}
                                                    onChange={(e) =>
                                                        handleStatusChange(t.id, e.target.value)
                                                    }
                                                    className="h-8 rounded-full border border-gray-200 bg-[#F4F7F5] px-3 text-xs font-medium text-gray-700"
                                                >
                                                    {statusOptions.map((opt) => (
                                                        <option key={opt.value} value={opt.value}>
                                                            {opt.label}
                                                        </option>
                                                    ))}
                                                </select>
                                            )}
                                        </div>
                                    </CardContent>

                                    {isExpanded && (
                                        <TaskNotesPanel task={t} canCreate={canCreate} />
                                    )}
                                </Card>
                            );
                        })
                    )}
                </div>
            ) : (
                <div className="space-y-4">
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-3 lg:grid-cols-5">
                        {statusOptions.map((col) => {
                            const colTasks = filteredTasks.filter((t) => t.status === col.value);
                            return (
                                <div
                                    key={col.value}
                                    className="rounded-3xl border border-emerald-950/[0.05] bg-white/80 p-3.5"
                                >
                                    <div className="mb-3 flex items-center justify-between px-1">
                                        <h3 className="text-xs font-bold uppercase tracking-wider text-[#526058]">
                                            {col.label}
                                        </h3>
                                        <Badge variant="sage">{colTasks.length}</Badge>
                                    </div>
                                    <div className="space-y-2.5">
                                        {colTasks.map((t) => (
                                            <div
                                                key={t.id}
                                                className="smooth-card rounded-2xl border border-gray-100 bg-white p-3.5 shadow-xs space-y-2"
                                            >
                                                <div className="flex items-center justify-between gap-1">
                                                    {priorityBadge(t.priority)}
                                                    {t.is_overdue && (
                                                        <AlertTriangle className="h-3.5 w-3.5 text-rose-600" />
                                                    )}
                                                </div>
                                                <p className="text-sm font-semibold text-gray-900">
                                                    {t.title}
                                                </p>
                                                {t.recurrence_type !== 'none' && (
                                                    <Badge variant="success">
                                                        {recurrenceLabel(t.recurrence_type)}
                                                    </Badge>
                                                )}
                                                <p className="text-xs text-[#526058]">
                                                    {t.assignees.map((a) => a.name).join(', ') ||
                                                        '—'}
                                                </p>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setExpandedTaskId(
                                                            expandedTaskId === t.id ? null : t.id,
                                                        )
                                                    }
                                                    className="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#E9F5EE] px-2.5 py-1.5 text-xs font-medium text-[#144D29] hover:bg-[#144D29] hover:text-white transition-colors cursor-pointer"
                                                >
                                                    <MessageSquareText className="h-3.5 w-3.5" />
                                                    {t.form_schema.length > 0 ? 'Form & ' : ''}
                                                    Catatan ({t.updates.length}) • Dok (
                                                    {t.attachments.length})
                                                </button>
                                                {t.can_update && (
                                                    <select
                                                        value={t.status}
                                                        onChange={(e) =>
                                                            handleStatusChange(t.id, e.target.value)
                                                        }
                                                        className="mt-1 h-8 w-full rounded-xl border border-gray-200 bg-[#F4F7F5] px-2 text-xs"
                                                    >
                                                        {statusOptions.map((opt) => (
                                                            <option key={opt.value} value={opt.value}>
                                                                Pindah ke: {opt.label}
                                                            </option>
                                                        ))}
                                                    </select>
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            );
                        })}
                    </div>

                    {selectedKanbanTask && (
                        <Card className="overflow-hidden">
                            <CardHeader className="pb-2">
                                <CardTitle className="text-base">
                                    Form, Catatan & Dokumentasi — {selectedKanbanTask.title}
                                </CardTitle>
                            </CardHeader>
                            <TaskNotesPanel
                                task={selectedKanbanTask}
                                canCreate={canCreate}
                                onClose={() => setExpandedTaskId(null)}
                            />
                        </Card>
                    )}
                </div>
            )}
        </AppLayout>
    );
}
