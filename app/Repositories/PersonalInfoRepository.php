<?php

namespace App\Repositories;

use App\Models\PDSUpdate\PersonalInfoUpdate;
use App\Models\PersonalInfo;

class PersonalInfoRepository
{
    public function create(
        array $personalData,
        array $relatedData
    ): PersonalInfo {

        $personalInfo = PersonalInfo::create($personalData);

        if (! empty($relatedData['personal_addt'])) {
            $personalInfo
                ->personalInfoAddition()
                ->create($relatedData['personal_addt']);
        }

        if (! empty($relatedData['children'])) {
            $personalInfo
                ->children()
                ->createMany($relatedData['children']);
        }

        if (! empty($relatedData['education'])) {
            $personalInfo
                ->educations()
                ->createMany($relatedData['education']);
        }

        if (! empty($relatedData['civil_service'])) {
            $personalInfo
                ->civilServices()
                ->createMany($relatedData['civil_service']);
        }

        if (! empty($relatedData['experience'])) {
            $personalInfo
                ->workExperiences()
                ->createMany($relatedData['experience']);
        }

        if (! empty($relatedData['ngo'])) {
            $personalInfo
                ->ngos()
                ->createMany($relatedData['ngo']);
        }

        if (! empty($relatedData['non_academic'])) {
            $personalInfo
                ->nonAcademics()
                ->createMany($relatedData['non_academic']);
        }

        if (! empty($relatedData['organization'])) {
            $personalInfo
                ->organizations()
                ->createMany($relatedData['organization']);
        }

        if (! empty($relatedData['personal_diversity'])) {
            $personalInfo
                ->personalDiversity()
                ->create($relatedData['personal_diversity']);
        }

        if (! empty($relatedData['references'])) {
            $personalInfo
                ->references()
                ->createMany($relatedData['references']);
        }

        if (! empty($relatedData['skills'])) {
            $personalInfo
                ->skills()
                ->createMany($relatedData['skills']);
        }

        if (! empty($relatedData['trainings'])) {
            $personalInfo
                ->trainings()
                ->createMany($relatedData['trainings']);
        }

        return $personalInfo;
    }

    public function update(string $controlNo, array $data) {}

    /**
     * Get the next incremental session ID.
     */
    public function getNextSessionId(): string
    {
        $maxSessionId = PersonalInfoUpdate::query()->max('sessionID');

        return (string) (((int) $maxSessionId) + 1);
    }

    /**
     * Bulk create PDS update change requests.
     *
     * @param  array<int, array<string, mixed>>  $updateRecords
     */
    public function createUpdateRequests(array $updateRecords): bool
    {
        if (empty($updateRecords)) {
            return false;
        }

        return PersonalInfoUpdate::insert($updateRecords);
    }
}
