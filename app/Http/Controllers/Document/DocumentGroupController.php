<?php

namespace App\Http\Controllers\Document;

use App\Http\Controllers\Controller;
use App\Models\DocumentGroup;
use App\Models\EmployeeDocument;
use App\Services\Documents\DocumentGroupService;
use Illuminate\Http\Request;

class DocumentGroupController extends Controller
{
    public function __construct(
        private readonly DocumentGroupService $documentGroupService
    ) {}

    public function createGroup(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean']
        ]);

        $documentGroup = $this->documentGroupService->createDocumentGroup($validated);

        return response()->json([
            'message' => 'Document group created successfully',
            'data' => $documentGroup
        ]);
    }

    public function groupDocuments(Request $request)
    {
        //
    }

    public function ungroupDocuments(Request $request)
    {
        //
    }

    public function showDocuments(DocumentGroup $documentGroup)
    {
        $documents = EmployeeDocument::where('document_group_id', $documentGroup->id)->get();

        return response()->json([
            'message' => 'Document group documents fetched successfully',
            'data' => $documents
        ]);
    }

    public function renameGroup(DocumentGroup $documentGroup, Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255']
        ]);

        $documentGroup->update([
            'name' => $validated['name'],
            'updated_by' => $request->user()->id
        ]);

        return response()->json([
            'message' => 'Document group renamed successfully',
            'data' => $documentGroup
        ]);
    }

    public function deleteGroup(DocumentGroup $documentGroup)
    {
        $this->documentGroupService->deleteDocumentGroup($documentGroup);

        return response()->json([
            'message' => 'Document group deleted successfully'
        ]);
    }
}
