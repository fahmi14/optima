<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ApiAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::with(['timKerja', 'kecamatan'])
            ->where($field, $data['login'])
            ->orWhere('name', $data['login'])
            ->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email/username atau password salah.'], 401);
        }

        $plainToken = Str::random(60);
        ApiToken::create([
            'user_id' => $user->id,
            'token' => hash('sha256', $plainToken),
            'device_name' => $data['device_name'] ?? 'Android OPTIMA',
            'last_used_at' => now(),
        ]);

        return response()->json([
            'token' => $plainToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'nip' => $user->nip ?: $user->id_sobat,
                'jabatan' => $user->jabatan ?: $user->roleLabel(),
                'pangkat_golongan' => $user->pangkat_golongan,
                'role' => $user->role,
                'role_label' => $user->roleLabel(),
                'tim_kerja' => $user->timKerja?->nama,
                'kecamatan' => $user->kecamatan?->nama,
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['timKerja', 'kecamatan']);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'nip' => $user->nip ?: $user->id_sobat,
            'jabatan' => $user->jabatan ?: $user->roleLabel(),
            'role' => $user->role,
            'role_label' => $user->roleLabel(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $header = $request->header('Authorization', '');
        $plain = str_starts_with($header, 'Bearer ') ? substr($header, 7) : null;
        if ($plain) {
            ApiToken::where('token', hash('sha256', $plain))->delete();
        }

        return response()->json(['message' => 'Berhasil keluar.']);
    }
}
