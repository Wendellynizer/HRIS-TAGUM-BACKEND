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
        'announcement',
        'img',
    ];

    public function setAnnouncementAttribute($value): void
    {
        $this->attributes['Announcement'] = $value;
    }

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'id' => 'integer',
        ];
    }
}
