<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)
            ->where('is_active', true)
            ->first();

        if (!$user || !Hash::check(
            $request->password, $user->password
        )) {
            return response()->json([
                'message' => 'Email atau password salah'
            ], 401);
        }

        $token = $user->createToken('postman')
            ->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => $user
        ], 200);
    }


public function register(Request $request)
{
    $data = $request->validate([
        'nama' => 'required|string|max:100',
        'email' => 'required|email|max:100|unique:tb_users,email',
        'password' => 'required|string|min:8|confirmed',
        'role' => 'nullable|in:pelanggan,admin_rental,staff',
        'id_tenant' => 'nullable|integer|exists:tb_tenant,id_tenant',
    ]);

    $role = $data['role'] ?? 'pelanggan';
    $idTenant = in_array($role, ['admin_rental', 'staff'], true)
        ? ($data['id_tenant'] ?? null)
        : null;

    if (in_array($role, ['admin_rental', 'staff'], true) && ! $idTenant) {
        return response()->json([
            'message' => 'id_tenant wajib diisi untuk akun mitra.',
            'errors' => [
                'id_tenant' => ['id_tenant wajib diisi untuk akun mitra.'],
            ],
        ], 422);
    }

    $user = User::create([
        'nama' => $data['nama'],
        'email' => $data['email'],
        'password' => Hash::make($data['password']),
        'role' => $role,
        'id_tenant' => $idTenant,
        'is_active' => true,
    ]);

    return response()->json([
        'message' => 'Registrasi berhasil.',
        'data' => [
            'id_user' => $user->id_user,
            'nama' => $user->nama,
            'email' => $user->email,
            'role' => $user->role,
            'id_tenant' => $user->id_tenant,
        ],
    ], 201);
}


    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil'
        ], 200);
    }
}