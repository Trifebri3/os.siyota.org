<?php

use App\Domains\Attendance\Models\AttendanceEvidence;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('attendance:prune-expired-evidence', function () {
    $expired = AttendanceEvidence::query()
        ->whereNotNull('retention_until')
        ->where('retention_until', '<', now())
        ->whereNotNull('selfie_path')
        ->get();

    $count = 0;
    foreach ($expired as $ev) {
        if ($ev->selfie_path && Storage::disk('local')->exists($ev->selfie_path)) {
            Storage::disk('local')->delete($ev->selfie_path);
        }
        $ev->update(['selfie_path' => null]);
        $count++;
    }

    $this->info("Pruned {$count} expired attendance selfie file(s) per retention policy.");
})->purpose('Delete attendance selfie evidence past its configured retention_until date');

Schedule::command('attendance:prune-expired-evidence')->dailyAt('02:00');

Artisan::command('tasks:generate-recurring', function (\App\Domains\Task\Services\RecurringTaskService $service) {
    $count = $service->generateDueOccurrences();
    $this->info("Generated {$count} recurring task occurrence(s).");
})->purpose('Generate scheduled daily, weekly, and monthly recurring tasks');

Schedule::command('tasks:generate-recurring')->hourly();

Artisan::command('communications:dispatch-scheduled', function (\App\Domains\Communication\Services\CommunicationDispatchService $service) {
    $count = $service->dispatchDueScheduled();
    $this->info("Dispatched {$count} scheduled communication message(s).");
})->purpose('Dispatch due scheduled WhatsApp & Email broadcast messages');

Schedule::command('communications:dispatch-scheduled')->everyFiveMinutes();
