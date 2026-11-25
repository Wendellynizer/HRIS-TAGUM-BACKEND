<?php

namespace App\Services\Drafts;

use App\Enums\DraftModule;
use App\Models\Draft;
use Illuminate\Database\Eloquent\Collection;

class DraftService
{
    /**
     * @return Collection<int, Draft>
     */
    public function listByModule(DraftModule|string $module, ?int $userId = null): Collection
    {
        return Draft::query()
            ->forModule($module)
            ->ownedBy($userId)
            ->with([
                'creator:id,firstname,lastname',
                'updater:id,firstname,lastname',
            ])
            ->orderByDesc('updated_at')
            ->get();
    }

    public function create(DraftModule|string $module, array $payload, ?string $title = null, ?int $userId = null): Draft
    {
        return Draft::create([
            'module' => $module instanceof DraftModule ? $module : DraftModule::from($module),
            'title' => $title,
            'payload' => $payload,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);
    }

    public function update(Draft $draft, array $payload, ?string $title = null, ?int $userId = null): Draft
    {
        $draft->update([
            'title' => $title ?? $draft->title,
            'payload' => $payload,
            'updated_by' => $userId ?? $draft->updated_by,
        ]);

        return $draft->fresh(['creator:id,firstname,lastname', 'updater:id,firstname,lastname']);
    }

    public function delete(Draft $draft): void
    {
        $draft->delete();
    }

    public function deleteIfExists(DraftModule|string $module, ?int $draftId, ?int $userId = null): void
    {
        if (! $draftId || ! $userId) {
            return;
        }

        Draft::query()
            ->forModule($module)
            ->ownedBy($userId)
            ->where('id', $draftId)
            ->delete();
    }
}
