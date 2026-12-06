<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_emoji', 16)->default('🎓')->after('role');
            $table->string('school_name', 120)->nullable()->after('avatar_emoji');
            $table->string('class_name', 60)->nullable()->after('school_name');
            $table->string('nip_or_nis', 50)->nullable()->after('class_name');
            $table->text('bio')->nullable()->after('nip_or_nis');
            $table->foreignUuid('teacher_id')
                ->nullable()
                ->after('bio')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->foreignUuid('user_id')
                ->nullable()
                ->after('quiz_id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('teacher_id');
            $table->dropColumn(['avatar_emoji', 'school_name', 'class_name', 'nip_or_nis', 'bio']);
        });
    }
};
