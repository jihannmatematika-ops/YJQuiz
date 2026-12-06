<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttemptAnswer;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AttemptController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = QuizAttempt::with('quiz:id,title')
            ->orderByDesc('created_at');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('student_name', 'ilike', "%{$search}%");
        }

        $attempts = $query->limit(50)->get();

        return response()->json([
            'attempts' => $attempts,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'quiz_id' => ['nullable', 'uuid', 'exists:quizzes,id'],
            'student_name' => ['required', 'string', 'max:50'],
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'uuid', 'exists:questions,id'],
            'answers.*.selected_index' => ['required', 'integer', 'min:0', 'max:3'],
        ]);

        $quizId = $data['quiz_id'] ?? Quiz::where('is_active', true)->value('id');
        if (! $quizId) {
            return response()->json(['message' => 'Kuis aktif tidak ditemukan.'], 404);
        }

        $attempt = DB::transaction(function () use ($data, $quizId) {
            $questionIds = collect($data['answers'])->pluck('question_id')->unique();
            $questions = Question::whereIn('id', $questionIds)->get()->keyBy('id');

            $totalScore = 0;
            $correctCount = 0;
            $answerRows = [];

            foreach ($data['answers'] as $ans) {
                $question = $questions->get($ans['question_id']);
                if (! $question) {
                    continue;
                }

                $isCorrect = (int) $ans['selected_index'] === (int) $question->correct_index;
                $pointsEarned = $isCorrect ? (int) $question->points : 0;

                if ($isCorrect) {
                    $correctCount++;
                    $totalScore += $pointsEarned;
                }

                $answerRows[] = [
                    'question_id' => $question->id,
                    'selected_index' => (int) $ans['selected_index'],
                    'is_correct' => $isCorrect,
                    'points_earned' => $pointsEarned,
                ];
            }

            $attempt = QuizAttempt::create([
                'quiz_id' => $quizId,
                'user_id' => Auth::id(),
                'student_name' => trim($data['student_name']),
                'score' => $totalScore,
                'total_questions' => count($answerRows),
                'correct_count' => $correctCount,
                'completed_at' => now(),
            ]);

            foreach ($answerRows as $row) {
                AttemptAnswer::create([
                    'attempt_id' => $attempt->id,
                    'question_id' => $row['question_id'],
                    'selected_index' => $row['selected_index'],
                    'is_correct' => $row['is_correct'],
                    'points_earned' => $row['points_earned'],
                ]);
            }

            return $attempt->load('answers.question');
        });

        return response()->json([
            'message' => 'Hasil kuis berhasil disimpan.',
            'attempt' => $attempt,
        ], 201);
    }

    public function myAttempts(Request $request): JsonResponse
    {
        $attempts = QuizAttempt::with('quiz:id,title')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return response()->json([
            'attempts' => $attempts,
        ]);
    }

    public function show(QuizAttempt $attempt): JsonResponse
    {
        return response()->json([
            'attempt' => $attempt->load(['quiz', 'answers.question']),
        ]);
    }

    public function destroy(Request $request, QuizAttempt $attempt): JsonResponse
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $attempt->delete();

        return response()->json([
            'message' => 'Riwayat nilai berhasil dihapus.',
        ]);
    }
}
