<?php

namespace App\Http\Resources;

use App\Models\Remark;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Remark
 */
class RemarkResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->ID,
            'control_no' => $this->Controlno,
            'remarks' => $this->Remarks,
            'rdate' => $this->Rdate,
        ];
    }
}
