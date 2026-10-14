<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\Activity;
use App\Models\Announcement;
use App\Models\HrisUser;
use App\Models\PDSUpdate\ChildUpdate;
use App\Services\ActivityLoggerService;
use App\Services\HrisUserService;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

it('uses hris_activity_logs table and custom Activity model', function () {
    expect(config('activitylog.table_name'))->toBe('hris_activity_logs');
    expect(config('activitylog.activity_model'))->toBe(Activity::class);

    $activity = activity()->log('Custom config verification');

    expect($activity)->toBeInstanceOf(Activity::class);
    expect($activity->getTable())->toBe('hris_activity_logs');
    $this->assertDatabaseHas('hris_activity_logs', [
        'id' => $activity->id,
        'description' => '(127.0.0.1) Custom config verification',
    ]);
});

it('automatically logs model mutations with whitelisted properties', function () {
    $announcement = Announcement::create([
        'Announcement' => 'Test Announcement for Activity Logging',
        'img' => null,
    ]);

    $this->assertDatabaseHas('hris_activity_logs', [
        'log_name' => 'announcement',
        'subject_type' => Announcement::class,
        'subject_id' => $announcement->ID,
        'description' => "(127.0.0.1) User '' created announcement 'Test Announcement for Activity Logging'.",
    ]);

    $announcement->update([
        'Announcement' => 'Updated Announcement text',
    ]);

    $this->assertDatabaseHas('hris_activity_logs', [
        'log_name' => 'announcement',
        'subject_type' => Announcement::class,
        'subject_id' => $announcement->ID,
        'description' => "(127.0.0.1) User '' updated announcement 'Updated Announcement text'.",
    ]);
});

it('logs authentication events via ActivityLoggerService and login endpoint', function () {
    $user = HrisUser::factory()->create([
        'username' => 'test_audit_user',
        'password' => 'password123',
        'status' => UserStatus::Active,
    ]);

    // Test failed login logging via ActivityLoggerService
    ActivityLoggerService::logAuthEvent('failed_login', 'Failed login attempt for username: test_audit_user', null, ['username' => 'test_audit_user']);

    $this->assertDatabaseHas('hris_activity_logs', [
        'log_name' => 'Auth',
        'event' => 'failed_login',
    ]);

    // Test successful login logging
    $this->postJson('/api/login', [
        'username' => 'test_audit_user',
        'password' => 'password123',
    ])->assertOk();

    $this->assertDatabaseHas('hris_activity_logs', [
        'log_name' => 'Auth',
        'event' => 'login',
        'causer_type' => HrisUser::class,
        'causer_id' => $user->id,
    ]);
});

it('protects activity logs API endpoints by authentication and superadmin role', function () {
    $activity = ActivityLoggerService::logAction('test', 'API access test');

    // Guest request
    $this->getJson('/api/activity-logs')
        ->assertStatus(401);

    // Regular admin user request (non-superadmin)
    $regularUser = HrisUser::factory()->create([
        'role' => UserType::Admin,
        'status' => UserStatus::Active,
    ]);

    $this->actingAs($regularUser)
        ->getJson('/api/activity-logs')
        ->assertStatus(403);

    // Superadmin request
    $superadmin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $response = $this->actingAs($superadmin)
        ->getJson('/api/activity-logs')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'log_name',
                    'description',
                    'event',
                    'subject_type',
                    'subject_id',
                    'causer',
                    'properties',
                    'batch_uuid',
                    'ip',
                    'created_at',
                ],
            ],
            'meta' => ['current_page', 'last_page', 'per_page', 'total'],
        ]);

    expect(count($response->json('data')))->toBeGreaterThan(0);
});

it('supports pagination and filtering on activity logs endpoint', function () {
    $superadmin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $otherUser = HrisUser::factory()->create([
        'role' => UserType::Admin,
        'status' => UserStatus::Active,
    ]);

    $log1 = activity('Audit')
        ->causedBy($otherUser)
        ->event('search_event')
        ->log('Specific unique description for search');

    $log2 = activity('Security')
        ->causedBy($superadmin)
        ->event('security_event')
        ->log('Another event description');

    // Filter by search
    $searchResponse = $this->actingAs($superadmin)
        ->getJson('/api/activity-logs?search=unique')
        ->assertOk();

    expect($searchResponse->json('data'))->toHaveCount(1)
        ->and($searchResponse->json('data.0.description'))->toBe('(127.0.0.1) Specific unique description for search');

    // Filter by log_name
    $logNameResponse = $this->actingAs($superadmin)
        ->getJson('/api/activity-logs?log_name=Security')
        ->assertOk();

    expect(collect($logNameResponse->json('data'))->every(fn ($item) => $item['log_name'] === 'Security'))->toBeTrue();

    // Filter by causer_id
    $causerResponse = $this->actingAs($superadmin)
        ->getJson("/api/activity-logs?causer_id={$otherUser->id}")
        ->assertOk();

    expect(collect($causerResponse->json('data'))->every(fn ($item) => $item['causer']['username'] === $otherUser->username))->toBeTrue();

    // Pagination perPage limit test
    $paginatedResponse = $this->actingAs($superadmin)
        ->getJson('/api/activity-logs?perPage=1')
        ->assertOk();

    expect($paginatedResponse->json('meta.per_page'))->toBe(1)
        ->and(count($paginatedResponse->json('data')))->toBe(1);
});

