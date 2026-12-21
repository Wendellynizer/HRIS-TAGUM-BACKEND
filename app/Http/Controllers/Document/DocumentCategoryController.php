<?php

namespace App\Http\Controllers\Document;

use App\Http\Controllers\Controller;
use App\Models\DocumentCategory;
use Illuminate\Http\Request;

class DocumentCategoryController extends Controller
{
    public function index()
    {

        $categories = DocumentCategory::where('is_active', true)->smartPaginate();

        return response()->json([
            'status' => 'success',
            'message' => 'Document categories fetched successfully',
            'data' => $categories
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'key_name' => 'required|string|max:100',
            'name' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        $category = DocumentCategory::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Document category created successfully',
            'data' => $category
        ]);
    }
}
