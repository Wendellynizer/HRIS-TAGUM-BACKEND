<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
use App\Http\Resources\PDSResource;
use App\Models\PersonalInfo;
use App\Services\PDSService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rules\File;

class PDSProfilePhotoController extends Controller
{
    public function __construct(
        private readonly PDSService $pdsService
    ) {}

    public function store(Request $request, PersonalInfo $personalInfo): JsonResponse
    {
        $request->validate([
            'profile_pic' => [
                'required',
                'image',
                // 'mimes:jpg,jpeg,png',
                // 'mimetypes:image/jpeg,image/png',
                File::types(['jpeg', 'png', 'webp'])->max(5 * 1024),
            ],
        ]);

        $updated = $this->pdsService->uploadPhoto(
            $personalInfo,
            $request->file('profile_pic')
        );

        return response()->json([
            'success' => true,
            'message' => 'Profile picture uploaded successfully.',
            'data' => PDSResource::make($updated),
            'errors' => null,
        ], Response::HTTP_OK);
    }

    public function destroy(PersonalInfo $personalInfo): JsonResponse
    {
        $updated = $this->pdsService->deletePhoto($personalInfo);

        return response()->json([
            'success' => true,
            'message' => 'Profile picture deleted successfully.',
            'data' => PDSResource::make($updated),
            'errors' => null,
        ], Response::HTTP_OK);
    }
}