it('logs activity automatically when updating user via HrisUserService', function () {
    $superadmin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $user = HrisUser::factory()->create([
        'role' => UserType::Admin,
        'status' => UserStatus::Active,
        'username' => 'before_username',
    ]);

    $this->actingAs($superadmin);

    app(HrisUserService::class)->update($user, [
        'username' => 'after_username',
    ]);

    $this->assertDatabaseHas('hris_activity_logs', [
        'log_name' => 'User Management',
        'subject_type' => HrisUser::class,
        'subject_id' => $user->id,
        'event' => 'updated',
        'description' => "(127.0.0.1) User '{$superadmin->getFullName()}' updated account of '{$user->fresh()->getFullName()}'.",
    ]);
});

it('logs activity when resetting password via HrisUserService', function () {
    $superadmin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $user = HrisUser::factory()->create([
        'role' => UserType::Admin,
        'status' => UserStatus::Active,
    ]);

    $this->actingAs($superadmin);

    app(HrisUserService::class)->resetPassword($user);

    $this->assertDatabaseHas('hris_activity_logs', [
        'log_name' => 'User Management',
        'subject_type' => HrisUser::class,
        'subject_id' => $user->id,
        'event' => 'password_reset',
        'description' => "(127.0.0.1) User '{$superadmin->getFullName()}' reset password for '{$user->getFullName()}'.",
        'causer_type' => HrisUser::class,
        'causer_id' => $superadmin->id,
    ]);
});

it('logs activity when toggling user account status via HrisUserService', function () {
    $superadmin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $user = HrisUser::factory()->create([
        'role' => UserType::Admin,
        'status' => UserStatus::Active,
    ]);

    $this->actingAs($superadmin);

    app(HrisUserService::class)->toggleAccountStatus($user);

    $this->assertDatabaseHas('hris_activity_logs', [
        'log_name' => 'User Management',
        'subject_type' => HrisUser::class,
        'subject_id' => $user->id,
        'event' => 'status_changed',
        'description' => "(127.0.0.1) User '{$superadmin->getFullName()}' inactive account for '{$user->getFullName()}'.",
        'causer_type' => HrisUser::class,
        'causer_id' => $superadmin->id,
    ]);
});

it('allows superadmin to view activity log details', function () {
    $superadmin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $log = ActivityLoggerService::logAction('Audit', 'Specific detail log', null, ['extra' => 'info'], $superadmin);

    $response = $this->actingAs($superadmin)
        ->getJson("/api/activity-logs/{$log->id}")
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                'id',
                'log_name',
                'description',
                'event',
                'subject_type',
                'subject_id',
                'causer',
                'properties',
                'batch_uuid',
                'ip',
                'created_at',
            ],
        ]);

    expect($response->json('data.id'))->toBe($log->id)
        ->and($response->json('data.ip'))->toBe('127.0.0.1')
        ->and($response->json('data.description'))->toContain('Specific detail log');
});

it('logs activity when approving and rejecting pds update requests', function () {
    $superadmin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $childUpdate = ChildUpdate::create([
        'Controlno' => '12345',
        'ChildName' => 'Jane Doe',
        'Birthdate' => '2010-01-01',
        'type' => 'Add',
        'status' => 'Pending',
        'remarks' => '',
        'img' => '',
        'RequestDate' => now(),
    ]);

    // Test rejection
    $this->actingAs($superadmin)
        ->postJson("/api/pds/request-updates/children/{$childUpdate->ID}/reject", [
            'remarks' => 'Incomplete documents',
        ])
        ->assertOk();

    $this->assertDatabaseHas('hris_activity_logs', [
        'log_name' => 'PDS Update',
        'subject_type' => ChildUpdate::class,
        'subject_id' => $childUpdate->ID,
        'event' => 'rejected',
        'causer_type' => HrisUser::class,
        'causer_id' => $superadmin->id,
    ]);

    // Test approval
    $this->actingAs($superadmin)
        ->postJson("/api/pds/request-updates/children/{$childUpdate->ID}/approve")
        ->assertOk();

    $this->assertDatabaseHas('hris_activity_logs', [
        'log_name' => 'PDS Update',
        'subject_type' => ChildUpdate::class,
        'subject_id' => $childUpdate->ID,
        'event' => 'approved',
        'causer_type' => HrisUser::class,
        'causer_id' => $superadmin->id,
    ]);
});
