<?php

namespace App\Actions;

use App\Models\Division;
use App\Models\Office;
use App\Models\Section;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GeneratePlantCode
{
    public function __invoke(
        string $officeCode,
        string $divisionCode,
        string $sectionCode,
        string|Carbon $dateIssued,
        string $status,
        array $metadata = []
    ): string {
        $table = match (strtolower(trim($status))) {
            'casual' => 'xCasual',
            'contractual' => 'xContractual',
            'honorarium' => 'xHonorarium',
            default => throw new InvalidArgumentException("Unsupported status [{$status}]."),
        };

        $dateParsed = Carbon::parse($dateIssued);
        $dateStr = $dateParsed->format('m/d/Y');
        $prefix = "{$officeCode}-{$divisionCode}-{$sectionCode}-{$dateStr}";

        return DB::transaction(function () use ($table, $prefix, $officeCode, $divisionCode, $sectionCode, $dateParsed, $metadata) {
            $last = DB::table($table)
                ->where('PlantCode', 'like', "{$prefix}-%")
                ->lockForUpdate()
                ->max('PlantCode');

            $seq = $last ? ((int) substr($last, -3)) + 1 : 1;
            $plantCode = sprintf('%s-%03d', $prefix, $seq);

            $officeName = Office::where('Codes', $officeCode)->value('Descriptions') ?? '';
            $divisionName = Division::where('Codes', $divisionCode)->value('Descriptions') ?? '';
            $sectionName = Section::where('Codes', $sectionCode)->value('Descriptions') ?? '';

            $record = [
                'PlantCode' => $plantCode,
                'OffCode' => $officeCode,
                'Office' => $officeName,
                'DivCode' => $divisionCode,
                'Divisions' => $divisionName,
                'SecCode' => $sectionCode,
                'Sections' => $sectionName,
                'FundCode' => $metadata['fund_code'] ?? ($metadata['fund'] ?? ''),
                'Funds' => $metadata['funds'] ?? ($metadata['fund'] ?? ''),
                'HRM' => $metadata['hrm'] ?? '',
                'Mayor' => $metadata['mayor'] ?? '',
                'Head1' => $metadata['head1'] ?? ($metadata['head'] ?? ''),
                'Head2' => $metadata['head2'] ?? '',
                'DateIssued' => $dateParsed->format('Y-m-d H:i:s'),
                'DateIssued2' => $dateParsed->format('Y-m-d H:i:s'),
                'DatePrepared' => isset($metadata['date_prepared']) ? Carbon::parse($metadata['date_prepared'])->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                'Remarks' => $metadata['remarks'] ?? '',
            ];

            if ($table === 'xContractual' || $table === 'xHonorarium') {
                $record['Heading'] = $metadata['heading'] ?? '';
            }

            DB::table($table)->insert($record);

            return $plantCode;
        });
    }
}

