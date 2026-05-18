<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuthController extends Controller
{
    /**
     * Register a new user.
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => bcrypt($request->password),
            'role'     => 'customer',
        ]);

        if ($user) {
            return response()->json([
                'success' => true,
                'message' => 'User created successfully',
                'data'    => $user
            ], 201);
        }

        return response()->json(['success' => false, 'message' => 'Registration failed'], 409);
    }

    /**
     * Login user and return token.
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $credentials = $request->only('email', 'password');

        try {
            // Proses attempt untuk mendapatkan token
            if (!$token = auth()->guard('api')->attempt($credentials)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email atau password Anda salah'
                ], 401);
            }

            return response()->json([
                'success' => true,
                'message' => 'Login successfully',
                'user'    => auth()->guard('api')->user(),
                'token'   => $token
            ], 200);

        } catch (\Tymon\JWTAuth\Exceptions\JWTException $e) {
            // Menangkap error jika ada masalah pada library JWT (seperti secret key belum di-set)
            return response()->json([
                'success' => false,
                'message' => 'Could not create token',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Logout user (Invalidate the token).
     */
    public function logout()
    {
        try {
            // Pastikan menggunakan guard api untuk melakukan logout/blacklist token
            auth()->guard('api')->logout();

            return response()->json([
                'success' => true,
                'message' => 'Logout successfully'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Logout failed atau token sudah tidak valid'
            ], 500);
        }
    }
}
