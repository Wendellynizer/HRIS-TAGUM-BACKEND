<?php

namespace App\Services\Documents;

use App\Constants\Constants;
use App\Models\DocumentGroup;
use App\Models\EmployeeDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DocumentGroupService
{

    public function createDocumentGroup(array $data)
    {
        return DocumentGroup::create([
            'name' => $data['name'],
            'created_by' => request()->user()->id,
            'updated_by' => request()->user()->id,
        ]);
    }

    public function deleteDocumentGroup(DocumentGroup $documentGroup)
    {
        $filePaths = DB::transaction(function () use ($documentGroup) {
            $filePaths = EmployeeDocument::where('document_group_id', $documentGroup->id)
                ->pluck('file_path')
                ->filter()
                ->values()
                ->all();

            EmployeeDocument::where('document_group_id', $documentGroup->id)->delete();
            $documentGroup->delete();

            return $filePaths;
        });

        if ($filePaths) {
            Storage::disk(Constants::EXTERNAL_DISK_NAME)->delete($filePaths);
        }
    }
}
