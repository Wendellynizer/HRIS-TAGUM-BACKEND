<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentGroup extends Model
{
    use HasFactory;

    protected $table = 'tblDocumentGroup';

    protected $fillable = [
        'name',
        'employee_control_no',
        'created_by',
        'updated_by',
    ];

    public function employeeDocuments(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class, 'document_group_id');
    }
}
