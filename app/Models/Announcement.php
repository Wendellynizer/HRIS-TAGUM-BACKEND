<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $table = 'tblannouncement';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Announcement',
        'img',
    ];
}
