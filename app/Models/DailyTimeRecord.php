<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyTimeRecord extends Model
{
    protected $table = 'BIO_DB.dbo.tblDailyTimeRecords';

    protected function casts(): array
    {
        return [
            'department_id' => 'integer',
            'record_date' => 'date:Y-m-d',
            'late_minutes' => 'integer',
            'undertime_minutes' => 'integer',
            'overtime_minutes' => 'integer',
            'rendered_hours' => 'decimal:2',
            'leave_application_id' => 'integer',
            'is_adjusted' => 'boolean',
            'adjusted_by_admin_id' => 'integer',
            'adjusted_slots' => 'array',
        ];
    }
}
