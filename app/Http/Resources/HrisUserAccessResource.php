<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HrisUserAccessResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $mkey = $this->module?->mkey;

        if (! $mkey) {
            return [];
        }

        return [
            $mkey => [
                'module_id' => $this->module?->id,
                'tview' => (bool) $this->tview,
                'tadd' => (bool) $this->tadd,
                'tedit' => (bool) $this->tedit,
                'tdelete' => (bool) $this->tdelete,
                'tprint' => (bool) $this->tprint,
            ],
        ];
    }
}
