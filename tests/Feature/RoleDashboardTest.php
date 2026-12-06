<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_can_manage_their_students_and_profile(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->postJson('/api/auth/login', [
            'email' => 'guru@app.com',
            'password' => 'guru123',
        ])->assertStatus(200)->assertJsonPath('user.role', 'guru');

        $this->getJson('/api/teacher/students')
            ->assertStatus(200)
            ->assertJsonCount(1, 'students');

        $created = $this->postJson('/api/teacher/students', [
            'name' => 'Siti Aminah',
            'email' => 'siti@app.com',
            'password' => 'rahasia123',
            'class_name' => 'Kelas 5A',
            'nip_or_nis' => '20260502',
        ]);

        $created->assertStatus(201)
            ->assertJsonPath('student.role', 'siswa');

        $studentId = $created->json('student.id');

        $this->putJson("/api/teacher/students/{$studentId}", [
            'name' => 'Siti Aminah Updated',
            'email' => 'siti@app.com',
            'class_name' => 'Kelas 5B',
        ])->assertStatus(200)->assertJsonPath('student.class_name', 'Kelas 5B');

        $this->putJson('/api/profile', [
            'name' => 'Ibu Sari M.Pd',
            'school_name' => 'SDN Nusantara 01',
            'class_name' => 'Kelas 5A',
        ])->assertStatus(200)->assertJsonPath('user.name', 'Ibu Sari M.Pd');

        $this->deleteJson("/api/teacher/students/{$studentId}")
            ->assertStatus(200);

        $qRes = $this->postJson('/api/questions', [
            'question_text' => 'Berapa 7 x 8?',
            'options' => ['54', '56', '58', '64'],
            'correct_index' => 1,
            'points' => 10,
            'topic' => 'Perkalian',
        ]);
        $qRes->assertStatus(201)->assertJsonPath('question.question_text', 'Berapa 7 x 8?');
        $qId = $qRes->json('question.id');

        $this->putJson("/api/questions/{$qId}", [
            'question_text' => 'Berapa 7 x 8 (Updated)?',
            'correct_index' => 1,
        ])->assertStatus(200);

        $this->deleteJson("/api/questions/{$qId}")->assertStatus(200);
    }

    public function test_siswa_can_view_own_attempts_and_update_profile(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->postJson('/api/auth/login', [
            'email' => 'siswa@app.com',
            'password' => 'siswa123',
        ])->assertStatus(200)->assertJsonPath('user.role', 'siswa');

        $quiz = $this->getJson('/api/quiz/active')->json('quiz');
        $q = $quiz['questions'][0];

        $this->postJson('/api/attempts', [
            'quiz_id' => $quiz['id'],
            'student_name' => 'Budi Santoso',
            'answers' => [
                ['question_id' => $q['id'], 'selected_index' => $q['correct_index']],
            ],
        ])->assertStatus(201);

        $this->getJson('/api/student/attempts')
            ->assertStatus(200)
            ->assertJsonCount(1, 'attempts');

        $this->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('stats.total_attempts', 1)
            ->assertJsonPath('stats.best_score', 10);

        $this->putJson('/api/profile', [
            'name' => 'Budi Santoso',
            'avatar_emoji' => '🚀',
            'bio' => 'Siap juara matematika!',
        ])->assertStatus(200)->assertJsonPath('user.avatar_emoji', '🚀');
    }

    public function test_siswa_cannot_access_teacher_endpoints(): void
    {
        $this->seed(DatabaseSeeder::class);

        $siswa = User::where('email', 'siswa@app.com')->firstOrFail();
        $this->actingAs($siswa);

        $this->getJson('/api/teacher/students')->assertStatus(403);
    }
}
