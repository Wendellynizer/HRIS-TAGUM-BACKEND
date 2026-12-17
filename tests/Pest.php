<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use App\Constants\Constants;
use App\Enums\User\UserType;
use App\Models\DocumentCategory;
use App\Models\EmployeeDocument;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;


/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(DatabaseTransactions::class)
    ->in('Feature');


// INITIAL beforeEach only on Feature/Documents
pest()->beforeEach(function () {
    Storage::fake(Constants::EXTERNAL_DISK_NAME);

    $this->admin = HrisUser::factory()->create(
        [
            'control_no' => '000002',
            'role' => UserType::Admin
        ],
    );
    Sanctum::actingAs($this->admin, ['*']);

    $this->employee = PersonalInfo::where('ControlNo', '000001')->firstOrFail();
    $this->category = DocumentCategory::firstOrCreate([
        'key_name' => 'pds',
        'name' => 'Personal Data Sheet',
        'is_active' => true
    ]);
})->in('Feature/Documents');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function createEmployeeDocument(array $overrides = []): EmployeeDocument
{
    return EmployeeDocument::create(array_merge([
        'control_no' => test()->employee->ControlNo,
        'document_category_id' => test()->category->id,
        'document_group_id' => null,
        'title' => 'original.pdf',
        'file_name' => 'hashed-name.pdf',
        'file_path' => test()->employee->ControlNo . '/pds/hashed-name.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 1024,
        'created_by' => test()->admin->id,
        'updated_by' => test()->admin->id,
    ], $overrides));
}
