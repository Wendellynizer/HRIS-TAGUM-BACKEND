<?php

namespace App\Services;

use App\Models\HrisUser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HrisUserService
{
    /**
     * Create user details and handle profile picture storage.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): HrisUser
    {
        return DB::transaction(function () use ($data) {
            if (isset($data['profile_pic']) && $data['profile_pic'] instanceof UploadedFile) {
                $data['profile_pic'] = $data['profile_pic']->store('profile-photos', 'public');
            }

            return HrisUser::create($data);
        });
    }

    /**
     * Update user profile details and profile picture.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(HrisUser $user, array $data): HrisUser
    {
        return DB::transaction(function () use ($user, $data) {
            if (array_key_exists('profile_pic', $data)) {
                $data['profile_pic'] = $this->handleProfilePhoto($user, $data['profile_pic']);
            }

            $user->update($data);

            return $user->fresh();
        });
    }

    private function handleProfilePhoto(HrisUser $user, mixed $photo): ?string
    {
        if (! $photo instanceof UploadedFile && $photo !== null) {
            return $photo;
        }

        $this->deleteStoredPhoto($user->profile_pic);

        return $photo instanceof UploadedFile
            ? $photo->store('profile-photos', 'public')
            : null;
    }

    private function deleteStoredPhoto(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
