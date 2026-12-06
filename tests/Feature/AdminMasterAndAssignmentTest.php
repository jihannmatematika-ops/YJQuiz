<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMasterAndAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_master_guru_and_siswa_relations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@app.com')->firstOrFail();
        $this->actingAs($admin);

        $this->getJson('/api/admin/users')
            ->assertStatus(200)
            ->assertJsonCount(2, 'users');

        $guruRes = $this->postJson('/api/admin/users', [
            'name' => 'Pak Joko',
            'email' => 'joko@app.com',
            'password' => 'rahasia123',
            'role' => 'guru',
            'class_name' => 'Kelas 5B',
        ]);
        $guruRes->assertStatus(201)->assertJsonPath('user.role', 'guru');
        $guruId = $guruRes->json('user.id');

        $siswaRes = $this->postJson('/api/admin/users', [
            'name' => 'Ani Putri',
            'email' => 'ani@app.com',
            'password' => 'rahasia123',
            'role' => 'siswa',
            'class_name' => 'Kelas 5B',
            'teacher_id' => $guruId,
        ]);
        $siswaRes->assertStatus(201)
            ->assertJsonPath('user.teacher_id', $guruId)
            ->assertJsonPath('user.teacher.name', 'Pak Joko');

        $siswaId = $siswaRes->json('user.id');

        $this->deleteJson("/api/admin/users/{$siswaId}")->assertStatus(200);
        $this->deleteJson("/api/admin/users/{$guruId}")->assertStatus(200);
    }

    public function test_guru_can_assign_specific_questions_to_student(): void
    {
        $this->seed(DatabaseSeeder::class);

        $guru = User::where('email', 'guru@app.com')->firstOrFail();
        $siswa = User::where('email', 'siswa@app.com')->firstOrFail();
        $questions = Question::orderBy('sort_order')->take(2)->get();

        $this->actingAs($guru);

        $this->putJson("/api/teacher/students/{$siswa->id}/questions", [
            'question_ids' => $questions->pluck('id')->all(),
        ])->assertStatus(200)
            ->assertJsonCount(2, 'assigned_question_ids');

        // Student logs in and fetches active quiz -> gets only the 2 assigned questions
        $this->actingAs($siswa);
        $this->getJson('/api/quiz/active')
            ->assertStatus(200)
            ->assertJsonPath('quiz.is_custom_assignment', true)
            ->assertJsonCount(2, 'quiz.questions');

        // Guru resets assignment to empty -> student gets all 10 default questions
        $this->actingAs($guru);
        $this->putJson("/api/teacher/students/{$siswa->id}/questions", [
            'question_ids' => [],
        ])->assertStatus(200);

        $this->actingAs($siswa);
        $this->getJson('/api/quiz/active')
            ->assertStatus(200)
            ->assertJsonPath('quiz.is_custom_assignment', false)
            ->assertJsonCount(10, 'quiz.questions');
    }
}
