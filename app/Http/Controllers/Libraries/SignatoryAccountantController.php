<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Models\SignatoryAccountant;
use Illuminate\Http\Request;

class SignatoryAccountantController extends Controller
{
    /**
     * signatory-accountants.show
     */
    public function show()
    {
        $signatory_accountant = SignatoryAccountant::firstOrFail();

        return response()->json([
            'fullname' => $signatory_accountant->FName,
            'position' => $signatory_accountant->Position,
        ]);
    }

    /**
     * signatory-accountants.update
     */
    public function update(Request $request)
    {
        $signatory_accountant = SignatoryAccountant::firstOrFail();

        $validated = $request->validate([
            'fullname' => ['sometimes', 'string', 'max:255'],
            'position' => ['sometimes', 'string', 'max:255'],
        ]);

        $updateData = [];
        if (array_key_exists('fullname', $validated)) {
            $updateData['FName'] = $validated['fullname'];
        }
        if (array_key_exists('position', $validated)) {
            $updateData['Position'] = $validated['position'];
        }

        $signatory_accountant->update($updateData);

        return response()->json([
            'fullname' => $signatory_accountant->FName,
            'position' => $signatory_accountant->Position,
        ]);
    }
}
