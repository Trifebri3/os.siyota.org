<?php

namespace App\Http\Controllers\Personal;

use App\Domains\Task\Models\PersonalGoal;
use App\Domains\Task\Models\PersonalNote;
use App\Domains\Task\Models\PersonalTodo;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PersonalTodoController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $todos = PersonalTodo::query()
            ->where('user_id', $user->id)
            ->orderBy('is_completed')
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->latest()
            ->get();

        $total = $todos->count();
        $completed = $todos->where('is_completed', true)->count();
        $pending = $total - $completed;
        $overdue = $todos->filter(fn (PersonalTodo $t) => $t->isOverdue())->count();

        $notes = PersonalNote::where('user_id', $user->id)
            ->orderByDesc('is_pinned')
            ->latest()
            ->get();

        $goals = PersonalGoal::where('user_id', $user->id)
            ->latest()
            ->get();

        return Inertia::render('Personal/Index', [
            'summary' => [
                'total' => $total,
                'pending' => $pending,
                'completed' => $completed,
                'overdue' => $overdue,
                'progress_percent' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
                'notes_count' => $notes->count(),
                'goals_count' => $goals->count(),
            ],
            'todos' => $todos->map(fn (PersonalTodo $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'notes' => $t->notes,
                'category' => $t->category,
                'priority' => $t->priority,
                'due_date' => $t->due_date?->toIso8601String(),
                'is_completed' => $t->is_completed,
                'is_overdue' => $t->isOverdue(),
                'completed_at' => $t->completed_at?->toIso8601String(),
                'created_at' => $t->created_at?->toIso8601String(),
            ])->values(),
            'notes' => $notes->map(fn (PersonalNote $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'content' => $n->content,
                'color' => $n->color,
                'is_pinned' => $n->is_pinned,
                'updated_at' => $n->updated_at?->toIso8601String(),
            ])->values(),
            'goals' => $goals->map(fn (PersonalGoal $g) => [
                'id' => $g->id,
                'title' => $g->title,
                'category' => $g->category,
                'target_value' => $g->target_value,
                'current_value' => $g->current_value,
                'unit' => $g->unit,
                'progress_percent' => $g->progressPercent(),
                'target_date' => $g->target_date?->format('d M Y'),
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', Rule::in(['pribadi', 'pekerjaan', 'belajar', 'lainnya'])],
            'priority' => ['nullable', Rule::in(['low', 'medium', 'high'])],
            'due_date' => ['nullable', 'date'],
        ]);

        PersonalTodo::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'notes' => $validated['notes'] ?? null,
            'category' => $validated['category'] ?? 'pribadi',
            'priority' => $validated['priority'] ?? 'medium',
            'due_date' => $validated['due_date'] ?? null,
            'is_completed' => false,
        ]);

        return back()->with('success', 'To-Do pribadi berhasil ditambahkan.');
    }

    public function toggle(Request $request, PersonalTodo $todo): RedirectResponse
    {
        abort_unless($todo->user_id === $request->user()->id, 403);

        $next = ! $todo->is_completed;
        $todo->update([
            'is_completed' => $next,
            'completed_at' => $next ? now() : null,
        ]);

        return back();
    }

    public function destroy(Request $request, PersonalTodo $todo): RedirectResponse
    {
        abort_unless($todo->user_id === $request->user()->id, 403);
        $todo->delete();

        return back()->with('success', 'To-Do pribadi berhasil dihapus.');
    }

    public function storeNote(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:5000'],
            'color' => ['nullable', Rule::in(['mint', 'sand', 'sky', 'rose', 'white'])],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        PersonalNote::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'color' => $validated['color'] ?? 'mint',
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
        ]);

        return back()->with('success', 'Catatan pribadi berhasil disimpan.');
    }

    public function destroyNote(Request $request, PersonalNote $note): RedirectResponse
    {
        abort_unless($note->user_id === $request->user()->id, 403);
        $note->delete();

        return back()->with('success', 'Catatan pribadi dihapus.');
    }

    public function storeGoal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:40'],
            'target_value' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit' => ['nullable', 'string', 'max:32'],
            'target_date' => ['nullable', 'date'],
        ]);

        PersonalGoal::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'category' => $validated['category'] ?? 'pengembangan',
            'target_value' => $validated['target_value'],
            'current_value' => 0,
            'unit' => $validated['unit'] ?? 'langkah',
            'target_date' => $validated['target_date'] ?? null,
        ]);

        return back()->with('success', 'Target pribadi berhasil ditambahkan.');
    }

    public function incrementGoal(Request $request, PersonalGoal $goal): RedirectResponse
    {
        abort_unless($goal->user_id === $request->user()->id, 403);
        $step = (int) $request->input('step', 1);
        $next = max(0, min($goal->target_value, $goal->current_value + $step));
        $goal->update(['current_value' => $next]);

        return back();
    }

    public function destroyGoal(Request $request, PersonalGoal $goal): RedirectResponse
    {
        abort_unless($goal->user_id === $request->user()->id, 403);
        $goal->delete();

        return back()->with('success', 'Target pribadi dihapus.');
    }
}
