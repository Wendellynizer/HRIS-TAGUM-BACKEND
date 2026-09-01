<?php

namespace App\Repositories;

use App\Constants\PersonalInfoFieldMap;
use App\Models\PersonalInfo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonalInfoRepository
{
    /**
     * @var array<string, array{relation: string, primaryKey: string}>
     */
    public function create(
        array $personalData,
        array $relatedData = []
    ): PersonalInfo {

        $personalInfo = PersonalInfo::create($personalData);

        // ! TODO: all are required (review later)
        if (! empty($relatedData['personal_addt'])) {
            $personalInfo->personalInfoAdditional()->create($relatedData['personal_addt']);
        }

        if (! empty($relatedData['pwd'])) {
            $personalInfo->pwd()->create($relatedData['pwd']);
        }

        foreach (PersonalInfoFieldMap::HAS_MANY_MAP as $key => $config) {
            if (! empty($relatedData[$key])) {
                $personalInfo->{$config['relation']}()->createMany($relatedData[$key]);
            }
        }

        return $personalInfo->fresh([
            'personalInfoAdditional',
            'pwd',
            'children',
            'educations',
            'civilServices',
            'workExperiences',
            'ngos',
            'nonAcademics',
            'organizations',
            'trainings',
            'skills',
            'references',
        ]);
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
            $personalInfo->personalInfoAdditional()->updateOrCreate(
                ['ControlNo' => $personalInfo->ControlNo],
                $relatedData['personal_addt']
            );
        }

        $isPwdNo = isset($relatedData['personal_addt']['PWD'])
            && strtoupper((string) $relatedData['personal_addt']['PWD']) === 'NO';

        if ($isPwdNo || (array_key_exists('pwd', $relatedData) && empty($relatedData['pwd']))) {
            $personalInfo->pwd()->delete();
        } elseif (! empty($relatedData['pwd'])) {
            $personalInfo->pwd()->updateOrCreate(
                ['Controlno' => $personalInfo->ControlNo],
                $relatedData['pwd']
            );
        }

        // if (! empty($relatedData['personal_addt'])) {
        //     $personalInfo->personalInfoAdditional()->update($relatedData['personal_addt']);
        // }

        foreach (PersonalInfoFieldMap::HAS_MANY_MAP as $key => $config) {
            if (! empty($relatedData[$key])) {
                $this->syncHasMany(
                    $personalInfo->{$config['relation']}(),
                    $relatedData[$key],
                    $config['pk_in_db'],
                    $key
                );
            }
        }

        return $personalInfo->fresh([
            'personalInfoAdditional',
            'pwd',
            'children',
            'educations',
            'civilServices',
            'workExperiences',
            'ngos',
            'nonAcademics',
            'organizations',
            'trainings',
            'skills',
            'references',
        ]);
    }

    /**
     * Delete personal info record and all related relations.
     */
    public function delete(PersonalInfo $personalInfo): bool
    {
        // ! must be handled in formrequest or policy (authorization)
        // if (blank($personalInfo->ControlNo)) {
        //     abort(422, 'Cannot delete PersonalInfo with missing or empty ControlNo.');
        // }

        $personalInfo->personalInfoAdditional()->delete();
        $personalInfo->pwd()->delete();

        foreach (PersonalInfoFieldMap::HAS_MANY_MAP as $config) {
            $personalInfo->{$config['relation']}()->delete();
        }

        return (bool) $personalInfo->delete();
    }

    public function updatePhoto(PersonalInfo $personalInfo, ?string $photo_path): bool
    {
        return (bool) $personalInfo->update(['Pics' => $photo_path]);
    }

    /**
     * Sync HasMany relation: create new rows, update existing, delete removed.
     *
     * @param  HasMany<Model, PersonalInfo>  $relation
     * @param  array{created?: array<int, array<string, mixed>>, updated?: array<int, array{id: string|int, data: array<string, mixed>}>, deleted?: array<int, string|int>}  $data
     */
    private function syncHasMany(HasMany $relation, array $data, string $primaryKey, string $relationName): void
    {
        $this->createRelated(clone $relation, $data['created'] ?? []);
        $this->updateRelated(clone $relation, $data['updated'] ?? [], $primaryKey, $relationName);
        $this->deleteRelated(clone $relation, $data['deleted'] ?? [], $primaryKey, $relationName);
    }

    /**
     * @param  HasMany<Model, PersonalInfo>  $relation
     * @param  array<int, array<string, mixed>>  $items
     */
    private function createRelated(HasMany $relation, array $items): void
    {
        if (empty($items)) {
            return;
        }

        $relation->createMany($items);
    }

    /**
     * @param  HasMany<Model, PersonalInfo>  $relation
     * @param  array<int, array{id: string|int, data: array<string, mixed>}>  $items
     */
    private function updateRelated(HasMany $relation, array $items, string $primaryKey, string $relationName): void
    {
        if (empty($items)) {
            return;
        }

        $ids = $this->extractValidIds($items, 'id', $relationName, 'update');

        $records = $relation->whereIn($primaryKey, $ids)->get()->keyBy($primaryKey);

        $this->assertOwnsAll($records->count(), count($ids), $relationName, 'update');

        foreach ($items as $item) {
            $record = $records->get($item['id']);

            if ($record && ! empty($item['data'])) {
                $record->update($item['data']);
            }
        }
    }

    /**
     * @param  HasMany<Model, PersonalInfo>  $relation
     * @param  array<int, string|int>  $ids
     */
    private function deleteRelated(HasMany $relation, array $ids, string $primaryKey, string $relationName): void
    {
        if (empty($ids)) {
            return;
        }

        $validIds = $this->extractValidIds($ids, null, $relationName, 'delete');

        $relation->whereIn($primaryKey, $validIds)->delete();

        //  $deletedCount = $relation->whereIn($primaryKey, $validIds)->delete();
        // $this->assertOwnsAll($deletedCount, count($validIds), $relationName, 'delete');
    }

    /**
     * Pull numeric ids out of a flat list or a list of {id, data} items, deduped.
     * Throws instead of silently dropping bad/missing ids.
     *
     * @param  array<int, mixed>  $items
     * @return array<int, int|string>
     */
    private function extractValidIds(array $items, ?string $idKey, string $relationName, string $action): array
    {
        $raw = $idKey === null
            ? $items
            : array_column($items, $idKey);

        foreach ($raw as $id) {
            if (! is_numeric($id)) {
                abort(422, "Invalid or missing id in {$relationName} {$action} payload.");
            }
        }

        return array_values(array_unique($raw));
    }

    private function assertOwnsAll(int $actual, int $expected, string $relationName, string $action): void
    {
        if ($actual !== $expected) {
            abort(403, "One or more {$relationName} records to {$action} do not belong to this profile.");
        }
    }
}
