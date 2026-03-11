<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Validation\ValidationException;

// Endpoint untuk Login & mendapatkan Token Sanctum
Route::post('/login', function (Request $request) {
    $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    $user = User::where('email', $request->email)->first();

    if (! $user || ! Hash::check($request->password, $user->password)) {
        throw ValidationException::withMessages([
            'email' => ['Kredensial yang diberikan salah.'],
        ]);
    }

    // Hapus token lama agar tidak menumpuk (opsional, tergantung kebijakan session)
    $user->tokens()->delete();

    $token = $user->createToken('nextjs-client')->plainTextToken;

    return response()->json([
        'token' => $token,
        'user' => $user
    ]);
});

// Endpoint untuk cek user yang sedang login (dilindungi Sanctum)
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
