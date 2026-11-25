<?php

namespace App\Enums;

use App\Services\Drafts\Payloads\AppointmentsDraftPayload;
use App\Services\Drafts\Payloads\RenewalDraftPayload;

enum DraftModule: string
{
    case Appointments = 'appointments';
    case Renewal = 'renewal';

    public function payloadHandlerClass(): string
    {
        return match ($this) {
            self::Appointments => AppointmentsDraftPayload::class,
            self::Renewal => RenewalDraftPayload::class,
        };
    }
}
