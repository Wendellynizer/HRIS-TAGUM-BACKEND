<?php

namespace App\Http\Controllers\PDS;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Models\PersonalInfo;
use Illuminate\Http\Request;

class PDSController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $personalInfo = PersonalInfo::query()
            ->select([
                'PMID as id',
                'ControlNo as control_no',
                'Surname as surname',
                'Firstname as firstname',
                'Middlename as middlename',
            ])
            ->orderBy('Surname', 'asc')
            ->paginate(Constants::RECORDS_PER_PAGE);

        return response()->json($personalInfo);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
