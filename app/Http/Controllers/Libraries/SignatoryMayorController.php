<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Models\SignatoryMayor;
use Illuminate\Http\Request;

class SignatoryMayorController extends Controller
{
    /**
     * signatory-mayors.show
     */
    public function show()
    {
        $signatory_mayor = SignatoryMayor::firstOrFail();

        return response()->json([
            'fullname' => $signatory_mayor->FName,
            'position' => $signatory_mayor->Position,
            'signature' => $signatory_mayor->Signature ? base64_encode($signatory_mayor->Signature) : null,
        ]);
    }

    /**
     * signatory-mayors.update
     */
    public function update(Request $request)
    {
        $signatory_mayor = SignatoryMayor::firstOrFail();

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

        $signatory_mayor->update($updateData);

        return response()->json([
            'fullname' => $signatory_mayor->FName,
            'position' => $signatory_mayor->Position,
            'signature' => $signatory_mayor->Signature ? base64_encode($signatory_mayor->Signature) : null,
        ]);
    }
}
