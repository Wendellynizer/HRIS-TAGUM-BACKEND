<?php

namespace App\Http\Resources\EmployeeProfile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class EmployeeProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $fullname = $this->formatFullName($this->Firstname, $this->MIddlename, $this->Surname);

        $fatherFullname = $this->formatFullName(
            $this->personalInfoAdditional?->FatherFirstname,
            $this->personalInfoAdditional?->FatherMiddlename,
            $this->FatherName
        );

        $motherFullname = $this->formatFullName(
            $this->personalInfoAdditional?->MotherFirstname,
            $this->personalInfoAdditional?->MotherMiddlename,
            $this->MotherName
        );

        $address = filled($this->Address)
            ? $this->Address
            : $this->formatResidentialAddress($this->personalInfoAdditional);


        $latestService = $this->relationLoaded('services')
            ? $this->services->sortByDesc('ToDate')->first()
            : null;

        $isActive = $latestService?->FromDate && $latestService?->ToDate
            ? today()->betweenIncluded($latestService->FromDate, $latestService->ToDate)
            : false;

        return [
            'id' => $this->PMID,
            'control_no' => $this->ControlNo,
            'is_active' => $isActive,
            'profile_picture' => $this->Pics
                ? Storage::disk('external_storage')->url($this->Pics)
                : null,
            'fullname' => $fullname,
            'sex' => $this->Sex,
            'civil_status' => $this->CivilStatus,
            'blood_type' => $this->BloodType,
            'birth_date' => $this->BirthDate?->format('Y-m-d') ?? $this->BirthDate,
            'birth_place' => $this->BirthPlace,
            'address' => $address,
            'mobile_no' => $this->personalInfoAdditional?->CellphoneNo,
            'father_fullname' => $fatherFullname,
            'mother_fullname' => $motherFullname,
            'educations' => $this->whenLoaded(
                'educations',
                fn() => $this->educations->map(
                    fn($item) => [
                        'id' => $item->PMID,
                        'control_no' => $item->ControlNo,
                        'education' => $item->Education,
                        'school' => $item->School,
                        'degree' => $item->Degree,
                        'graduated' => $item->Graduated,
                    ]
                )->values()
            ),

            'civil_services' => $this->whenLoaded(
                'civilServices',
                fn() => $this->civilServices->map(
                    fn($item) => [
                        'id' => $item->PMID,
                        'control_no' => $item->ControlNo,
                        'civil_serve' => $item->CivilServe,
                        'civil_service' => $item->CivilServe,
                        'eligibility' => $item->CivilServe,
                    ]
                )->values()
            ),

            'eligibilities' => $this->whenLoaded(
                'civilServices',
                fn() => $this->civilServices->map(
                    fn($item) => [
                        'id' => $item->PMID,
                        'control_no' => $item->ControlNo,
                        'civil_serve' => $item->CivilServe,
                        'civil_service' => $item->CivilServe,
                        'eligibility' => $item->CivilServe,
                    ]
                )->values()
            ),

            'trainings' => $this->whenLoaded(
                'trainings',
                fn() => $this->trainings->map(
                    fn($item) => [
                        'id' => $item->PMID,
                        'control_no' => $item->ControlNo,
                        'training' => $item->Training,
                        'dates' => $item->Dates,
                        'date_from' => $item->DateFrom instanceof \DateTimeInterface
                            ? $item->DateFrom->format('Y-m-d')
                            : $item->DateFrom,
                        'date_to' => $item->DateTo instanceof \DateTimeInterface
                            ? $item->DateTo->format('Y-m-d')
                            : $item->DateTo,
                    ]
                )->values()
            ),

            'remarks' => $this->whenLoaded(
                'remarks',
                fn() => $this->remarks->map(
                    fn($item) => [
                        'id' => $item->ID,
                        'control_no' => $item->Controlno,
                        'remarks' => $item->Remarks,
                        'rdate' => $item->Rdate?->format('Y-m-d') ?? $item->Rdate,
                    ]
                )->values()
            ),

            'position' => $this->service_record_summary['position'] ?? null,
            'office' => $this->service_record_summary['office'] ?? null,
            'appointment_status' => $this->service_record_summary['appointment_status'] ?? null,

            'service_record_summary' => $this->whenNotNull(
                $this->service_record_summary
                    ? Arr::except($this->service_record_summary, ['working_status', 'position', 'office', 'appointment_status'])
                    : null
            ),
            'government_record_summary' => $this->whenNotNull($this->government_record_summary),
        ];
    }

    /**
     * Format a full name with a middle initial, omitting the middle name when blank.
     */
    protected function formatFullName(?string $firstName, ?string $middleName, ?string $lastName): ?string
    {
        $middleInitial = filled($middleName)
            ? strtoupper(mb_substr(trim($middleName), 0, 1)) . '.'
            : null;

        $parts = array_filter([
            trim($firstName ?? ''),
            $middleInitial,
            trim($lastName ?? ''),
        ], fn(?string $part): bool => filled($part));

        return ! empty($parts) ? implode(' ', $parts) : null;
    }

    /**
     * Format full residential address from personal_addt relation.
     */
    protected function formatResidentialAddress(mixed $additional): ?string
    {
        if (! $additional) {
            return null;
        }

        $get = function (string $key) use ($additional): ?string {
            if (is_object($additional)) {
                return isset($additional->{$key}) ? (string) $additional->{$key} : null;
            }
            if (is_array($additional)) {
                return isset($additional[$key]) ? (string) $additional[$key] : null;
            }

            return null;
        };

        $streetPart = trim(implode(' ', array_filter([
            trim((string) ($get('Rhouse') ?? $get('rhouse') ?? '')),
            trim((string) ($get('Rstreet') ?? $get('rstreet') ?? '')),
            trim((string) ($get('Rsubdivision') ?? $get('rsubdivision') ?? '')),
        ], fn(string $val): bool => filled($val))));

        $addressParts = array_filter([
            $streetPart,
            trim((string) ($get('Rbarangay') ?? $get('rbarangay') ?? '')),
            trim((string) ($get('Rcity') ?? $get('rcity') ?? '')),
            trim((string) ($get('Rprovince') ?? $get('rprovince') ?? '')),
        ], fn(string $val): bool => filled($val));

        return ! empty($addressParts) ? implode(', ', $addressParts) : null;
    }
}
