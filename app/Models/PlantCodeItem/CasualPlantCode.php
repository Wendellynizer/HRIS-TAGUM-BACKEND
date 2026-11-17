<?php

namespace App\Models\PlantCodeItem;

use App\Models\BaseModel\PlantCode;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CasualPlantCode extends PlantCode
{
    protected $table = 'xCasual';

    protected $primaryKey = 'PMID';

    protected $fillable = [
        'PlantCode',
        'OffCode',
        'Office',
        'DivCode',
        'Divisions',
        'SecCode',
        'Sections',
        'FundCode',
        'Funds',
        'HRM',
        'Mayor',
        'Head1',
        'Head2',
        'DateIssued',
        'DateIssued2',
        'DatePrepared',
        'Remarks',
    ];

    public function services(): HasMany
    {
        return parent::services()->where('xService.Status', 'CASUAL');
    }
}
