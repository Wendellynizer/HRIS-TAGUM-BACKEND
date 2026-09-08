<?php

namespace App\Repositories;

use App\Models\Service;

class ServiceRecordRepository
{
    public function create(array $data): Service
    {
        $serviceRecord = Service::create($data);

        return $serviceRecord->fresh();
    }

    public function update(Service $service, array $newData): Service
    {
        $service->update($newData);

        return $service->fresh();
    }

    public function delete(Service $service): bool
    {
        return (bool) $service->delete();
    }

    public function findOrFail(int|string $id): Service
    {
        return Service::findOrFail($id);
    }

    public function find(int|string $id): ?Service
    {
        return Service::find($id);
    }
}
