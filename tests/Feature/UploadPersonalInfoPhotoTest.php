
<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    Storage::fake('public');

    $admin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);
    Sanctum::actingAs($admin, ['*']);
});

test('it uploads profile photo successfully and returns absolute url', function () {
    $person = PersonalInfo::factory()->create([
        'Pics' => null,
    ]);

    // 1x1 valid PNG base64 to avoid GD extension requirement
    $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $file = UploadedFile::fake()->createWithContent('avatar.png', $pngContent);

    $response = $this->post(route('store.photo', $person), [
        'profile_pic' => $file,
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Profile picture uploaded successfully.',
            'errors' => null,
        ]);

    $person->refresh();

    expect($person->Pics)->not->toBeNull();
    Storage::disk('public')->assertExists($person->Pics);

    $expectedUrl = Storage::disk('public')->url($person->Pics);
    expect($response->json('data.profile_pic'))->toBe($expectedUrl);
});

test('it deletes previous photo from storage when new photo is uploaded', function () {
    $oldPath = 'pds-profile-photo/old-photo.jpg';
    Storage::disk('public')->put($oldPath, 'old content');

    $person = PersonalInfo::factory()->create([
        'Pics' => $oldPath,
    ]);

    $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $newFile = UploadedFile::fake()->createWithContent('new-photo.png', $pngContent);

    $response = $this->post(route('store.photo', $person), [
        'profile_pic' => $newFile,
    ]);

    $response->assertOk();
    $person->refresh();

    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($person->Pics);
});

test('it validates required file, mime types and max size', function () {
    $person = PersonalInfo::factory()->create();

    // 1. Missing file
    $response = $this->postJson(route('store.photo', $person), []);
    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['profile_pic']);

    // 2. Invalid mime type (PDF instead of image)
    $pdf = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
    $response = $this->postJson(route('store.photo', $person), [
        'profile_pic' => $pdf,
    ]);
    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['profile_pic']);

    // 3. File exceeds 5MB (5120KB)
    $largeImage = UploadedFile::fake()->create('huge.jpg', 6000, 'image/jpeg');
    $response = $this->postJson(route('store.photo', $person), [
        'profile_pic' => $largeImage,
    ]);
    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['profile_pic']);
});

test('it cleans up photo from storage when personal info record is deleted', function () {
    $photoPath = 'pds-profile-photo/photo-to-clean.jpg';
    Storage::disk('public')->put($photoPath, 'dummy image content');

    $person = PersonalInfo::factory()->create([
        'Pics' => $photoPath,
    ]);

    Storage::disk('public')->assertExists($photoPath);

    $response = $this->deleteJson(route('destroy', $person));
    $response->assertOk();

    Storage::disk('public')->assertMissing($photoPath);
});

test('it deletes photo from storage and database when payload sends profile_pic null on update', function () {
    $photoPath = 'pds-profile-photo/photo-to-remove.jpg';
    Storage::disk('public')->put($photoPath, 'dummy image content');

    $person = PersonalInfo::factory()->create([
        'Pics' => $photoPath,
    ]);

    Storage::disk('public')->assertExists($photoPath);

    $response = $this->postJson(route('update', $person), [
        'profile_pic' => null,
    ]);

    $response->assertOk();
    $person->refresh();

    Storage::disk('public')->assertMissing($photoPath);
    expect($person->Pics)->toBeNull();
    expect($response->json('data.profile_pic'))->toBeNull();
});

test('it deletes photo via destroy photo route', function () {
    $photoPath = 'pds-profile-photo/direct-delete.jpg';
    Storage::disk('public')->put($photoPath, 'dummy image content');

    $person = PersonalInfo::factory()->create([
        'Pics' => $photoPath,
    ]);

    Storage::disk('public')->assertExists($photoPath);

    $response = $this->deleteJson(route('destroy.photo', $person));
    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Profile picture deleted successfully.',
            'errors' => null,
        ]);

    $person->refresh();

    Storage::disk('public')->assertMissing($photoPath);
    expect($person->Pics)->toBeNull();
    expect($response->json('data.profile_pic'))->toBeNull();
});
