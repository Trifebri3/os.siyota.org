<?php

namespace App\Domains\Task\Services;

use App\Domains\Task\Enums\TaskStatus;
use App\Domains\Task\Models\Task;
use App\Domains\Task\Models\TaskUpdate;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RecurringTaskService
{
    public function calculateNextOccurrence(Carbon $base, string $type, int $interval = 1): ?Carbon
    {
        $step = max(1, $interval);

        return match ($type) {
            'daily' => $base->copy()->addDays($step),
            'weekly' => $base->copy()->addWeeks($step),
            'monthly' => $base->copy()->addMonths($step),
            default => null,
        };
    }

    public function spawnOccurrence(Task $template): ?Task
    {
        if ($template->recurrence_type === 'none') {
            return null;
        }

        $nextAt = $template->next_occurrence_at
            ? Carbon::parse($template->next_occurrence_at)
            : $this->calculateNextOccurrence($template->deadline ?? now(), $template->recurrence_type, $template->recurrence_interval ?? 1);

        if (! $nextAt) {
            return null;
        }

        if ($template->recurrence_end_date && $nextAt->toDateString() > $template->recurrence_end_date->toDateString()) {
            $template->update(['next_occurrence_at' => null]);

            return null;
        }

        return DB::transaction(function () use ($template, $nextAt) {
            $periodLabel = match ($template->recurrence_type) {
                'daily' => $nextAt->format('d M Y'),
                'weekly' => 'Minggu '.$nextAt->format('W, Y'),
                'monthly' => $nextAt->format('M Y'),
                default => $nextAt->format('d M Y'),
            };

            $child = Task::create([
                'project_id' => $template->project_id,
                'program_id' => $template->program_id,
                'scope' => $template->scope,
                'title' => "{$template->title} ({$periodLabel})",
                'description' => $template->description,
                'expected_output' => $template->expected_output,
                'form_schema' => $template->form_schema,
                'priority' => $template->priority,
                'status' => TaskStatus::Todo,
                'deadline' => $nextAt,
                'recurrence_type' => 'none',
                'recurrence_interval' => 1,
                'parent_task_id' => $template->id,
                'created_by' => $template->created_by,
                'reviewer_id' => $template->reviewer_id,
            ]);

            $assigneeIds = $template->assignees()->pluck('users.id')->all();
            if (! empty($assigneeIds)) {
                $child->assignees()->sync($assigneeIds);
            }

            TaskUpdate::create([
                'task_id' => $child->id,
                'user_id' => $template->created_by,
                'from_status' => null,
                'to_status' => TaskStatus::Todo->value,
                'comment' => "Dibuat otomatis dari jadwal tugas berulang ({$template->recurrence_type}).",
                'created_at' => now(),
            ]);

            $following = $this->calculateNextOccurrence($nextAt, $template->recurrence_type, $template->recurrence_interval ?? 1);
            if ($template->recurrence_end_date && $following && $following->toDateString() > $template->recurrence_end_date->toDateString()) {
                $following = null;
            }

            $template->update(['next_occurrence_at' => $following]);

            return $child;
        });
    }

    public function generateDueOccurrences(): int
    {
        $templates = Task::query()
            ->where('recurrence_type', '!=', 'none')
            ->whereNotNull('next_occurrence_at')
            ->where('next_occurrence_at', '<=', now())
            ->get();

        $created = 0;
        foreach ($templates as $template) {
            if ($this->spawnOccurrence($template) !== null) {
                $created++;
            }
        }

        return $created;
    }
}
