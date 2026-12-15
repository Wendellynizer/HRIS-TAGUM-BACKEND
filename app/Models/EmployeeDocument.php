<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tblEmployeeDocument';

    protected $fillable = [
        'control_no',
        'document_category_id',
        'document_group_id',
        'title',
        'file_name',
        'file_path',
        'mime_type',
        'file_size',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(PersonalInfo::class, 'ControlNo', 'ControlNo');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'document_category_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(DocumentGroup::class, 'document_group_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(HrisUser::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(HrisUser::class, 'updated_by');
    }
}
