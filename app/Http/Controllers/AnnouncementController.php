<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class AnnouncementController extends Controller
{
    /**
     * announcements.index
     */
    public function index(Request $request): JsonResponse
    {
        $announcements = Announcement::query()
            ->latest('ID')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('Announcement', 'like', '%' . $request->query('search') . '%');
            })
            ->get();

        return response()->json([
            'success' => true,
            'data' => $announcements,
        ], Response::HTTP_OK);
    }

    /**
     * announcements.store
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'Announcement' => ['required_without:announcement', 'string'],
            'announcement' => ['required_without:Announcement', 'string'],
            'img' => ['nullable'],
        ]);

        $announcementText = $request->input('Announcement') ?? $request->input('announcement');
        $imgPath = null;

        if ($request->hasFile('img')) {
            $imgPath = $request->file('img')->store('announcements', 'public');
        } elseif ($request->filled('img')) {
            $imgPath = $request->input('img');
        }

        $announcement = Announcement::create([
            'Announcement' => $announcementText,
            'img' => $imgPath,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Announcement created successfully.',
            'data' => $announcement,
        ], Response::HTTP_CREATED);
    }

    /**
     * announcements.show
     */
    public function show(Announcement $announcement): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $announcement,
        ], Response::HTTP_OK);
    }

    /**
     * announcements.update
     */
    public function update(Request $request, Announcement $announcement): JsonResponse
    {
        $request->validate([
            'announcement' => ['sometimes', 'required', 'string'],
            'img' => ['nullable'],
        ]);

        $payload = [];

        if ($request->has('Announcement') || $request->has('announcement')) {
            $payload['Announcement'] = $request->input('Announcement') ?? $request->input('announcement');
        }

        if ($request->hasFile('img')) {
            if ($announcement->img && Storage::disk('public')->exists($announcement->img)) {
                Storage::disk('public')->delete($announcement->img);
            }

            $payload['img'] = $request->file('img')->store('announcements', 'public');
        } elseif ($request->exists('img')) {
            $payload['img'] = $request->input('img');
        }

        $announcement->update($payload);

        return response()->json([
            'success' => true,
            'message' => 'Announcement updated successfully.',
            'data' => $announcement,
        ], Response::HTTP_OK);
    }

    /**
     * announcements.destroy
     */
    public function destroy(Announcement $announcement): JsonResponse
    {
        if ($announcement->img && Storage::disk('public')->exists($announcement->img)) {
            Storage::disk('public')->delete($announcement->img);
        }

        $announcement->delete();

        return response()->json([
            'success' => true,
            'message' => 'Announcement deleted successfully.',
            'data' => null,
        ], Response::HTTP_OK);
    }
}
