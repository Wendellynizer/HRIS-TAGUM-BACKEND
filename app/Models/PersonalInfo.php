<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PersonalInfo extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'xPersonal';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'Surname',
        'Firstname',
        'MIddlename',
        'Sex',
        'CivilStatus',
        'MaidenName',
        'SpouseName',
        'Occupation',
        'TINNo',
        'GSISNo',
        'PAGIBIGNo',
        'SSSNo',
        'PHEALTHNo',
        'Citizenship',
        'Religion',
        'BirthDate',
        'BirthPlace',
        'Heights',
        'Weights',
        'BloodType',
        'Address',
        'TelNo',
        'FatherName',
        'FatherBirth',
        'MotherName',
        'MotherBirth',
        'Skills',
        'Qualifications',
        'Q1',
        'R11',
        'Q11',
        'R1',
        'Q2',
        'Q22',
        'R2',
        'Q3',
        'R3',
        'Q4',
        'R4',
        'Q5',
        'R5',
        'Q6',
        'R6',
        'Q7',
        'R7',
        'Tax',
        'IssuedAt',
        'IssuedOn',
        'DateAccom',
        'Pics',
    ];

    protected function casts(): array
    {
        return [
            'BirthDate' => 'date:Y-m-d',
            'IssuedOn' => 'datetime',
            'DateAccom' => 'datetime',
            'Weights' => 'decimal:2',
            'Heights' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('PDS')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->getFullName() ?: $this->ControlNo;

                if ($eventName === 'created') {
                    return "User '{$actor}' created new PDS for '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    $dirtyKeys = array_keys($this->getDirty());
                    $fields = ! empty($dirtyKeys) ? implode(', ', $dirtyKeys) : 'details';

                    return "User '{$actor}' updated {$fields} of '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} PDS of '{$subject}'.";
            });
    }

    public function getFullName(): string
    {
        return trim("{$this->Firstname} {$this->Surname}");
    }

    public function getName1Attribute(): string
    {
        $surname = trim((string) ($this->Surname ?? ''));
        $firstname = trim((string) ($this->Firstname ?? ''));
        $middlename = trim((string) ($this->MIddlename ?? ''));

        $lastFirst = trim("{$surname}, {$firstname}", " ,\t\n\r\0\x0B");

        return $middlename !== '' ? "{$lastFirst} {$middlename}" : $lastFirst;
    }

    public function getName2Attribute(): string
    {
        $surname = trim((string) ($this->Surname ?? ''));
        $firstname = trim((string) ($this->Firstname ?? ''));
        $middlename = trim((string) ($this->MIddlename ?? ''));

        $firstMiddle = $middlename !== '' ? "{$firstname} {$middlename}" : $firstname;

        return trim("{$firstMiddle} {$surname}");
    }

    public function getName3Attribute(): string
    {
        $surname = trim((string) ($this->Surname ?? ''));
        $firstname = trim((string) ($this->Firstname ?? ''));
        $middlename = trim((string) ($this->MIddlename ?? ''));

        $lastFirst = trim("{$surname}, {$firstname}", " ,\t\n\r\0\x0B");
        $mi = $middlename !== '' ? ' ' . mb_substr($middlename, 0, 1) . '.' : '';

        return trim("{$lastFirst}{$mi}");
    }

    public function getName4Attribute(): string
    {
        $surname = trim((string) ($this->Surname ?? ''));
        $firstname = trim((string) ($this->Firstname ?? ''));
        $middlename = trim((string) ($this->MIddlename ?? ''));

        $mi = $middlename !== '' ? ' ' . mb_substr($middlename, 0, 1) . '.' : '';

        return trim("{$firstname}{$mi} {$surname}");
    }

    public function personalInfoAdditional(): HasOne
    {
        return $this->hasOne(PersonalInfoAdditional::class, 'ControlNo', 'ControlNo');
    }

    public function personalDiversity(): HasOne
    {
        return $this->hasOne(PersonalDiversity::class, 'controlno', 'ControlNo');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Children::class, 'ControlNo', 'ControlNo');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(EmployeeEducation::class, 'ControlNo', 'ControlNo');
    }

    public function civilServices(): HasMany
    {
        return $this->hasMany(EmployeeCivilService::class, 'ControlNo', 'ControlNo');
    }

    public function workExperiences(): HasMany
    {
        return $this->hasMany(WorkExperience::class, 'CONTROLNO', 'ControlNo');
    }

    public function ngos(): HasMany
    {
        return $this->hasMany(NGO::class, 'CONTROLNO', 'ControlNo');
    }

    public function organizations(): HasMany
    {
        return $this->hasMany(Organization::class, 'ControlNo', 'ControlNo');
    }

    public function trainings(): HasMany
    {
        return $this->hasMany(Training::class, 'ControlNo', 'ControlNo');
    }

    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class, 'ControlNo', 'ControlNo');
    }

    public function nonAcademics(): HasMany
    {
        return $this->hasMany(NonAcademic::class, 'ControlNo', 'ControlNo');
    }

    public function references(): HasMany
    {
        return $this->hasMany(Reference::class, 'ControlNo', 'ControlNo');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'ControlNo', 'ControlNo');
    }


    public function latestService(): HasOne
    {
        return $this->hasOne(Service::class, 'ControlNo', 'ControlNo')->ofMany('FromDate', 'max');
    }

    public function serviceChangeRequests(): HasMany
    {
        return $this->hasMany(ServiceChangeRequest::class, 'control_no', 'ControlNo');
    }

    public function remarks(): HasMany
    {
        return $this->hasMany(Remark::class, 'Controlno', 'ControlNo');
    }

    public function pwd(): HasOne
    {
        return $this->hasOne(PWD::class, 'Controlno', 'ControlNo');
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        $search = trim((string) $search);

        if ($search === '') {
            return $query;
        }

        $terms = array_filter(
            array_map(
                fn($term) => trim($term, ",. \t\n\r\0\x0B"),
                preg_split('/[\s,]+/', $search) ?: []
            )
        );

        return $query->where(function (Builder $builder) use ($terms) {
            foreach ($terms as $term) {
                $builder->where(function (Builder $t) use ($term) {
                    $t->where('ControlNo', 'like', "{$term}%")
                        ->orWhere('Surname', 'like', "{$term}%")
                        ->orWhere('Firstname', 'like', "{$term}%")
                        ->orWhere('MIddlename', 'like', "{$term}%");
                });
            }
        });
    }

    public function scopeControlNo(Builder $query, ?string $controlNo): Builder
    {
        $controlNo = trim((string) $controlNo);

        if ($controlNo === '') {
            return $query;
        }

        return $query->where('ControlNo', 'like', "{$controlNo}%");
    }

    public function scopeSurname(Builder $query, ?string $surname): Builder
    {
        $surname = trim((string) $surname);

        if ($surname === '') {
            return $query;
        }

        return $query->where('Surname', 'like', "{$surname}%");
    }

    public function scopeFirstname(Builder $query, ?string $firstname): Builder
    {
        $firstname = trim((string) $firstname);

        if ($firstname === '') {
            return $query;
        }

        return $query->where('Firstname', 'like', "{$firstname}%");
    }

    /**
     * @param  array{search?: ?string, control_no?: ?string, surname?: ?string, firstname?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, fn(Builder $q, $search) => $q->search($search))
            ->when($filters['control_no'] ?? null, fn(Builder $q, $controlNo) => $q->controlNo($controlNo))
            ->when($filters['surname'] ?? null, fn(Builder $q, $surname) => $q->surname($surname))
            ->when($filters['firstname'] ?? null, fn(Builder $q, $firstname) => $q->firstname($firstname));
    }
}
