<?php

namespace App\Http\Controllers\Document;

use App\Http\Controllers\Controller;
use App\Models\DocumentGroup;
use App\Models\EmployeeDocument;
use App\Services\Documents\DocumentGroupService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DocumentGroupController extends Controller
{
    public function __construct(
        private readonly DocumentGroupService $documentGroupService
    ) {}

    public function showDocuments(DocumentGroup $documentGroup)
    {
        $documents = EmployeeDocument::where('document_group_id', $documentGroup->id)->get();

        return response()->json([
            'success' => true,
            'message' => 'Document group documents fetched successfully',
            'data' => $documents
        ]);
    }

    public function createGroup(string $controlNo, Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tblDocumentGroup', 'name')
                    ->where('employee_control_no', $controlNo),
            ],
        ]);

        $documentGroup = $this->documentGroupService->createDocumentGroup($controlNo, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Document group created successfully',
            'data' => $documentGroup
        ], 201);
    }

    public function groupDocuments(DocumentGroup $documentGroup, Request $request)
    {
        $validated = $request->validate([
            'document_ids' => ['required', 'array', 'min:1'],
            'document_ids.*' => ['required', 'integer', 'distinct', 'exists:tblEmployeeDocument,id'],
        ]);

        $documents = $this->documentGroupService->groupDocuments($documentGroup, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Documents grouped successfully',
            'data' => $documents
        ]);
    }

    public function ungroupDocuments(DocumentGroup $documentGroup, Request $request)
    {
        $validated = $request->validate([
            'document_ids' => ['required', 'array', 'min:1'],
            'document_ids.*' => ['required', 'integer', 'distinct', 'exists:tblEmployeeDocument,id'],
        ]);

        $documents = $this->documentGroupService->ungroupDocuments($documentGroup, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Documents ungrouped successfully',
            'data' => $documents
        ]);
    }

    public function renameGroup(DocumentGroup $documentGroup, Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tblDocumentGroup', 'name')
                    ->where('employee_control_no', $documentGroup->employee_control_no)
                    ->ignore($documentGroup->id),
            ],
        ]);

        $documentGroup->update([
            'name' => $validated['name'],
            'updated_by' => $request->user()->id
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Document group renamed successfully',
            'data' => $documentGroup
        ]);
    }

    public function deleteGroup(DocumentGroup $documentGroup)
    {
        $this->documentGroupService->deleteDocumentGroup($documentGroup);

        return response()->json([
            'success' => true,
            'message' => 'Document group deleted successfully'
        ]);
    }
}
