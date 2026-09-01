<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PWD extends Model
{
    protected $table = 'xPWD';

    protected $primaryKey = 'ID';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'Controlno',
        'chronic',
        'Psychosocial',
        'Orthopedic',
        'Communication',
        'Learning',
        'Mental',
        'Visual',
        'submission_id',
    ];

    public function personalInfo()
    {
        return $this->belongsTo(PersonalInfo::class, 'PMID', 'PMID');
    }
}
