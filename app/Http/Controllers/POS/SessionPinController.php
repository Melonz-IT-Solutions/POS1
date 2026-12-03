<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionPinController extends Controller
{
    public function verify(Request $request): JsonResponse
    {
        if (! Setting::get('cashier_pin_lock_enabled', false)) {
            return response()->json(['unlocked' => true]);
        }

        $request->validate([
            'pin' => ['required', 'string', 'digits:6'],
        ]);

        $user = $request->user();

        if (! $user->verifyPin($request->input('pin'))) {
            return response()->json([
                'message' => 'Invalid PIN.',
                'errors'  => ['pin' => ['Invalid PIN.']],
            ], 422);
        }

        return response()->json(['unlocked' => true]);
    }
}
