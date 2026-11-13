<?php

namespace App\Http\Controllers;

use App\Enums\DraftModule;
use App\Http\Requests\Draft\SaveDraftRequest;
use App\Http\Resources\DraftResource;
use App\Models\Draft;
use App\Services\DraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DraftController extends Controller
{
    public function __construct(
        protected DraftService $draftService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'module' => ['required', Rule::enum(DraftModule::class)],
        ]);

        $drafts = $this->draftService->listByModule(DraftModule::from($validated['module']));

        return DraftResource::collection($drafts);
    }

    public function store(SaveDraftRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $draft = $this->draftService->create(
            module: DraftModule::from($validated['module']),
            payload: $validated['payload'],
            title: $validated['title'] ?? null,
            userId: $request->user()?->id,
        );

        $draft->loadMissing(['creator:id,firstname,lastname', 'updater:id,firstname,lastname']);

        return (new DraftResource($draft))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Draft $draft): DraftResource
    {
        $draft->loadMissing(['creator:id,firstname,lastname', 'updater:id,firstname,lastname']);

        return new DraftResource($draft);
    }

    public function update(SaveDraftRequest $request, Draft $draft): DraftResource
    {
        $validated = $request->validated();

        if ($draft->module->value !== $validated['module']) {
            throw ValidationException::withMessages([
                'module' => ['Draft module cannot be changed.'],
            ]);
        }

        $updatedDraft = $this->draftService->update(
            draft: $draft,
            payload: $validated['payload'],
            title: $validated['title'] ?? null,
            userId: $request->user()?->id,
        );

        return new DraftResource($updatedDraft);
    }

    public function destroy(Draft $draft): Response
    {
        $this->draftService->delete($draft);

        return response()->noContent();
    }
}
