<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class AnnouncementController extends Controller
{
    /**
     * announcements.index
     */
    public function index(Request $request): JsonResponse
    {
        $announcements = Announcement::query()
            ->select([
                'ID as id',
                'Announcement as announcement',
                'img',
            ])
            ->latest('ID')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('Announcement', 'like', '%' . $request->query('search') . '%');
            })
            ->smartPaginate();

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
            'date' => ['required', 'date'],
            'announcement' => ['required', 'string'],
            'img' => ['nullable'],
        ]);

        $date = Carbon::parse($request->input('date'))->format('F d, Y');
        $announcement = $request->input('announcement');

        $announcementFull = "{$date} - {$announcement}";

        $imgPath = null;

        if ($request->hasFile('img')) {
            $imgPath = $request->file('img')->store('announcements', 'public');
        } elseif ($request->filled('img')) {
            $imgPath = $request->input('img');
        }

        $announcement = Announcement::create([
            'announcement' => $announcementFull,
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
        $raw = $announcement->Announcement ?? '';
        [$date, $text] = str_contains($raw, ' - ') ? explode(' - ', $raw, 2) : [null, $raw];

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $announcement->ID,
                'img' => $announcement->img,
                'announcement_full' => $raw,
                'date' => $date ? rescue(fn() => Carbon::parse($date)->format('F d, Y'), $date) : null,
                'announcement' => $text,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * announcements.update
     */
    public function update(Request $request, Announcement $announcement): JsonResponse
    {
        $request->validate([
            'date' => ['sometimes', 'required', 'date'],
            'announcement' => ['sometimes', 'required', 'string'],
            'img' => ['nullable'],
        ]);

        $payload = [];

        if ($request->filled('date') || $request->filled('announcement')) {
            $raw = $announcement->Announcement ?? '';
            [$existingDate, $existingText] = str_contains($raw, ' - ') ? explode(' - ', $raw, 2) : [null, $raw];

            $date = $request->filled('date')
                ? Carbon::parse($request->input('date'))->format('F d, Y')
                : $existingDate;

            $text = $request->input('announcement', $existingText);

            $payload['announcement'] = $date ? "{$date} - {$text}" : $text;
        }

        if ($request->hasFile('img')) {
            if ($announcement->img) {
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
