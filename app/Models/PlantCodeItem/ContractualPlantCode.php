<?php

namespace App\Models\PlantCodeItem;

use App\Models\BaseModel\PlantCode;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContractualPlantCode extends PlantCode
{
    protected $table = 'xContractual';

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
        'Heading',
    ];

    public function services(): HasMany
    {
        // return parent::services()->where('xService.Status', 'CONTRACTUAL');
        return parent::services()->whereIn('xService.Status', ['CONTRACTUAL', 'JOB ORDER']);
    }
}
