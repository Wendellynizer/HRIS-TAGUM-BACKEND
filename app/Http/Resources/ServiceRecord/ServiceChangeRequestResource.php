<?php

namespace App\Http\Resources\ServiceRecord;

use App\Constants\ServiceFieldMap;
use BackedEnum;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Throwable;

class ServiceChangeRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $dbToApi = array_flip(ServiceFieldMap::SERVICE_MAP) + [
            'ControlNo' => 'control_no',
            'PMID' => 'pmid',
        ];

        $dateKeys = ['from_date', 'to_date', 'separation_date'];

        $formatValue = function (string $apiKey, mixed $val) use ($dateKeys): mixed {
            if ($val !== null && in_array($apiKey, $dateKeys, true)) {
                try {
                    return Carbon::parse($val)->format('Y-m-d');
                } catch (Throwable) {
                    return $val;
                }
            }

            return $val;
        };

        $mapKeys = function (?array $data) use ($dbToApi, $formatValue): ?array {
            if ($data === null) {
                return null;
            }

            $mapped = [];
            foreach ($data as $dbKey => $value) {
                $apiKey = $dbToApi[$dbKey] ?? strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $dbKey));
                $mapped[$apiKey] = $formatValue($apiKey, $value);
            }

            return $mapped;
        };

        return [
            'id' => $this->id,
            'control_no' => $this->control_no,
            'service_id' => $this->service_id,
            'type' => $this->type instanceof BackedEnum ? $this->type->value : $this->type,
            'status' => $this->status instanceof BackedEnum ? $this->status->value : $this->status,
            'old_values' => $mapKeys($this->old_values),
            'new_values' => $mapKeys($this->new_values),
            'remarks' => $this->remarks,
            'requested_by' => $this->requested_by ? [
                'id' => (int) $this->requested_by,
                'name' => $this->requestedBy?->getFullName(),
            ] : null,
            'reviewed_by' => $this->reviewed_by ? [
                'id' => (int) $this->reviewed_by,
                'name' => $this->reviewedBy?->getFullName(),
            ] : null,
            'reviewed_at' => $this->reviewed_at?->format('Y-m-d H:i:s'),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
