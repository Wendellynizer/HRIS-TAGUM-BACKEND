<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersonalInfoAdditional extends Model
{
    protected $table = 'xPersonalAddt';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'EmailAdd',
        'CellphoneNo',
        'SpouseFirstname',
        'SpouseMiddlename',
        'SpouseEmployer',
        'SpouseEmpAddress',
        'SpouseEmpTel',
        'FatherFirstname',
        'FatherMiddlename',
        'MotherFirstname',
        'MotherMiddlename',
        'IP',
        'IPR',
        'PWD',
        'PWDR',
        'SoloP',
        'SoloPR',
        'Rhouse',
        'Rstreet',
        'Rsubdivision',
        'Rbarangay',
        'Rcity',
        'Rprovince',
        'Rregion',
        'Rzip',
        'Pregion',
        'Phouse',
        'Pstreet',
        'Psubdivision',
        'Pbarangay',
        'Pcity',
        'Pprovince',
        'Pzip',
        'local',
        'localdetails',
        'country',
        'countrydetails',
        'datefiled',
        'gender',
        'citizenshipStatus',
        'birthcountry',
    ];
}
