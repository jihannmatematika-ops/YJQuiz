<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return response()->json([
                'message' => 'Email atau kata sandi salah.',
            ], 422);
        }

        $request->session()->regenerate();

        return response()->json([
            'message' => 'Berhasil masuk.',
            'user' => self::formatUser($request->user()),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['nullable', 'in:siswa,guru'],
            'school_name' => ['nullable', 'string', 'max:120'],
            'class_name' => ['nullable', 'string', 'max:60'],
            'nip_or_nis' => ['nullable', 'string', 'max:50'],
        ]);

        $role = $data['role'] ?? 'siswa';

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $role,
            'avatar_emoji' => $role === 'guru' ? '👩‍🏫' : '🎒',
            'school_name' => $data['school_name'] ?? null,
            'class_name' => $data['class_name'] ?? null,
            'nip_or_nis' => $data['nip_or_nis'] ?? null,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Akun berhasil dibuat.',
            'user' => self::formatUser($user),
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => $user ? self::formatUser($user) : null,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Berhasil keluar.',
        ]);
    }

    public static function formatUser(User $user): array
    {
        $user->loadMissing('teacher:id,name,email,class_name,school_name');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'avatar_emoji' => $user->avatar_emoji ?: '🎓',
            'school_name' => $user->school_name,
            'class_name' => $user->class_name,
            'nip_or_nis' => $user->nip_or_nis,
            'bio' => $user->bio,
            'teacher_id' => $user->teacher_id,
            'teacher' => $user->teacher ? [
                'id' => $user->teacher->id,
                'name' => $user->teacher->name,
                'email' => $user->teacher->email,
                'class_name' => $user->teacher->class_name,
            ] : null,
        ];
    }
}
