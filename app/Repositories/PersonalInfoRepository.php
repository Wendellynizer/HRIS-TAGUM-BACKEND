<?php

namespace App\Repositories;

use App\Models\PersonalInfo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonalInfoRepository
{
    /**
     * @var array<string, array{relation: string, primaryKey: string}>
     */
    private const HAS_MANY_RELATIONS = [
        'children' => ['relation' => 'children', 'primaryKey' => 'PMID'],
        'education' => ['relation' => 'educations', 'primaryKey' => 'PMID'],
        'civil_service' => ['relation' => 'civilServices', 'primaryKey' => 'PMID'],
        'experience' => ['relation' => 'workExperiences', 'primaryKey' => 'ID'],
        'ngo' => ['relation' => 'ngos', 'primaryKey' => 'ID'],
        'non_academic' => ['relation' => 'nonAcademics', 'primaryKey' => 'ID'],
        'organization' => ['relation' => 'organizations', 'primaryKey' => 'ID'],
        'references' => ['relation' => 'references', 'primaryKey' => 'PMID'],
        'skills' => ['relation' => 'skills', 'primaryKey' => 'ID'],
        'trainings' => ['relation' => 'trainings', 'primaryKey' => 'PMID'],
    ];

    /**
     * Create personal info record and all related relations.
     *
     * @param  array<string, mixed>  $personalData
     * @param  array<string, mixed>  $relatedData
     */
    public function create(
        array $personalData,
        array $relatedData = []
    ): PersonalInfo {
        $personalInfo = PersonalInfo::create($personalData);

        if (! empty($relatedData['personal_addt'])) {
            $personalInfo->personalInfoAddition()->create($relatedData['personal_addt']);
        }

        if (! empty($relatedData['personal_diversity'])) {
            $personalInfo->personalDiversity()->create($relatedData['personal_diversity']);
        }

        foreach (self::HAS_MANY_RELATIONS as $key => $config) {
            if (! empty($relatedData[$key])) {
                $personalInfo->{$config['relation']}()->createMany($relatedData[$key]);
            }
        }

        return $personalInfo;
    }

    /**
     * Update personal info record and sync all related relations.
     *
     * @param  array<string, mixed>  $personalData
     * @param  array<string, mixed>  $relatedData
     */
    public function update(
        PersonalInfo $personalInfo,
        array $personalData,
        array $relatedData = []
    ): PersonalInfo {

        if (! empty($personalData)) {
            $personalInfo->update($personalData);
        }

        if (! empty($relatedData['personal_addt'])) {
            $personalInfo->personalInfoAddition()->updateOrCreate(
                ['ControlNo' => $personalInfo->ControlNo],
                $relatedData['personal_addt']
            );
        }

        if (! empty($relatedData['personal_diversity'])) {
            $personalInfo->personalDiversity()->updateOrCreate(
                ['controlno' => $personalInfo->ControlNo],
                $relatedData['personal_diversity']
            );
        }

        foreach (self::HAS_MANY_RELATIONS as $key => $config) {
            if (! empty($relatedData[$key])) {
                $this->syncHasMany(
                    $personalInfo->{$config['relation']}(),
                    $relatedData[$key],
                    $config['primaryKey']
                );
            }
        }

        return $personalInfo->fresh([
            'personalInfoAddition',
            'children',
            'educations',
            'civilServices',
            'workExperiences',
            'ngos',
            'nonAcademics',
            'organizations',
            'trainings',
            'skills',
            'personalDiversity',
            'references',
        ]);
    }

    /**
     * Sync HasMany relation created, updated, and deleted items.
     *
     * @param  HasMany<Model, PersonalInfo>  $relation
     * @param  array{created?: array<int, array<string, mixed>>, updated?: array<int, array{id: string|int, data: array<string, mixed>}>, deleted?: array<int, string|int>}  $data
     */
    private function syncHasMany(HasMany $relation, array $data, string $primaryKey): void
    {
        if (! empty($data['created'])) {
            $relation->createMany($data['created']);
        }

        if (! empty($data['updated'])) {
            $ids = array_filter(array_column($data['updated'], 'id'), fn ($id) => is_numeric($id));
            if (! empty($ids)) {
                $records = $relation->whereIn($primaryKey, $ids)->get()->keyBy($primaryKey);

                foreach ($data['updated'] as $item) {
                    $record = $records->get($item['id']);
                    if ($record && ! empty($item['data'])) {
                        $record->update($item['data']);
                    }
                }
            }
        }

        if (! empty($data['deleted'])) {
            $deletedIds = array_filter($data['deleted'], fn ($id) => is_numeric($id));
            if (! empty($deletedIds)) {
                $relation->whereIn($primaryKey, $deletedIds)->delete();
            }
        }
    }

    /**
     * Get the next incremental session ID.
     */
    // public function getNextSessionId(): string
    // {
    //     $maxSessionId = PersonalInfoUpdate::query()->max('sessionID');

    //     return (string) (((int) $maxSessionId) + 1);
    // }

    /**
     * Bulk create PDS update change requests.
     *
     * @param  array<int, array<string, mixed>>  $updateRecords
     */
    // public function createUpdateRequests(array $updateRecords): bool
    // {
    //     if (empty($updateRecords)) {
    //         return false;
    //     }

    //     return PersonalInfoUpdate::insert($updateRecords);
    // }
}
