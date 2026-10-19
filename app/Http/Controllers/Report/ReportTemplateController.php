<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\ReportTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportTemplateController extends Controller
{
    /**
     * Display a listing of the user's report templates.
     */
    public function index(Request $request): JsonResponse
    {
        $templates = ReportTemplate::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $templates,
        ]);
    }

    /**
     * Store a newly created report template.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'columns' => 'required|array|min:1',
            'columns.*' => 'string',
            'filters' => 'nullable|array',
        ]);

        $template = ReportTemplate::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'columns' => $validated['columns'],
            'filters' => $validated['filters'] ?? null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Report template created successfully.',
            'data' => $template,
        ], 201);
    }

    /**
     * Update the specified report template.
     */
    public function update(Request $request, ReportTemplate $template): JsonResponse
    {
        if ($template->user_id !== $request->user()->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'columns' => 'sometimes|required|array|min:1',
            'columns.*' => 'string',
            'filters' => 'nullable|array',
        ]);

        $template->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Report template updated successfully.',
            'data' => $template,
        ]);
    }

    /**
     * Remove the specified report template.
     */
    public function destroy(Request $request, ReportTemplate $template): JsonResponse
    {
        if ($template->user_id !== $request->user()->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized.',
            ], 403);
        }

        $template->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Report template deleted successfully.',
        ]);
    }
}
