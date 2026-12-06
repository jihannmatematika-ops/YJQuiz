<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $stats = [];

        if ($user->role === 'siswa') {
            $attempts = QuizAttempt::where('user_id', $user->id)->get();
            $stats = [
                'total_attempts' => $attempts->count(),
                'best_score' => (int) ($attempts->max('score') ?? 0),
                'avg_score' => $attempts->count() > 0 ? round($attempts->avg('score'), 1) : 0,
            ];
        } elseif ($user->role === 'guru') {
            $studentIds = User::where('teacher_id', $user->id)->pluck('id');
            $attempts = QuizAttempt::whereIn('user_id', $studentIds)->get();
            $stats = [
                'total_students' => $studentIds->count(),
                'total_attempts' => $attempts->count(),
                'avg_score' => $attempts->count() > 0 ? round($attempts->avg('score'), 1) : 0,
            ];
        } else {
            $stats = [
                'total_users' => User::count(),
                'total_questions' => Question::count(),
                'total_attempts' => QuizAttempt::count(),
            ];
        }

        return response()->json([
            'user' => AuthController::formatUser($user),
            'stats' => $stats,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'avatar_emoji' => ['nullable', 'string', 'max:16'],
            'school_name' => ['nullable', 'string', 'max:120'],
            'class_name' => ['nullable', 'string', 'max:60'],
            'nip_or_nis' => ['nullable', 'string', 'max:50'],
            'bio' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $updateData = [
            'name' => $data['name'],
            'avatar_emoji' => $data['avatar_emoji'] ?? $user->avatar_emoji,
            'school_name' => $data['school_name'] ?? null,
            'class_name' => $data['class_name'] ?? null,
            'nip_or_nis' => $data['nip_or_nis'] ?? null,
            'bio' => $data['bio'] ?? null,
        ];

        if (! empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        $user->update($updateData);

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => AuthController::formatUser($user->fresh()),
        ]);
    }
}
