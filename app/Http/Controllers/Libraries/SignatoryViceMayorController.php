<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Models\SignatoryViceMayor;
use Illuminate\Http\Request;

class SignatoryViceMayorController extends Controller
{
    /**
     * signatory-vice-mayors.show
     */
    public function show()
    {
        $signatory_vice_mayor = SignatoryViceMayor::firstOrFail();

        return response()->json([
            'fullname' => $signatory_vice_mayor->FName,
            'position' => $signatory_vice_mayor->Position,
            'signature' => $signatory_vice_mayor->Signature ? base64_encode($signatory_vice_mayor->Signature) : null,
        ]);
    }

    /**
     * signatory-vice-mayors.update
     */
    public function update(Request $request)
    {
        $signatory_vice_mayor = SignatoryViceMayor::firstOrFail();

        $validated = $request->validate([
            'fullname' => ['sometimes', 'string', 'max:255'],
            'position' => ['sometimes', 'string', 'max:255'],
            'signature' => ['sometimes', 'string'],
        ]);

        $updateData = [];
        if (array_key_exists('fullname', $validated)) {
            $updateData['FName'] = $validated['fullname'];
        }
        if (array_key_exists('position', $validated)) {
            $updateData['Position'] = $validated['position'];
        }
        if (array_key_exists('signature', $validated)) {
            $updateData['Signature'] = $validated['signature'];
        }

        $signatory_vice_mayor->update($updateData);

        return response()->json([
            'fullname' => $signatory_vice_mayor->FName,
            'position' => $signatory_vice_mayor->Position,
            'signature' => $signatory_vice_mayor->Signature ? base64_encode($signatory_vice_mayor->Signature) : null,
        ]);
    }
}
