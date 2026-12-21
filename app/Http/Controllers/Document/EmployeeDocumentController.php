<?php

namespace App\Http\Controllers\Document;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documents\StoreBatchDocumentRequest;
use App\Http\Requests\Documents\StoreDocumentRequest;
use App\Models\DocumentCategory;
use App\Models\EmployeeDocument;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeDocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService $documentService
    ) {}

    public function showRoot(string $controlNo)
    {
        $documents = $this->documentService->showRoot($controlNo);

        return response()->json([
            'success' => true,
            'data' => $documents
        ], 200);
    }

    public function showDocuments(string $controlNo, DocumentCategory $documentCategory)
    {
        $documents = EmployeeDocument::query()
            ->where('control_no', $controlNo)
            ->where('document_category_id', $documentCategory->id)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $documents
        ], 200);
    }

    public function showDocumentDetails(EmployeeDocument $document)
    {
        return response()->json([
            'success' => true,
            'data' => $document
        ], 200);
    }

    public function upload(StoreDocumentRequest $request, string $controlNo)
    {
        $validated = $request->validated();

        $result = $this->documentService->upload($controlNo, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Document uploaded successfully',
            'data' => $result
        ], 201);
    }

    public function batchUpload(StoreBatchDocumentRequest $request, string $controlNo)
    {
        $validated = $request->validated();

        $result = $this->documentService->batchUpload($controlNo, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Documents uploaded successfully',
            'data' => $result
        ], 201);
    }

    public function rename(Request $request, EmployeeDocument $document)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255']
        ]);

        $document->update([
            'title' => $validated['title'],
            'updated_by' => $request->user()->id
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Document renamed successfully',
            'data' => $document->fresh()
        ], 200);
    }

    public function delete(EmployeeDocument $document)
    {
        $this->documentService->delete($document);

        return response()->json([
            'success' => true,
            'message' => 'Document deleted successfully',
            'data' => null
        ], 200);
    }

    public function batchDelete(Request $request)
    {
        $validated = $request->validate([
            'document_ids' => ['required', 'array', 'min:1'],
            'document_ids.*' => ['required', 'integer', 'distinct', 'exists:tblEmployeeDocument,id']
        ]);

        $this->documentService->batchDelete($validated['document_ids']);

        return response()->json([
            'success' => true,
            'message' => 'Documents deleted successfully',
            'data' => null
        ], 200);
    }

    public function moveToCategory(Request $request)
    {
        $validated = $request->validate([
            'document_ids' => ['required', 'array', 'min:1'],
            'document_ids.*' => ['required', 'integer', 'distinct', 'exists:tblEmployeeDocument,id'],
            'document_category_id' => ['required', 'integer', Rule::exists('tblDocumentCategory', 'id')->where('is_active', true)],
        ]);

        $documents = $this->documentService->moveToCategory(
            $validated['document_ids'],
            $validated['document_category_id'],
        );

        return response()->json([
            'success' => true,
            'message' => 'Documents moved to category successfully',
            'data' => $documents
        ], 200);
    }

    public function moveToGroup(Request $request)
    {
        $validated = $request->validate([
            'document_ids' => ['required', 'array', 'min:1'],
            'document_ids.*' => ['required', 'integer', 'distinct', 'exists:tblEmployeeDocument,id'],
            'document_group_id' => ['nullable', 'integer', 'exists:tblDocumentGroup,id'],
        ]);

        $documents = $this->documentService->moveToGroup(
            $validated['document_ids'],
            $validated['document_group_id'] ?? null,
        );

        return response()->json([
            'success' => true,
            'message' => 'Documents moved to group successfully',
            'data' => $documents
        ], 200);
    }
}
