<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ScreenLockController extends Controller
{
    public function lock(Request $request): JsonResponse
    {
        $request->session()->put('screen_locked', true);

        return response()->json(['locked' => true]);
    }

    public function unlock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check($validated['password'], $request->user()->getAuthPassword())) {
            return response()->json([
                'message' => 'كلمة المرور غير صحيحة. حاول مرة أخرى.',
            ], 422);
        }

        $request->session()->forget('screen_locked');

        return response()->json(['unlocked' => true]);
    }
}
