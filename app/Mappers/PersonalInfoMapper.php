<?php

namespace App\Mappers;

use App\Constants\PersonalInfoFieldMap;

class PersonalInfoMapper
{
    /**
     * Map scalar personal info fields for store or update.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function mapPersonalInfo(array $data, ?string $controlNo = null): array
    {
        $mapped = $this->mapFields($data, PersonalInfoFieldMap::PERSONAL_INFO_MAP);

        if ($controlNo !== null) {
            $mapped['ControlNo'] = $controlNo;
        }

        return $mapped;
    }

    /**
     * Map related data for store.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function mapRelatedData(array $data): array
    {
        $mapped = [
            'personal_addt' => ! empty($data['personal_addt'])
                ? $this->mapFields($data['personal_addt'], PersonalInfoFieldMap::PERSONAL_ADDT_MAP)
                : [],
            'pwd' => ! empty($data['pwd']) && is_array($data['pwd'])
                ? $this->mapFields($data['pwd'], PersonalInfoFieldMap::PWD_MAP)
                : [],
        ];

        foreach (PersonalInfoFieldMap::HAS_MANY_MAP as $relationKey => $config) {
            $items = $data[$this->resolveHasManyKey($relationKey, $data)] ?? null;

            $mapped[$relationKey] = ! empty($items) && is_array($items)
                ? $this->mapList($items, $config['fields'])
                : [];
        }

        return $mapped;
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

        if (is_array($data['personal_addt'] ?? null)) {
            $result['personal_addt'] = $this->mapFields($data['personal_addt'], PersonalInfoFieldMap::PERSONAL_ADDT_MAP);
        }

        if (array_key_exists('pwd', $data)) {
            $result['pwd'] = ! empty($data['pwd']) && is_array($data['pwd'])
                ? $this->mapFields($data['pwd'], PersonalInfoFieldMap::PWD_MAP)
                : null;
        }

        foreach (PersonalInfoFieldMap::HAS_MANY_MAP as $relationKey => $config) {
            $inputKey = $this->resolveHasManyKey($relationKey, $data);

            if (is_array($data[$inputKey] ?? null)) {
                $result[$relationKey] = $this->mapHasManyForUpdate($data[$inputKey], $config['pk'], $config['fields']);
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveHasManyKey(string $relationKey, array $data): string
    {
        if ($relationKey === 'skills' && is_array($data['skills_list'] ?? null)) {
            return 'skills_list';
        }

        return $relationKey;
    }

    /**
     * Map input keys to database column names, skipping nested arrays.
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
     * Map a list of associative arrays.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, string>  $fieldMap
     * @return array<int, array<string, mixed>>
     */
    private function mapList(array $items, array $fieldMap): array
    {
        return array_map(
            fn(array $item): array => $this->mapFields($item, $fieldMap),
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
        $updated = ! empty($data['updated'])
            ? array_values(array_filter(array_map(
                function (array $item) use ($pkKey, $fieldMap): ?array {
                    $id = $item[$pkKey] ?? null;
                    $mappedData = $id ? $this->mapFields($item, $fieldMap) : [];

                    return $mappedData ? ['id' => $id, 'data' => $mappedData] : null;
                },
                $data['updated']
            )))
            : [];

        return [
            'created' => ! empty($data['created']) ? $this->mapList($data['created'], $fieldMap) : [],
            'updated' => $updated,
            'deleted' => $data['deleted'] ?? [],
        ];
    }
}
