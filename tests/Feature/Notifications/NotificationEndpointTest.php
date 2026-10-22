<?php

use App\Enums\ApprovalStatus;
use App\Enums\UpdateType;
use App\Enums\User\UserType;
use App\Models\HrisNotification;
use App\Models\HrisUser;
use App\Models\PDSUpdate\PersonalInfoUpdate;
use App\Models\PersonalInfo;
use App\Models\ServiceChangeRequest;
use App\Notifications\PDS\PendingPdsUpdateNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    // Keep cooldown hot in regular tests so opportunistic sync does not run on seeded/existing DB records
    Cache::put('pds_pending_notif_cooldown', true, now()->addMinutes(10));

    $this->user = HrisUser::factory()->create([
        'role' => UserType::Admin,
    ]);

    $this->otherUser = HrisUser::factory()->create([
        'role' => UserType::Admin,
    ]);
});

test('unauthenticated user cannot fetch notifications', function () {
    $response = $this->getJson('/api/notifications');

    $response->assertUnauthorized();
});

test('user can list own notifications with pagination and unread count', function () {
    Sanctum::actingAs($this->user);

    HrisNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\TestNotification',
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->user->id,
        'data' => json_encode(['title' => 'Test 1']),
        'read_at' => null,
    ]);

    HrisNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\TestNotification',
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->user->id,
        'data' => json_encode(['title' => 'Test 2']),
        'read_at' => now(),
    ]);

    // Notification for another user
    HrisNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\TestNotification',
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->otherUser->id,
        'data' => json_encode(['title' => 'Test Other']),
        'read_at' => null,
    ]);

    $response = $this->getJson('/api/notifications');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.unread_count', 1);
});

test('user can filter notifications by unread status', function () {
    Sanctum::actingAs($this->user);

    HrisNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\TestNotification',
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->user->id,
        'data' => json_encode(['title' => 'Unread']),
        'read_at' => null,
    ]);

    HrisNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\TestNotification',
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->user->id,
        'data' => json_encode(['title' => 'Read']),
        'read_at' => now(),
    ]);

    $response = $this->getJson('/api/notifications?filter=unread');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.read_at', null);
});

test('user can mark a notification as read', function () {
    Sanctum::actingAs($this->user);

    $notification = HrisNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\TestNotification',
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->user->id,
        'data' => json_encode(['title' => 'Mark me read']),
        'read_at' => null,
    ]);

    $response = $this->postJson("/api/notifications/{$notification->id}/read");

    $response->assertOk()
        ->assertJsonPath('success', true);

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('user cannot mark another users notification as read', function () {
    Sanctum::actingAs($this->user);

    $notification = HrisNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\TestNotification',
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->otherUser->id,
        'data' => json_encode(['title' => 'Other']),
        'read_at' => null,
    ]);

    $response = $this->postJson("/api/notifications/{$notification->id}/read");

    $response->assertNotFound();
});

test('user can mark all notifications as read', function () {
    Sanctum::actingAs($this->user);

    HrisNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\TestNotification',
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->user->id,
        'data' => json_encode(['title' => 'One']),
        'read_at' => null,
    ]);

    HrisNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\TestNotification',
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->user->id,
        'data' => json_encode(['title' => 'Two']),
        'read_at' => null,
    ]);

    $response = $this->postJson('/api/notifications/read-all');

    $response->assertOk()
        ->assertJsonPath('success', true);

    expect($this->user->unreadNotifications()->count())->toBe(0);
});

test('user can delete a notification', function () {
    Sanctum::actingAs($this->user);

    $notification = HrisNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\TestNotification',
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->user->id,
        'data' => json_encode(['title' => 'To Delete']),
        'read_at' => null,
    ]);

    $response = $this->postJson("/api/notifications/{$notification->id}/delete");

    $response->assertOk()
        ->assertJsonPath('success', true);

    expect(HrisNotification::find($notification->id))->toBeNull();
});

test('admin fetching notifications triggers opportunistic pds pending sync and creates notification', function () {
    Cache::forget('pds_pending_notif_cooldown');

    Sanctum::actingAs($this->user);

    $person = PersonalInfo::factory()->create([
        'ControlNo' => 'SYNC-NOTIF-001',
        'Surname' => 'Dela Cruz',
        'Firstname' => 'Maria',
    ]);

    PersonalInfoUpdate::create([
        'ControlNo' => $person->ControlNo,
        'type' => UpdateType::Edit,
        'col' => 'Firstname',
        'label' => 'First Name',
        'Dfrom' => 'Maria',
        'Dto' => 'Maria Clara',
        'status' => ApprovalStatus::Pending,
        'sessionID' => 'test-session',
        'RequestDate' => now(),
    ]);

    $response = $this->getJson('/api/notifications');

    $response->assertOk()
        ->assertJsonPath('success', true);

    $pdsNotif = $this->user->notifications()
        ->where('type', PendingPdsUpdateNotification::class)
        ->first();

    expect($pdsNotif)->not->toBeNull();
    expect($pdsNotif->data['control_no'])->toBe('SYNC-NOTIF-001');
    expect($pdsNotif->data['employee_name'])->toContain('Maria');
});

test('user can fetch preview notifications with pending counts', function () {
    Sanctum::actingAs($this->user);

    $person = PersonalInfo::factory()->create([
        'ControlNo' => 'NAV-001',
    ]);

    PersonalInfoUpdate::create([
        'ControlNo' => $person->ControlNo,
        'type' => UpdateType::Edit,
        'col' => 'Firstname',
        'label' => 'First Name',
        'Dfrom' => 'Juan',
        'Dto' => 'Juanito',
        'status' => ApprovalStatus::Pending,
        'sessionID' => 'test-session-pds',
        'RequestDate' => now(),
    ]);

    ServiceChangeRequest::create([
        'control_no' => $person->ControlNo,
        'service_id' => null,
        'type' => UpdateType::Add,
        'status' => ApprovalStatus::Pending,
        'requested_by' => $this->user->id,
    ]);

    for ($i = 1; $i <= 7; $i++) {
        HrisNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\TestNotification',
            'notifiable_type' => HrisUser::class,
            'notifiable_id' => $this->user->id,
            'data' => json_encode(['title' => "Preview Notif {$i}"]),
            'read_at' => null,
            'created_at' => now()->subMinutes(10 - $i),
        ]);
    }

    HrisNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\PDS\PendingPdsUpdateNotification',
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->user->id,
        'data' => json_encode([
            'title' => 'Pending PDS Update Request',
            'type' => 'pds_update',
            'control_no' => '000003',
            'link' => 'http://old-url.com',
        ]),
        'read_at' => null,
        'created_at' => now(),
    ]);

    $response = $this->getJson('/api/notifications/preview');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.unread_count', 8);

    expect($response->json('data.pending_pds_update_count'))->toBeGreaterThanOrEqual(1);
    expect($response->json('data.pending_service_record_change_count'))->toBeGreaterThanOrEqual(1);
    expect($response->json('data.notifications'))->toHaveCount(5);

    $firstItem = $response->json('data.notifications.0');
    expect(array_keys($firstItem))->toEqualCanonicalizing(['id', 'data', 'read_at', 'created_at']);
    expect($firstItem['data']['url'])->toBe('/request-status/pds-requests/000003');
    expect($firstItem['data'])->not->toHaveKey('link');
});
