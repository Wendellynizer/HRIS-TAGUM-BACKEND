<?php

namespace App\Mappers;

use App\Constants\PersonalInfoFieldMap;

class PersonalInfoMapper
{
    /**
     * Map scalar personal info fields for store.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function mapPersonalInfo(array $data, string $controlNo): array
    {
        $mapped = $this->mapFields($data, PersonalInfoFieldMap::PERSONAL_INFO_MAP);
        $mapped['ControlNo'] = $controlNo;

        return $mapped;
    }

    /**
     * Map scalar personal info fields for update (ignores null values to prevent overwriting existing data).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function mapPersonalInfoForUpdate(array $data): array
    {
        return $this->mapFieldsForUpdate($data, PersonalInfoFieldMap::PERSONAL_INFO_MAP);
    }

    /**
     * Map related data for store.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function mapRelatedData(array $data): array
    {
        $hasMany = PersonalInfoFieldMap::HAS_MANY_MAP;

        return [
            'personal_addt' => ! empty($data['personal_addt'])
                ? $this->mapFields($data['personal_addt'], PersonalInfoFieldMap::PERSONAL_ADDT_MAP)
                : [],
            'pwd' => ! empty($data['pwd']) && is_array($data['pwd'])
                ? $this->mapFields($data['pwd'], PersonalInfoFieldMap::PWD_MAP)
                : [],

            'children' => ! empty($data['children'])
                ? $this->mapList($data['children'], $hasMany['children']['fields'])
                : [],
            'civil_service' => ! empty($data['civil_service'])
                ? $this->mapList($data['civil_service'], $hasMany['civil_service']['fields'])
                : [],
            'education' => ! empty($data['education'])
                ? $this->mapList($data['education'], $hasMany['education']['fields'])
                : [],
            'experience' => ! empty($data['experience'])
                ? $this->mapList($data['experience'], $hasMany['experience']['fields'])
                : [],
            'ngo' => ! empty($data['ngo'])
                ? $this->mapList($data['ngo'], $hasMany['ngo']['fields'])
                : [],
            'non_academic' => ! empty($data['non_academic'])
                ? $this->mapList($data['non_academic'], $hasMany['non_academic']['fields'])
                : [],
            'organization' => ! empty($data['organization'])
                ? $this->mapList($data['organization'], $hasMany['organization']['fields'])
                : [],
            'references' => ! empty($data['references'])
                ? $this->mapList($data['references'], $hasMany['references']['fields'])
                : [],
            'skills' => (! empty($data['skills_list']) && is_array($data['skills_list']))
                ? $this->mapList($data['skills_list'], $hasMany['skills']['fields'])
                : (! empty($data['skills']) && is_array($data['skills']) ? $this->mapList($data['skills'], $hasMany['skills']['fields']) : []),
            'trainings' => ! empty($data['trainings'])
                ? $this->mapList($data['trainings'], $hasMany['trainings']['fields'])
                : [],
        ];
    }

    /**
     * Map all related data for update (HasOne and HasMany).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function mapRelatedDataForUpdate(array $data): array
    {
        $result = [];

        if (array_key_exists('personal_addt', $data) && is_array($data['personal_addt'])) {
            $result['personal_addt'] = $this->mapFieldsForUpdate($data['personal_addt'], PersonalInfoFieldMap::PERSONAL_ADDT_MAP);
        }

        if (array_key_exists('pwd', $data)) {
            $result['pwd'] = is_array($data['pwd']) && ! empty($data['pwd'])
                ? $this->mapFieldsForUpdate($data['pwd'], PersonalInfoFieldMap::PWD_MAP)
                : null;
        }

        foreach (PersonalInfoFieldMap::HAS_MANY_MAP as $relationKey => $config) {
            $inputKey = $relationKey === 'skills' && array_key_exists('skills_list', $data) ? 'skills_list' : $relationKey;

            if (array_key_exists($inputKey, $data) && is_array($data[$inputKey])) {
                $result[$relationKey] = $this->mapHasManyForUpdate($data[$inputKey], $config['pk'], $config['fields']);
            }
        }

        return $result;
    }

    /**
     * Map input keys to database column names for store.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $fieldMap
     * @return array<string, mixed>
     */
    private function mapFields(array $data, array $fieldMap): array
    {
        $mapped = [];
        foreach ($fieldMap as $requestKey => $dbColumn) {
            if (array_key_exists($requestKey, $data) && ! is_array($data[$requestKey])) {
                $mapped[$dbColumn] = $data[$requestKey];
            }
        }

        return $mapped;
    }

    /**
     * Map input keys to database column names for update (ignores nested arrays).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $fieldMap
     * @return array<string, mixed>
     */
    private function mapFieldsForUpdate(array $data, array $fieldMap): array
    {
        return $this->mapFields($data, $fieldMap);
    }

    /**
     * Map a list of ass    iative arrays for store.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, string>  $fieldMap
     * @return array<int, array<string, mixed>>
     */
    private function mapList(array $items, array $fieldMap): array
    {
        return array_map(
            fn (array $item): array => $this->mapFields($item, $fieldMap),
            $items
        );
    }

    /**
     * Map HasMany update structure ({created: [], updated: [], deleted: []}).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $fieldMap
     * @return array{created: array<int, array<string, mixed>>, updated: array<int, array{id: string|int, data: array<string, mixed>}>, deleted: array<int, string|int>}
     */
    private function mapHasManyForUpdate(array $data, string $pkKey, array $fieldMap): array
    {
        $result = [
            'created' => [],
            'updated' => [],
            'deleted' => $data['deleted'] ?? [],
        ];

        if (! empty($data['created'])) {
            $result['created'] = array_map(
                fn (array $item): array => $this->mapFields($item, $fieldMap),
                $data['created']
            );
        }

        if (! empty($data['updated'])) {
            $result['updated'] = array_values(array_filter(array_map(
                function (array $item) use ($pkKey, $fieldMap): ?array {
                    $id = $item[$pkKey] ?? $item['pmid'] ?? $item['id'] ?? null;
                    if (! $id) {
                        return null;
                    }

                    $mappedData = $this->mapFieldsForUpdate($item, $fieldMap);
                    if (empty($mappedData)) {
                        return null;
                    }

                    return [
                        'id' => $id,
                        'data' => $mappedData,
                    ];
                },
                $data['updated']
            )));
        }

        return $result;
    }
}
