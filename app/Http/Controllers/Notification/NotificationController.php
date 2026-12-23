<?php

namespace App\Http\Controllers\Notification;

use App\Domains\Notification\Models\NotificationPreference;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $existingPrefs = NotificationPreference::where('user_id', $user->id)
            ->get()
            ->keyBy('event_key');

        $preferences = collect(NotificationPreference::EVENT_KEYS)->map(function ($label, $key) use ($existingPrefs) {
            $pref = $existingPrefs->get($key);

            return [
                'event_key' => $key,
                'label' => $label,
                'in_app_enabled' => $pref ? $pref->in_app_enabled : true,
                'email_enabled' => $pref ? $pref->email_enabled : true,
            ];
        })->values();

        return Inertia::render('Notifications/Index', [
            'preferences' => $preferences,
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'preferences' => ['required', 'array'],
            'preferences.*.event_key' => ['required', 'string'],
            'preferences.*.in_app_enabled' => ['required', 'boolean'],
            'preferences.*.email_enabled' => ['required', 'boolean'],
        ]);

        foreach ($validated['preferences'] as $p) {
            if (! array_key_exists($p['event_key'], NotificationPreference::EVENT_KEYS)) {
                continue;
            }

            NotificationPreference::updateOrCreate(
                ['user_id' => $request->user()->id, 'event_key' => $p['event_key']],
                [
                    'in_app_enabled' => (bool) $p['in_app_enabled'],
                    'email_enabled' => (bool) $p['email_enabled'],
                ]
            );
        }

        return back()->with('success', 'Notification preferences saved.');
    }
}
