<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Models\SignatoryBudget;
use Illuminate\Http\Request;

class SignatoryBudgetController extends Controller
{
    /**
     * signatory-budgets.show
     */
    public function show()
    {
        $signatory_budget = SignatoryBudget::firstOrFail();

        return response()->json([
            'fullname' => $signatory_budget->FName,
            'position' => $signatory_budget->Position,
        ]);
    }

    /**
     * signatory-budgets.update
     */
    public function update(Request $request)
    {
        $signatory_budget = SignatoryBudget::firstOrFail();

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

        $signatory_budget->update($updateData);

        return response()->json([
            'fullname' => $signatory_budget->FName,
            'position' => $signatory_budget->Position,
        ]);
    }
}
