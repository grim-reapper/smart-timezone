<?php

namespace ImranAli\SmartTimezone\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ImranAli\SmartTimezone\Events\TimezoneDetected;

class SetTimezoneController
{
    /**
     * Persist a browser-detected timezone into the session (and the user
     * record when authenticated and the column is empty).
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'timezone' => ['required', 'string', 'timezone'],
        ]);

        $timezone = $validated['timezone'];

        $request->session()->put(config('smart-timezone.session_key', 'user_timezone'), $timezone);

        if (config('smart-timezone.auto_save_timezone', true)
            && ($user = $request->user())
            && ($column = config('smart-timezone.user_column'))) {
            $current = $user->getRawOriginal($column) ?? $user->getAttribute($column);

            if (blank($current)) {
                $user->forceFill([$column => $timezone])->saveQuietly();
            }
        }

        event(new TimezoneDetected($timezone, 'route', $request));

        return response()->json(['status' => 'ok', 'timezone' => $timezone]);
    }
}
