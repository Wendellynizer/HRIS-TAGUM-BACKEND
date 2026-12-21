<?php

namespace App\Services;

use App\Constants\Constants;
use App\Models\DocumentCategory;
use App\Models\DocumentGroup;
use App\Models\EmployeeDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class DocumentService
{
    public function showRoot(string $controlNo)
    {
        if (blank($controlNo)) {
            throw new UnprocessableEntityHttpException('Control No. cannot be empty.');
        }

        return DocumentCategory::query()
            ->where('is_active', true)
            ->with([
                'employeeDocuments' => fn($query) => $query
                    ->select(['id', 'document_category_id', 'file_path', 'mime_type'])
                    ->where('control_no', $controlNo)
                    ->latest()
                    ->limit(4),
            ])
            ->orderByRaw('CASE WHEN key_name = ? THEN 1 ELSE 0 END', ['misc'])
            ->orderBy('name')
            ->get();
    }

    // public function showDocumentsFromCategory(string $controlNo, DocumentCategory $documentCategory)
    // {
    //     return EmployeeDocument::query()
    //         ->where('control_no', $controlNo)
    //         ->where('document_category_id', $documentCategory->id)
    //         ->get();
    // }

    // public function showDocumentDetails(string $id)
    // {
    //     return EmployeeDocument::find($id);
    // }

    public function upload(string $controlNo, array $data)
    {
        if (blank($controlNo)) {
            throw new UnprocessableEntityHttpException('Control No. cannot be empty.');
        }


        $file = $data['file'];
        $document_category_id = $data['document_category_id'];

        $filePath = null;

        try {

            $categoryKeyName = DocumentCategory::whereKey($document_category_id)->valueOrFail('key_name');
            $filePath = $file->store("{$controlNo}/{$categoryKeyName}", Constants::EXTERNAL_DISK_NAME);

            $createdDocument = DB::transaction(function () use ($controlNo, $document_category_id, $file, $filePath) {


                return EmployeeDocument::create([
                    'control_no' => $controlNo,
                    'document_category_id' => $document_category_id,
                    'document_group_id' => null,
                    'title' => $file->getClientOriginalName(),
                    'file_name' => basename($filePath),
                    'file_path' => $filePath,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'created_by' => request()->user()->id,
                    'updated_by' => request()->user()->id,
                ]);
            });
        } catch (\Throwable $e) {
            if ($filePath) Storage::disk(Constants::EXTERNAL_DISK_NAME)->delete($filePath);

            throw $e;
        }

        return $createdDocument;
    }

    public function batchUpload(string $controlNo, array $data)
    {
        if (blank($controlNo)) {
            throw new UnprocessableEntityHttpException('Control No. cannot be empty.');
        }

        $files = $data['files'];
        $document_category_id = $data['document_category_id'];

        $filePaths = [];

        try {
            $categoryKeyName = DocumentCategory::whereKey($document_category_id)->valueOrFail('key_name');

            foreach ($files as $index => $file) {
                $filePaths[$index] = $file->store("{$controlNo}/{$categoryKeyName}", Constants::EXTERNAL_DISK_NAME);
            }

            return DB::transaction(function () use ($controlNo, $document_category_id, $files, $filePaths) {

                $createdDocuments = [];

                foreach ($files as $index => $file) {
                    $filePath = $filePaths[$index];

                    $createdDocuments[] = EmployeeDocument::create([
                        'control_no' => $controlNo,
                        'document_category_id' => $document_category_id,
                        'document_group_id' => null,
                        'title' => $file->getClientOriginalName(),
                        'file_name' => basename($filePath),
                        'file_path' => $filePath,
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                        'created_by' => request()->user()->id,
                        'updated_by' => request()->user()->id,
                    ]);
                }

                return $createdDocuments;
            });
        } catch (\Throwable $e) {
            if ($filePaths !== []) {
                Storage::disk(Constants::EXTERNAL_DISK_NAME)->delete($filePaths);
            }

            throw $e;
        }
    }

    public function delete(EmployeeDocument $document)
    {
        $filePath = $document->file_path;

        DB::transaction(function () use ($document) {
            $document->delete();
        });


        if ($filePath) {
            Storage::disk(Constants::EXTERNAL_DISK_NAME)->delete($filePath);
        }
    }

    public function batchDelete(array $documentIds)
    {
        $documents = EmployeeDocument::whereIn('id', $documentIds)
            ->get(['id', 'file_path']);

        $filePaths = $documents->pluck('file_path')->filter()->values()->all();

        $deletedCount = DB::transaction(function () use ($documents) {
            return EmployeeDocument::whereIn('id', $documents->pluck('id'))->delete();
        });


        if ($filePaths) {
            Storage::disk(Constants::EXTERNAL_DISK_NAME)->delete($filePaths);
        }

        return $deletedCount;
    }

    public function moveToCategory(array $documentIds, int $documentCategoryId)
    {
        $category = DocumentCategory::whereKey($documentCategoryId)
            ->where('is_active', true)
            ->firstOrFail();

        $documents = EmployeeDocument::whereIn('id', $documentIds)->get();
        $disk = Storage::disk(Constants::EXTERNAL_DISK_NAME);
        $userId = request()->user()->id;
        $movedFiles = [];

        try {
            $pendingUpdates = [];

            foreach ($documents as $document) {
                $updates = [
                    'document_category_id' => $category->id,
                    'updated_by' => $userId,
                ];

                $oldPath = $document->file_path;
                if ($oldPath) {
                    $fileName = $document->file_name ?: basename($oldPath);
                    $newPath = "{$document->control_no}/{$category->key_name}/{$fileName}";

                    if ($oldPath !== $newPath && $disk->exists($oldPath)) {
                        $disk->move($oldPath, $newPath);
                        $movedFiles[] = ['from' => $oldPath, 'to' => $newPath];
                        $updates['file_path'] = $newPath;
                    }
                }

                $pendingUpdates[$document->id] = $updates;
            }

            DB::transaction(function () use ($documents, $pendingUpdates) {
                foreach ($documents as $document) {
                    $document->update($pendingUpdates[$document->id]);
                }
            });
        } catch (\Throwable $e) {
            foreach ($movedFiles as $moved) {
                if ($disk->exists($moved['to'])) {
                    $disk->move($moved['to'], $moved['from']);
                }
            }

            throw $e;
        }

        return EmployeeDocument::whereIn('id', $documentIds)->get();
    }

    public function moveToGroup(array $documentIds, ?int $documentGroupId)
    {
        $userId = request()->user()->id;

        if ($documentGroupId === null) {
            EmployeeDocument::whereIn('id', $documentIds)->update([
                'document_group_id' => null,
                'updated_by' => $userId,
            ]);

            return EmployeeDocument::whereIn('id', $documentIds)->get();
        }

        $group = DocumentGroup::findOrFail($documentGroupId);

        EmployeeDocument::whereIn('id', $documentIds)
            ->where('control_no', $group->employee_control_no)
            ->update([
                'document_group_id' => $group->id,
                'updated_by' => $userId,
            ]);

        return EmployeeDocument::whereIn('id', $documentIds)
            ->where('control_no', $group->employee_control_no)
            ->get();
    }
}
