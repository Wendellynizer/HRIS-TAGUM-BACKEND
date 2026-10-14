<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\HrisUser;
use Illuminate\Database\Eloquent\Model;

class ActivityLoggerService
{
    /**
     * Log an authentication or security event.
     */
    public static function logAuthEvent(string $event, string $description, ?HrisUser $user = null, array $properties = []): ?Activity
    {
        $logger = activity('Auth')
            ->event($event);

        if ($user) {
            $logger->causedBy($user);
        } elseif (auth()->check()) {
            $logger->causedBy(auth()->user());
        }

        $payload = array_merge([
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ], $properties);

        return $logger->withProperties($payload)->log($description);
    }

    /**
     * Log a general business action on a subject.
     */
    public static function logAction(
        string $logName,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?string $event = null
    ): ?Activity {
        $logger = activity($logName);

        if ($subject) {
            $logger->performedOn($subject);
        }

        if ($event) {
            $logger->event($event);
        }

        if (auth()->check()) {
            $logger->causedBy(auth()->user());
        }

        $payload = array_merge($properties, [
            'ip' => request()->ip(),
        ]);

        return $logger->withProperties($payload)->log($description);
    }
}
