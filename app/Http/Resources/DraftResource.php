<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DraftResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'module' => $this->module instanceof \BackedEnum ? $this->module->value : $this->module,
            'title' => $this->title,
            'payload' => $this->payload,
            'created_by' => $this->creator ? [
                'id' => $this->creator->id,
                'firstname' => $this->creator->firstname,
                'lastname' => $this->creator->lastname,
            ] : null,
            'updated_by' => $this->updater ? [
                'id' => $this->updater->id,
                'firstname' => $this->updater->firstname,
                'lastname' => $this->updater->lastname,
            ] : null,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
