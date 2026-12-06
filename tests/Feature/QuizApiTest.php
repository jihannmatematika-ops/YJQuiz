<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_quiz_returns_seeded_questions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->getJson('/api/quiz/active');

        $response->assertStatus(200)
            ->assertJsonPath('quiz.title', 'Petualangan Hitung Kelas 5')
            ->assertJsonCount(10, 'quiz.questions');
    }

    public function test_admin_can_login_and_manage_questions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'admin@app.com',
            'password' => 'admin123',
        ]);

        $login->assertStatus(200)
            ->assertJsonPath('user.role', 'admin');

        $created = $this->postJson('/api/questions', [
            'question_text' => 'Berapa 5 + 5?',
            'options' => ['8', '9', '10', '11'],
            'correct_index' => 2,
            'points' => 10,
            'topic' => 'Penjumlahan',
        ]);

        $created->assertStatus(201)
            ->assertJsonPath('question.question_text', 'Berapa 5 + 5?');
    }

    public function test_student_can_submit_attempt_and_score_is_computed(): void
    {
        $this->seed(DatabaseSeeder::class);

        $quiz = $this->getJson('/api/quiz/active')->json('quiz');
        $firstQuestion = $quiz['questions'][0];

        $attempt = $this->postJson('/api/attempts', [
            'quiz_id' => $quiz['id'],
            'student_name' => 'Budi',
            'answers' => [
                [
                    'question_id' => $firstQuestion['id'],
                    'selected_index' => $firstQuestion['correct_index'],
                ],
            ],
        ]);

        $attempt->assertStatus(201)
            ->assertJsonPath('attempt.student_name', 'Budi')
            ->assertJsonPath('attempt.score', 10)
            ->assertJsonPath('attempt.correct_count', 1);
    }
}
