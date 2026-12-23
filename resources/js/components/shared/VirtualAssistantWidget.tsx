import * as React from 'react';
import { Link } from '@inertiajs/react';
import { ArrowRight, Bot, CheckCircle2, Mic, MicOff, Send, Sparkles, X } from 'lucide-react';
import { Button } from '@/components/ui/Button';

interface ExecutedAction {
    type: string;
    label: string;
    detail: string;
    url: string;
}

interface ChatTurn {
    id: string;
    role: 'user' | 'assistant';
    text: string;
    executed?: ExecutedAction[];
}

const EXAMPLE_PROMPTS = [
    'Besok jam 10 ada ngopi bareng tim dan beli perlengkapan',
    'Besok jam 19.30 ada rapat koordinasi proyek di Google Meet',
    'Ini hasil kegiatan A: hari ini distribusi 50 paket air bersih selesai, kendala hujan',
];

export function VirtualAssistantWidget() {
    const [open, setOpen] = React.useState(false);
    const [input, setInput] = React.useState('');
    const [inputMode, setInputMode] = React.useState<'text' | 'voice'>('text');
    const [listening, setListening] = React.useState(false);
    const [loading, setLoading] = React.useState(false);
    const [turns, setTurns] = React.useState<ChatTurn[]>([
        {
            id: 'welcome',
            role: 'assistant',
            text: 'Halo! Saya Virtual Asisten IMPACT. Tinggal bilang atau ketik aktivitas Anda — saya otomatis memasukkan ke To-Do List, Kalender/Agenda, Logbook Harian, atau Catatan Pribadi.',
        },
    ]);

    const sendCommand = async (textToSend?: string, modeOverride?: 'text' | 'voice') => {
        const message = (textToSend ?? input).trim();
        if (!message || loading) return;

        const userTurn: ChatTurn = {
            id: `u-${Date.now()}`,
            role: 'user',
            text: message,
        };

        setTurns((prev) => [...prev, userTurn]);
        setInput('');
        setLoading(true);

        try {
            const csrfToken =
                document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute('content') ?? '';

            const res = await fetch('/ai-workspace/quick-command', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    user_input: message,
                    input_mode: modeOverride ?? inputMode,
                    auto_execute: true,
                }),
            });

            if (!res.ok) {
                throw new Error('Gagal memproses perintah.');
            }

            const data = (await res.json()) as {
                summary: string;
                executed: ExecutedAction[];
            };

            const replyText =
                data.executed.length > 0
                    ? `Berhasil dianalisis & diinput otomatis ke ${data.executed.length} tempat!`
                    : data.summary;

            setTurns((prev) => [
                ...prev,
                {
                    id: `a-${Date.now()}`,
                    role: 'assistant',
                    text: replyText,
                    executed: data.executed,
                },
            ]);
        } catch {
            setTurns((prev) => [
                ...prev,
                {
                    id: `e-${Date.now()}`,
                    role: 'assistant',
                    text: 'Maaf, terjadi kendala saat memproses perintah. Silakan coba lagi.',
                },
            ]);
        } finally {
            setLoading(false);
            setInputMode('text');
        }
    };

    const toggleVoice = () => {
        const SpeechRecognitionCtor =
            (window as unknown as Record<string, unknown>).SpeechRecognition ||
            (window as unknown as Record<string, unknown>).webkitSpeechRecognition;

        if (!SpeechRecognitionCtor) {
            window.alert('Gunakan Chrome/Edge terbaru untuk fitur perintah suara.');
            return;
        }

        if (listening) {
            setListening(false);
            return;
        }

        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        const recognition = new (SpeechRecognitionCtor as any)();
        recognition.lang = 'id-ID';
        recognition.interimResults = false;
        recognition.maxAlternatives = 1;

        setListening(true);
        setInputMode('voice');

        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        recognition.onresult = (event: any) => {
            const transcript = event.results?.[0]?.[0]?.transcript ?? '';
            setListening(false);
            if (transcript) {
                void sendCommand(transcript, 'voice');
            }
        };
        recognition.onerror = () => setListening(false);
        recognition.onend = () => setListening(false);
        recognition.start();
    };

    return (
        <>
            {/* Floating Trigger Button */}
            <button
                type="button"
                onClick={() => setOpen(!open)}
                className="fixed bottom-20 right-3.5 sm:right-5 lg:bottom-6 lg:right-6 z-40 inline-flex items-center gap-2 rounded-full bg-[#144D29] px-3.5 py-3 sm:px-4 text-xs font-semibold text-white shadow-lg shadow-[#144D29]/30 hover:bg-[#0F3A1F] active:scale-95 transition-all cursor-pointer"
                title="Buka Virtual Asisten IMPACT"
            >
                {open ? (
                    <>
                        <X className="h-4 w-4" />
                        <span className="hidden sm:inline">Tutup Asisten</span>
                    </>
                ) : (
                    <>
                        <Sparkles className="h-4 w-4" />
                        <span className="hidden sm:inline">Virtual Asisten</span>
                    </>
                )}
            </button>

            {/* Drawer / Chat Popover */}
            {open && (
                <div className="fixed inset-x-3 bottom-34 sm:inset-x-auto sm:right-5 sm:bottom-36 lg:bottom-20 lg:right-6 z-40 sm:w-[400px] overflow-hidden rounded-3xl border border-emerald-950/10 bg-white shadow-2xl flex flex-col max-h-[68vh] sm:max-h-[72vh]">
                    <div className="bg-gradient-to-r from-[#144D29] to-[#1E6B3B] px-4 py-3.5 text-white flex items-center justify-between">
                        <div className="flex items-center gap-2.5">
                            <div className="flex h-8 w-8 items-center justify-center rounded-full bg-white/15">
                                <Bot className="h-4 w-4" />
                            </div>
                            <div>
                                <p className="text-xs font-bold">Virtual Asisten IMPACT</p>
                                <p className="text-[10px] text-emerald-100">
                                    Auto-Input: To-Do • Agenda • Logbook • Catatan
                                </p>
                            </div>
                        </div>
                        <Link
                            href="/ai-workspace"
                            className="rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-semibold hover:bg-white/25"
                        >
                            Pengaturan AI
                        </Link>
                    </div>

                    {/* Chat Body */}
                    <div className="flex-1 overflow-y-auto p-3.5 space-y-3 bg-[#F8FBF9]">
                        {turns.map((t) => (
                            <div
                                key={t.id}
                                className={`flex flex-col ${
                                    t.role === 'user' ? 'items-end' : 'items-start'
                                }`}
                            >
                                <div
                                    className={`max-w-[88%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed ${
                                        t.role === 'user'
                                            ? 'bg-[#144D29] text-white'
                                            : 'bg-white border border-gray-100 text-gray-800 shadow-xs'
                                    }`}
                                >
                                    <p>{t.text}</p>
                                    {t.executed && t.executed.length > 0 && (
                                        <div className="mt-2.5 space-y-1.5 border-t border-gray-100 pt-2">
                                            {t.executed.map((ex, idx) => (
                                                <Link
                                                    key={`${ex.type}-${idx}`}
                                                    href={ex.url}
                                                    onClick={() => setOpen(false)}
                                                    className="flex items-center justify-between gap-2 rounded-xl bg-[#E9F5EE] px-2.5 py-1.5 text-[11px] font-medium text-[#144D29] hover:bg-[#D6ECDF]"
                                                >
                                                    <span className="flex items-center gap-1.5 min-w-0">
                                                        <CheckCircle2 className="h-3.5 w-3.5 shrink-0" />
                                                        <span className="truncate">{ex.detail}</span>
                                                    </span>
                                                    <ArrowRight className="h-3 w-3 shrink-0" />
                                                </Link>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            </div>
                        ))}

                        {loading && (
                            <div className="text-xs text-[#526058] italic px-2">
                                Virtual Asisten sedang menganalisis & menginput otomatis...
                            </div>
                        )}
                    </div>

                    {/* Quick Examples */}
                    <div className="border-t border-gray-100 bg-white px-3 pt-2 pb-1 flex gap-1.5 overflow-x-auto">
                        {EXAMPLE_PROMPTS.map((ex) => (
                            <button
                                key={ex}
                                type="button"
                                onClick={() => void sendCommand(ex, 'text')}
                                className="shrink-0 rounded-full bg-[#F4F7F5] px-2.5 py-1 text-[10px] font-medium text-[#144D29] hover:bg-[#E9F5EE] cursor-pointer"
                            >
                                “{ex.slice(0, 32)}...”
                            </button>
                        ))}
                    </div>

                    {/* Input Bar */}
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            void sendCommand();
                        }}
                        className="border-t border-gray-100 bg-white p-2.5 flex items-center gap-2"
                    >
                        <button
                            type="button"
                            onClick={toggleVoice}
                            className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-full transition-colors cursor-pointer ${
                                listening
                                    ? 'bg-rose-600 text-white animate-pulse'
                                    : 'bg-[#E9F5EE] text-[#144D29] hover:bg-[#144D29] hover:text-white'
                            }`}
                            title="Perintah Suara (Voice Note)"
                        >
                            {listening ? (
                                <MicOff className="h-4 w-4" />
                            ) : (
                                <Mic className="h-4 w-4" />
                            )}
                        </button>
                        <input
                            value={input}
                            onChange={(e) => setInput(e.target.value)}
                            placeholder="Bilang / ketik apa saja..."
                            className="h-10 flex-1 rounded-full border border-gray-200 bg-[#F4F7F5] px-3.5 text-xs focus:border-[#144D29] focus:outline-none"
                        />
                        <Button
                            type="submit"
                            size="sm"
                            disabled={loading || !input.trim()}
                            className="h-10 rounded-full px-3.5"
                        >
                            <Send className="h-3.5 w-3.5" />
                        </Button>
                    </form>
                </div>
            )}
        </>
    );
}
