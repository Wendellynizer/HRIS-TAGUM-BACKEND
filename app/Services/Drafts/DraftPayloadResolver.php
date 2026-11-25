<?php

namespace App\Services\Drafts;

use App\Enums\DraftModule;
use App\Interfaces\Drafts\DraftModulePayloadInterface;

class DraftPayloadResolver
{
    public function resolve(DraftModule $module): DraftModulePayloadInterface
    {
        return app($module->payloadHandlerClass());
    }
}
