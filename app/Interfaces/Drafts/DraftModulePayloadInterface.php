<?php

namespace App\Interfaces\Drafts;

use App\Enums\DraftModule;

interface DraftModulePayloadInterface
{
    public function module(): DraftModule;

    public function payloadRules(): array;
}
