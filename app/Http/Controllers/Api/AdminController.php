<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function users(Request $request): JsonResponse
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $query = User::query()
            ->whereIn('role', ['guru', 'siswa'])
            ->with('teacher:id,name,class_name')
            ->withCount(['students', 'attempts', 'assignedQuestions'])
            ->orderBy('role')
            ->orderBy('name');

        if ($role = $request->query('role')) {
            if (in_array($role, ['guru', 'siswa'], true)) {
                $query->where('role', $role);
            }
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%")
                    ->orWhere('class_name', 'ilike', "%{$search}%")
                    ->orWhere('nip_or_nis', 'ilike', "%{$search}%");
            });
        }

        $teachers = User::where('role', 'guru')
            ->orderBy('name')
            ->get(['id', 'name', 'class_name', 'school_name']);

        return response()->json([
            'users' => $query->get(),
            'teachers' => $teachers,
        ]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:guru,siswa'],
            'school_name' => ['nullable', 'string', 'max:120'],
            'class_name' => ['nullable', 'string', 'max:60'],
            'nip_or_nis' => ['nullable', 'string', 'max:50'],
            'teacher_id' => ['nullable', 'uuid', 'exists:users,id'],
            'avatar_emoji' => ['nullable', 'string', 'max:16'],
        ]);

        $teacherId = $data['role'] === 'siswa' ? ($data['teacher_id'] ?? null) : null;

        $created = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'avatar_emoji' => $data['avatar_emoji'] ?? ($data['role'] === 'guru' ? '👩‍🏫' : '🎒'),
            'school_name' => $data['school_name'] ?? null,
            'class_name' => $data['class_name'] ?? null,
            'nip_or_nis' => $data['nip_or_nis'] ?? null,
            'teacher_id' => $teacherId,
        ]);

        return response()->json([
            'message' => 'Data pengguna berhasil ditambahkan.',
            'user' => $created->load('teacher:id,name,class_name'),
        ], 201);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if (! in_array($user->role, ['guru', 'siswa'], true)) {
            return response()->json(['message' => 'Tidak dapat mengubah akun admin utama.'], 422);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'in:guru,siswa'],
            'school_name' => ['nullable', 'string', 'max:120'],
            'class_name' => ['nullable', 'string', 'max:60'],
            'nip_or_nis' => ['nullable', 'string', 'max:50'],
            'teacher_id' => ['nullable', 'uuid', 'exists:users,id'],
            'avatar_emoji' => ['nullable', 'string', 'max:16'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $updateData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'school_name' => $data['school_name'] ?? null,
            'class_name' => $data['class_name'] ?? null,
            'nip_or_nis' => $data['nip_or_nis'] ?? null,
            'teacher_id' => $data['role'] === 'siswa' ? ($data['teacher_id'] ?? null) : null,
            'avatar_emoji' => $data['avatar_emoji'] ?? $user->avatar_emoji,
        ];

        if (! empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        $user->update($updateData);

        return response()->json([
            'message' => 'Data pengguna berhasil diperbarui.',
            'user' => $user->fresh()->load('teacher:id,name,class_name'),
        ]);
    }

    public function destroyUser(Request $request, User $user): JsonResponse
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ($user->id === $request->user()->id || $user->role === 'admin') {
            return response()->json(['message' => 'Tidak dapat menghapus akun admin.'], 422);
        }

        $user->delete();

        return response()->json([
            'message' => 'Data pengguna berhasil dihapus.',
        ]);
    }
}
