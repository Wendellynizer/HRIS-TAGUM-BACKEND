<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Models\SignatoryAppointment;
use Illuminate\Http\Request;

class SignatoryAppointmentController extends Controller
{
    /**
     * signatory-appointments.show
     */
    public function show()
    {
        $signatory_appointment = SignatoryAppointment::firstOrFail();

        return response()->json([
            'signatory1' => $signatory_appointment->Signatory1,
            'position1' => $signatory_appointment->Position1,
            'signatory2' => $signatory_appointment->Signatory2,
            'position2' => $signatory_appointment->Position2,
            'signatory3' => $signatory_appointment->Signatory3,
            'position3' => $signatory_appointment->Position3,
            'signatory4' => $signatory_appointment->Signatory4,
            'position4' => $signatory_appointment->Position4,
        ]);
    }

    /**
     * signatory-appointments.update
     */
    public function update(Request $request)
    {
        $signatory_appointment = SignatoryAppointment::firstOrFail();

        $validated = $request->validate([
            'signatory1' => ['sometimes', 'string', 'max:255'],
            'position1' => ['sometimes', 'string', 'max:255'],
            'signatory2' => ['sometimes', 'string', 'max:255'],
            'position2' => ['sometimes', 'string', 'max:255'],
            'signatory3' => ['sometimes', 'string', 'max:255'],
            'position3' => ['sometimes', 'string', 'max:255'],
            'signatory4' => ['sometimes', 'string', 'max:255'],
            'position4' => ['sometimes', 'string', 'max:255'],
        ]);

        $updateData = [];
        if (array_key_exists('signatory1', $validated)) {
            $updateData['Signatory1'] = $validated['signatory1'];
        }
        if (array_key_exists('position1', $validated)) {
            $updateData['Position1'] = $validated['position1'];
        }
        if (array_key_exists('signatory2', $validated)) {
            $updateData['Signatory2'] = $validated['signatory2'];
        }
        if (array_key_exists('position2', $validated)) {
            $updateData['Position2'] = $validated['position2'];
        }
        if (array_key_exists('signatory3', $validated)) {
            $updateData['Signatory3'] = $validated['signatory3'];
        }
        if (array_key_exists('position3', $validated)) {
            $updateData['Position3'] = $validated['position3'];
        }
        if (array_key_exists('signatory4', $validated)) {
            $updateData['Signatory4'] = $validated['signatory4'];
        }
        if (array_key_exists('position4', $validated)) {
            $updateData['Position4'] = $validated['position4'];
        }

        $signatory_appointment->update($updateData);

        return response()->json([
            'signatory1' => $signatory_appointment->Signatory1,
            'position1' => $signatory_appointment->Position1,
            'signatory2' => $signatory_appointment->Signatory2,
            'position2' => $signatory_appointment->Position2,
            'signatory3' => $signatory_appointment->Signatory3,
            'position3' => $signatory_appointment->Position3,
            'signatory4' => $signatory_appointment->Signatory4,
            'position4' => $signatory_appointment->Position4,
        ]);
    }
}
