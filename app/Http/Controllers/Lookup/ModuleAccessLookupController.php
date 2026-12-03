<?php

namespace App\Http\Controllers\Lookup;

use App\Enums\PermissionCategory;
use App\Http\Controllers\Controller;
use App\Models\ModuleAccess;

class ModuleAccessLookupController extends Controller
{
    public function moduleAccesses()
    {
        $modules = ModuleAccess::whereIn(
            'mkey',
            [
                'employeesPDS',
                'employeePDSApproval',
                'employeesprofile',
                'servicerecords',

                'libraryoffice',
                'librarydivision',
                'librarysection',
                'libraryunit',
                'librarystatus',
                'librarybranch',
                'libraryeligibility',
                'libraryidcategory',
                'librarysalary',
                'salaryschedule',
                'librarydesignation',
                'signatorymayor',
                'signatorybudget',
                'signatoryregularappointment',
                'signatoryacctg',
                // 'dateJO'

                // 'usersetup',
                'useraccess',
                'logs',

                'dashTotalActive',
                'dashElectiveActive',
                'dashAppointedActive',
                'dashCoterminousActive',
                'dashPermanentActive',
                'dashCasualActive',
                'dashJobOrderActive',
                'dashHonorariumActive',

                'dashAnnouncement',
                'dashDemographic',
                'dashGender',
                'dashContractMonitoring',
                'dashContractExpiring',
                'dashRetiring',
                'dashSenior',
            ]
        )->orderBy('ordr')->get();

        $grouped = [
            'admin' => [],
            'payroll' => [],
            'settings' => [],
            'reports' => [],
            'libraries' => [],
            'dashboard' => [],
        ];

        foreach ($modules as $module) {
            $category = PermissionCategory::tryFrom($module->mparent);
            if (! $category) {
                continue;
            }

            $item = $module->toArray();
            $item['module_name'] = $category->prefix() . $module->mtext;

            $grouped[$category->group()][] = $item;
        }

        return response()->json($grouped);
    }
}
