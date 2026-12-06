<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class QuizController extends Controller
{
    public function active(Request $request): JsonResponse
    {
        $quiz = Cache::remember('active_quiz', 300, function () {
            return Quiz::with('questions')
                ->where('is_active', true)
                ->first();
        });

        if (! $quiz) {
            return response()->json([
                'message' => 'Belum ada kuis aktif.',
            ], 404);
        }

        $payload = $quiz->toArray();
        $payload['is_custom_assignment'] = false;

        $user = $request->user();
        if ($user && $user->role === 'siswa') {
            $assignedQuestions = $user->assignedQuestions()->get();
            if ($assignedQuestions->isNotEmpty()) {
                $payload['questions'] = $assignedQuestions->toArray();
                $payload['is_custom_assignment'] = true;
                $payload['subtitle'] = 'Tugas khusus dari guru • ' . $assignedQuestions->count() . ' soal pilihan ganda';
            }
        }

        return response()->json([
            'quiz' => $payload,
        ]);
    }

    public function update(Request $request, Quiz $quiz): JsonResponse
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'brand_label' => ['sometimes', 'string', 'max:100'],
            'badge_label' => ['sometimes', 'string', 'max:100'],
            'title' => ['sometimes', 'string', 'max:150'],
            'subtitle' => ['sometimes', 'string', 'max:255'],
        ]);

        $quiz->update($data);
        Cache::forget('active_quiz');

        return response()->json([
            'message' => 'Informasi kuis berhasil diperbarui.',
            'quiz' => $quiz->fresh('questions'),
        ]);
    }
}
