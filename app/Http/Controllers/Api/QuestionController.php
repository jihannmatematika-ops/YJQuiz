<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class QuestionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Question::query()->orderBy('sort_order');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('question_text', 'ilike', "%{$search}%")
                    ->orWhere('topic', 'ilike', "%{$search}%");
            });
        }

        if ($topic = trim((string) $request->query('topic', ''))) {
            $query->where('topic', $topic);
        }

        return response()->json([
            'questions' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! in_array($request->user()?->role, ['admin', 'guru'], true)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'quiz_id' => ['nullable', 'uuid', 'exists:quizzes,id'],
            'question_text' => ['required', 'string'],
            'illustration_svg' => ['nullable', 'string'],
            'options' => ['required', 'array', 'size:4'],
            'options.*' => ['required', 'string', 'max:255'],
            'correct_index' => ['required', 'integer', 'min:0', 'max:3'],
            'points' => ['nullable', 'integer', 'min:1', 'max:100'],
            'topic' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
        ]);

        $quizId = $data['quiz_id'] ?? Quiz::where('is_active', true)->value('id');
        if (! $quizId) {
            return response()->json(['message' => 'Kuis aktif tidak ditemukan.'], 404);
        }

        $nextOrder = $data['sort_order'] ?? (Question::where('quiz_id', $quizId)->max('sort_order') + 1);

        $question = Question::create([
            'quiz_id' => $quizId,
            'question_text' => $data['question_text'],
            'illustration_svg' => $data['illustration_svg'] ?? null,
            'options' => array_values($data['options']),
            'correct_index' => $data['correct_index'],
            'points' => $data['points'] ?? 10,
            'topic' => $data['topic'] ?? 'Umum',
            'sort_order' => $nextOrder,
        ]);

        Cache::forget('active_quiz_v2');

        return response()->json([
            'message' => 'Soal berhasil ditambahkan.',
            'question' => $question,
        ], 201);
    }

    public function update(Request $request, Question $question): JsonResponse
    {
        if (! in_array($request->user()?->role, ['admin', 'guru'], true)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'question_text' => ['sometimes', 'required', 'string'],
            'illustration_svg' => ['nullable', 'string'],
            'options' => ['sometimes', 'required', 'array', 'size:4'],
            'options.*' => ['required', 'string', 'max:255'],
            'correct_index' => ['sometimes', 'required', 'integer', 'min:0', 'max:3'],
            'points' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'topic' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['sometimes', 'integer', 'min:1'],
        ]);

        if (isset($data['options'])) {
            $data['options'] = array_values($data['options']);
        }

        $question->update($data);
        Cache::forget('active_quiz_v2');

        return response()->json([
            'message' => 'Soal berhasil diperbarui.',
            'question' => $question->fresh(),
        ]);
    }

    public function destroy(Request $request, Question $question): JsonResponse
    {
        if (! in_array($request->user()?->role, ['admin', 'guru'], true)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $question->delete();
        Cache::forget('active_quiz_v2');

        return response()->json([
            'message' => 'Soal berhasil dihapus.',
        ]);
    }
}
