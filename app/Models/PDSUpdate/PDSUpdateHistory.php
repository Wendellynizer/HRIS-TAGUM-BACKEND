<?php

namespace App\Models\PDSUpdate;

use Illuminate\Database\Eloquent\Model;

class PDSUpdateHistory extends Model
{
    protected $table = 'tblERMSAdmin';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'TableID',
        'TableName',
        'ActionDate',
    ];

    protected function casts(): array
    {
        return [
            'TableID' => 'integer',
            'ActionDate' => 'date',
        ];
    }
}
