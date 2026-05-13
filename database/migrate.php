<?php
/**
 * سكريبت إنشاء جداول قاعدة البيانات
 * التشغيل: php database/migrate.php
 */
require __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

use App\Core\Database;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Capsule\Manager as Capsule;

Database::init();
$schema = Capsule::schema();
$schema->defaultStringLength(191);

echo "🚀 بدء إنشاء الجداول...\n\n";

// ── users ────────────────────────────────────────────
$schema->create('users', function (Blueprint $t) {
    $t->id();
    $t->string('name', 100);
    $t->string('email', 150)->unique()->nullable();
    $t->string('phone', 20)->unique()->nullable();
    $t->string('password_hash', 255)->nullable();
    $t->string('otp_code', 6)->nullable();
    $t->dateTime('otp_expires_at')->nullable();
    $t->boolean('is_verified')->default(false);
    $t->boolean('is_active')->default(true);
    $t->integer('streak_count')->default(0);
    $t->integer('longest_streak')->default(0);
    $t->dateTime('last_activity_date')->nullable();
    $t->integer('total_points')->default(0);
    $t->string('fcm_token', 300)->nullable();
    $t->timestamps();
});
echo "✅ جدول users\n";

// ── surahs ───────────────────────────────────────────
$schema->create('surahs', function (Blueprint $t) {
    $t->id();
    $t->smallInteger('number')->unique();
    $t->string('name_ar', 50);
    $t->string('name_en', 100)->nullable();
    $t->smallInteger('total_ayahs');
    $t->enum('revelation_type', ['makki','madani']);
    $t->smallInteger('order_revealed')->nullable();
    $t->text('description')->nullable();
});
echo "✅ جدول surahs\n";

// ── ayahs ────────────────────────────────────────────
$schema->create('ayahs', function (Blueprint $t) {
    $t->id();
    $t->foreignId('surah_id')->constrained()->cascadeOnDelete();
    $t->smallInteger('number');
    $t->text('text_ar');
    $t->text('text_simple')->nullable();
    $t->text('tafseer')->nullable();
    $t->json('gharib_words')->nullable();
    $t->string('audio_url', 300)->nullable();
    $t->unique(['surah_id','number']);
});
echo "✅ جدول ayahs\n";

// ── learning_stages ──────────────────────────────────
$schema->create('learning_stages', function (Blueprint $t) {
    $t->id();
    $t->foreignId('surah_id')->constrained()->cascadeOnDelete();
    $t->smallInteger('stage_number');
    $t->string('title', 100)->nullable();
    $t->smallInteger('ayah_start');
    $t->smallInteger('ayah_end');
    $t->text('description')->nullable();
    $t->integer('points_reward')->default(10);
});
echo "✅ جدول learning_stages\n";

// ── recitation_sessions ──────────────────────────────
$schema->create('recitation_sessions', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->cascadeOnDelete();
    $t->foreignId('surah_id')->constrained();
    $t->smallInteger('ayah_start');
    $t->smallInteger('ayah_end');
    $t->string('audio_path', 300)->nullable();
    $t->float('audio_duration_seconds')->nullable();
    $t->text('transcribed_text')->nullable();
    $t->float('accuracy_score')->nullable();
    $t->float('word_accuracy')->nullable();
    $t->float('fluency_score')->nullable();
    $t->text('feedback_ar')->nullable();
    $t->boolean('is_analyzed')->default(false);
    $t->timestamps();
});
echo "✅ جدول recitation_sessions\n";

// ── recitation_results ───────────────────────────────
$schema->create('recitation_results', function (Blueprint $t) {
    $t->id();
    $t->foreignId('session_id')->constrained('recitation_sessions')->cascadeOnDelete();
    $t->foreignId('ayah_id')->constrained();
    $t->smallInteger('ayah_number');
    $t->text('original_text');
    $t->text('recited_text')->nullable();
    $t->boolean('is_correct')->default(false);
    $t->float('score')->nullable();
    $t->json('word_diff')->nullable();
});
echo "✅ جدول recitation_results\n";

// ── user_mistakes ────────────────────────────────────
$schema->create('user_mistakes', function (Blueprint $t) {
    $t->id();
    $t->foreignId('session_id')->constrained('recitation_sessions')->cascadeOnDelete();
    $t->foreignId('user_id')->constrained()->cascadeOnDelete();
    $t->foreignId('ayah_id')->constrained();
    $t->string('wrong_word', 100);
    $t->string('correct_word', 100);
    $t->smallInteger('word_position')->nullable();
    $t->dateTime('created_at')->useCurrent();
});
echo "✅ جدول user_mistakes\n";

// ── user_progress ────────────────────────────────────
$schema->create('user_progress', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->cascadeOnDelete();
    $t->foreignId('surah_id')->constrained();
    $t->foreignId('stage_id')->nullable()->constrained('learning_stages')->nullOnDelete();
    $t->boolean('is_completed')->default(false);
    $t->float('best_score')->nullable();
    $t->integer('attempts')->default(0);
    $t->dateTime('completed_at')->nullable();
    $t->timestamps();
    $t->unique(['user_id','surah_id']);
});
echo "✅ جدول user_progress\n";

// ── quizzes ──────────────────────────────────────────
$schema->create('quizzes', function (Blueprint $t) {
    $t->id();
    $t->foreignId('stage_id')->constrained('learning_stages')->cascadeOnDelete();
    $t->text('question');
    $t->json('choices');
    $t->smallInteger('correct_answer_index');
    $t->text('explanation')->nullable();
    $t->integer('points')->default(5);
});
echo "✅ جدول quizzes\n";

// ── quiz_results ─────────────────────────────────────
$schema->create('quiz_results', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->cascadeOnDelete();
    $t->foreignId('quiz_id')->constrained()->cascadeOnDelete();
    $t->smallInteger('selected_answer');
    $t->boolean('is_correct');
    $t->integer('points_earned')->default(0);
    $t->dateTime('created_at')->useCurrent();
});
echo "✅ جدول quiz_results\n";

// ── user_badges ──────────────────────────────────────
$schema->create('user_badges', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->cascadeOnDelete();
    $t->string('badge_type', 50);
    $t->json('metadata')->nullable();
    $t->dateTime('earned_at')->useCurrent();
    $t->unique(['user_id','badge_type']);
});
echo "✅ جدول user_badges\n";

// ── challenges ───────────────────────────────────────
$schema->create('challenges', function (Blueprint $t) {
    $t->id();
    $t->string('title', 100);
    $t->text('description')->nullable();
    $t->enum('challenge_type', ['daily','weekly','special']);
    $t->integer('target_value');
    $t->integer('points_reward')->default(50);
    $t->string('badge_reward', 50)->nullable();
    $t->boolean('is_active')->default(true);
    $t->dateTime('start_date')->nullable();
    $t->dateTime('end_date')->nullable();
    $t->timestamps();
});
echo "✅ جدول challenges\n";

// ── user_challenges ──────────────────────────────────
$schema->create('user_challenges', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->cascadeOnDelete();
    $t->foreignId('challenge_id')->constrained()->cascadeOnDelete();
    $t->integer('current_value')->default(0);
    $t->boolean('is_completed')->default(false);
    $t->dateTime('completed_at')->nullable();
    $t->timestamps();
    $t->unique(['user_id','challenge_id']);
});
echo "✅ جدول user_challenges\n";

echo "\n🎉 تم إنشاء جميع الجداول بنجاح!\n";
