<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;

class AuthController extends Controller
{
    // LOGIN
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $token = Auth::guard('api')->attempt($credentials);

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah'
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => Auth::guard('api')
                ->factory()
                ->getTTL() * 60,
            'user' => Auth::guard('api')->user()
        ]);
    }

    // MENGAMBIL DATA USER
    public function me()
    {
        return response()->json([
            'success' => true,
            'user' => Auth::guard('api')->user()
        ]);
    }

    // LOGOUT
    public function logout()
    {
        Auth::guard('api')->logout();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil'
        ]);
    }

    // REFRESH ACCESS TOKEN
    // Menukar token lama (boleh sudah kedaluwarsa) dengan token baru.
    // Token lama langsung masuk blacklist dan tidak bisa dipakai lagi.
    public function refresh()
    {
        try {
            $token = Auth::guard('api')->refresh();
        } catch (JWTException $e) {
            // Token tidak ada, rusak, sudah di-blacklist,
            // atau sudah lewat batas waktu refresh
            return response()->json([
                'success' => false,
                'message' => 'Sesi sudah berakhir, silakan login lagi',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Token berhasil diperbarui',
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => Auth::guard('api')
                ->factory()
                ->getTTL() * 60
        ]);
    }
}
