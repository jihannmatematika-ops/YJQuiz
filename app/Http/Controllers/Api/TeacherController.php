<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function students(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array($user->role, ['guru', 'admin'], true)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $query = User::query()
            ->where('role', 'siswa')
            ->withCount(['attempts', 'assignedQuestions'])
            ->withMax('attempts', 'score')
            ->withAvg('attempts', 'score')
            ->orderBy('name');

        if ($user->role === 'guru') {
            $query->where('teacher_id', $user->id);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%")
                    ->orWhere('class_name', 'ilike', "%{$search}%")
                    ->orWhere('nip_or_nis', 'ilike', "%{$search}%");
            });
        }

        return response()->json([
            'students' => $query->get(),
        ]);
    }

    public function storeStudent(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array($user->role, ['guru', 'admin'], true)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'class_name' => ['nullable', 'string', 'max:60'],
            'school_name' => ['nullable', 'string', 'max:120'],
            'nip_or_nis' => ['nullable', 'string', 'max:50'],
            'avatar_emoji' => ['nullable', 'string', 'max:16'],
        ]);

        $student = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'siswa',
            'avatar_emoji' => $data['avatar_emoji'] ?? '🎒',
            'class_name' => $data['class_name'] ?? $user->class_name,
            'school_name' => $data['school_name'] ?? $user->school_name,
            'nip_or_nis' => $data['nip_or_nis'] ?? null,
            'teacher_id' => $user->id,
        ]);

        return response()->json([
            'message' => 'Siswa didik berhasil ditambahkan.',
            'student' => $student,
        ], 201);
    }

    public function updateStudent(Request $request, User $student): JsonResponse
    {
        $user = $request->user();
        if (! $this->canManageStudent($user, $student)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->id)],
            'class_name' => ['nullable', 'string', 'max:60'],
            'school_name' => ['nullable', 'string', 'max:120'],
            'nip_or_nis' => ['nullable', 'string', 'max:50'],
            'avatar_emoji' => ['nullable', 'string', 'max:16'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $updateData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'class_name' => $data['class_name'] ?? null,
            'school_name' => $data['school_name'] ?? null,
            'nip_or_nis' => $data['nip_or_nis'] ?? null,
            'avatar_emoji' => $data['avatar_emoji'] ?? $student->avatar_emoji,
        ];

        if (! empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        $student->update($updateData);

        return response()->json([
            'message' => 'Data siswa berhasil diperbarui.',
            'student' => $student->fresh(),
        ]);
    }

    public function destroyStudent(Request $request, User $student): JsonResponse
    {
        $user = $request->user();
        if (! $this->canManageStudent($user, $student)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $student->delete();

        return response()->json([
            'message' => 'Siswa berhasil dihapus.',
        ]);
    }

    public function studentAttempts(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array($user->role, ['guru', 'admin'], true)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $query = QuizAttempt::with(['quiz:id,title', 'user:id,name,class_name,nip_or_nis'])
            ->orderByDesc('created_at');

        if ($user->role === 'guru') {
            $studentIds = User::where('teacher_id', $user->id)->pluck('id');
            $query->whereIn('user_id', $studentIds);
        }

        return response()->json([
            'attempts' => $query->limit(50)->get(),
        ]);
    }

    public function studentQuestions(Request $request, User $student): JsonResponse
    {
        $user = $request->user();
        if (! $this->canManageStudent($user, $student)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $questions = Question::orderBy('sort_order')->get();
        $assignedIds = DB::table('student_questions')
            ->where('student_id', $student->id)
            ->pluck('question_id')
            ->values();

        return response()->json([
            'student' => $student->only(['id', 'name', 'class_name', 'avatar_emoji']),
            'questions' => $questions,
            'assigned_question_ids' => $assignedIds,
        ]);
    }

    public function syncStudentQuestions(Request $request, User $student): JsonResponse
    {
        $user = $request->user();
        if (! $this->canManageStudent($user, $student)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'question_ids' => ['present', 'array'],
            'question_ids.*' => ['uuid', 'exists:questions,id'],
        ]);

        $questionIds = array_values(array_unique($data['question_ids']));

        DB::transaction(function () use ($student, $questionIds, $user) {
            DB::table('student_questions')
                ->where('student_id', $student->id)
                ->delete();

            $now = now();
            $rows = array_map(fn (string $qId) => [
                'id' => (string) Str::uuid(),
                'student_id' => $student->id,
                'question_id' => $qId,
                'assigned_by' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ], $questionIds);

            if (! empty($rows)) {
                DB::table('student_questions')->insert($rows);
            }
        });

        return response()->json([
            'message' => count($questionIds) > 0
                ? 'Penugasan ' . count($questionIds) . ' soal untuk ' . $student->name . ' berhasil disimpan.'
                : 'Penugasan khusus direset. Siswa akan mengerjakan semua soal default.',
            'assigned_question_ids' => $questionIds,
        ]);
    }

    private function canManageStudent(User $actor, User $student): bool
    {
        if ($student->role !== 'siswa') {
            return false;
        }
        if ($actor->role === 'admin') {
            return true;
        }
        return $actor->role === 'guru' && $student->teacher_id === $actor->id;
    }
}
