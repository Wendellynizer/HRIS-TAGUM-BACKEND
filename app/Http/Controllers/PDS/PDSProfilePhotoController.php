<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
use App\Http\Resources\PersonalInfoResource;
use App\Models\PersonalInfo;
use App\Services\PersonalInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rules\File;

class PDSProfilePhotoController extends Controller
{
    public function __construct(
        private readonly PersonalInfoService $personalInfoService
    ) {}

    public function store(Request $request, PersonalInfo $personalInfo): JsonResponse
    {
        $request->validate([
            'profile_pic' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png',
                'mimetypes:image/jpeg,image/png',
                File::types(['jpeg', 'png', 'webp'])->max(5 * 1024),
                'max:5120',
            ],
        ]);

        $updated = $this->personalInfoService->uploadPhoto(
            $personalInfo,
            $request->file('profile_pic')
        );

        return response()->json([
            'success' => true,
            'message' => 'Profile picture uploaded successfully.',
            'data' => PersonalInfoResource::make($updated),
            'errors' => null,
        ], Response::HTTP_OK);
    }

    public function destroy(PersonalInfo $personalInfo): JsonResponse
    {
        $updated = $this->personalInfoService->deletePhoto($personalInfo);

        return response()->json([
            'success' => true,
            'message' => 'Profile picture deleted successfully.',
            'data' => PersonalInfoResource::make($updated),
            'errors' => null,
        ], Response::HTTP_OK);
    }
}
