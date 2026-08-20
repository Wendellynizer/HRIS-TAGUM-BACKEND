<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Remark extends Model
{
    protected $table = 'xRemarks';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Controlno',
        'Remarks',
        'Rdate',
    ];

    public function personalInfo(): BelongsTo
    {
        return $this->belongsTo(PersonalInfo::class, 'Controlno', 'ControlNo');
    }
}
