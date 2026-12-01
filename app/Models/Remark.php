<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class Remark extends Model
{
    protected $table = 'tblRemarks';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Controlno',
        'Remarks',
        'Rdate',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'Rdate' => 'date',
        ];
    }

    public function personalInfo(): BelongsTo
    {
        return $this->belongsTo(PersonalInfo::class, 'Controlno', 'ControlNo');
    }
}
