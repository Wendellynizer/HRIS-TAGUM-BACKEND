<?php

use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

test('salary schedule migration supports nullable issuance reference text and rollback', function () {
    $connection = new SQLiteConnection(new PDO('sqlite::memory:'));
    $schema = $connection->getSchemaBuilder();
    $originalSchema = Schema::getFacadeRoot();
    Schema::swap($schema);

    try {
        $migration = require __DIR__.'/../../database/migrations/2026_10_29_080548_create_tbl_salary_schedule_table.php';
        $migration->up();
        $migration = require __DIR__.'/../../database/migrations/2026_10_29_080549_add_issuance_reference_to_tbl_salary_schedule_table.php';
        $migration->up();

        expect($schema->getColumnType('tblSalarySchedule', 'IssuanceReference'))->toBe('text');

        $reference = str_repeat('Issuance reference ', 30);
        $connection->table('tblSalarySchedule')->insert([
            ['IssuanceReference' => $reference],
            ['IssuanceReference' => null],
        ]);

        expect($connection->table('tblSalarySchedule')->orderBy('ID')->pluck('IssuanceReference')->all())
            ->toBe([$reference, null]);

        $migration->down();

        expect($schema->hasTable('tblSalarySchedule'))->toBeTrue();
        expect($schema->hasColumn('tblSalarySchedule', 'IssuanceReference'))->toBeFalse();
        expect($connection->table('tblSalarySchedule')->count())->toBe(2);
    } finally {
        if ($originalSchema !== null) {
            Schema::swap($originalSchema);
        } else {
            Schema::clearResolvedInstance('db.schema');
        }
    }
});
