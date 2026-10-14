<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\Announcement;
use App\Models\HrisUser;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->user = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    Sanctum::actingAs($this->user, ['*']);
    Storage::fake('public');
});

test('it can list announcements with normalized fields', function () {
    $announcement = Announcement::create([
        'Announcement' => 'October 27, 2026 - General Assembly',
        'img' => null,
    ]);

    $response = $this->getJson(route('announcements.index'));

    $response->assertOk()
        ->assertJson([
            'success' => true,
        ])
        ->assertJsonFragment([
            'id' => (int) $announcement->ID,
            'announcement' => 'October 27, 2026 - General Assembly',
            'img' => null,
        ]);
});

test('it can search announcements in index', function () {
    Announcement::create([
        'Announcement' => 'October 27, 2026 - Matching Keyword',
    ]);
    Announcement::create([
        'Announcement' => 'October 28, 2026 - Other Event',
    ]);

    $response = $this->getJson(route('announcements.index', ['search' => 'Matching Keyword']));

    $response->assertOk()
        ->assertJsonFragment(['announcement' => 'October 27, 2026 - Matching Keyword'])
        ->assertJsonMissing(['announcement' => 'October 28, 2026 - Other Event']);
});

test('it can store an announcement with formatted date and image', function () {
    $file = UploadedFile::fake()->create('banner.jpg', 100, 'image/jpeg');

    $response = $this->postJson(route('announcements.store'), [
        'date' => '2026-10-27',
        'announcement' => 'Flag Raising Ceremony',
        'img' => $file,
    ]);

    $response->assertCreated()
        ->assertJson([
            'success' => true,
            'message' => 'Announcement created successfully.',
        ]);

    $created = Announcement::latest('ID')->first();
    expect($created->Announcement)->toBe('October 27, 2026 - Flag Raising Ceremony');
    expect($created->img)->not->toBeNull();
    Storage::disk('public')->assertExists($created->img);
});

test('it validates required fields on store', function () {
    $response = $this->postJson(route('announcements.store'), []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['date', 'announcement']);
});

test('it can show an announcement with separated date and announcement_full', function () {
    $announcement = Announcement::create([
        'Announcement' => '2026-10-27 - Department Meeting',
        'img' => 'announcements/test.jpg',
    ]);

    $response = $this->getJson(route('announcements.show', $announcement));

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'id' => (int) $announcement->ID,
                'announcement_full' => '2026-10-27 - Department Meeting',
                'date' => 'October 27, 2026',
                'announcement' => 'Department Meeting',
                'img' => 'announcements/test.jpg',
            ],
        ]);
});

test('it can update an announcement date and text', function () {
    $announcement = Announcement::create([
        'Announcement' => 'October 15, 2026 - Initial Note',
        'img' => null,
    ]);

    $response = $this->postJson(route('announcements.update', $announcement), [
        'date' => '2026-10-30',
        'announcement' => 'Updated Note',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Announcement updated successfully.',
        ]);

    $announcement->refresh();
    expect($announcement->Announcement)->toBe('October 30, 2026 - Updated Note');
});

test('it can update only image and replace old image file', function () {
    $oldFile = UploadedFile::fake()->create('old.jpg', 100, 'image/jpeg');
    $oldPath = $oldFile->store('announcements', 'public');

    $announcement = Announcement::create([
        'Announcement' => 'October 15, 2026 - Preserved Text',
        'img' => $oldPath,
    ]);

    $newFile = UploadedFile::fake()->create('new.jpg', 100, 'image/jpeg');

    $response = $this->postJson(route('announcements.update', $announcement), [
        'img' => $newFile,
    ]);

    $response->assertOk();

    $announcement->refresh();
    expect($announcement->Announcement)->toBe('October 15, 2026 - Preserved Text');
    expect($announcement->img)->not->toBe($oldPath);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($announcement->img);
});

test('it can delete an announcement and its file', function () {
    $file = UploadedFile::fake()->create('to_delete.jpg', 100, 'image/jpeg');
    $path = $file->store('announcements', 'public');

    $announcement = Announcement::create([
        'Announcement' => 'October 15, 2026 - Temporary Notice',
        'img' => $path,
    ]);

    $response = $this->postJson(route('announcements.delete', $announcement));

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Announcement deleted successfully.',
        ]);

    expect(Announcement::find($announcement->ID))->toBeNull();
    Storage::disk('public')->assertMissing($path);
});
