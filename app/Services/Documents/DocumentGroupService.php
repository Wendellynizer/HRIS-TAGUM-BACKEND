<?php

namespace App\Services\Documents;

use App\Constants\Constants;
use App\Models\DocumentGroup;
use App\Models\EmployeeDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DocumentGroupService
{

    public function createDocumentGroup(string $controlNo, array $data)
    {
        return DocumentGroup::create([
            'name' => $data['name'],
            'employee_control_no' => $controlNo,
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

    public function groupDocuments(DocumentGroup $documentGroup, array $data)
    {
        EmployeeDocument::whereIn('id', $data['document_ids'])
            ->where('control_no', $documentGroup->employee_control_no)
            ->update([
                'document_group_id' => $documentGroup->id,
                'updated_by' => request()->user()->id
            ]);

        return EmployeeDocument::whereIn('id', $data['document_ids'])
            ->where('control_no', $documentGroup->employee_control_no)
            ->get();
    }

    public function ungroupDocuments(DocumentGroup $documentGroup, array $data)
    {
        $detachedIds = EmployeeDocument::whereIn('id', $data['document_ids'])
            ->where('document_group_id', $documentGroup->id)
            ->where('control_no', $documentGroup->employee_control_no)
            ->pluck('id');

        if ($detachedIds->isEmpty()) {
            return collect();
        }

        EmployeeDocument::whereIn('id', $detachedIds)
            ->update([
                'document_group_id' => null,
                'updated_by' => request()->user()->id
            ]);

        return EmployeeDocument::whereIn('id', $detachedIds)->get();
    }
}
