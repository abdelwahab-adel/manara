<?php
namespace App\Services;

use App\Models\User;
use App\Models\UserBadge;
use App\Models\UserChallenge;
use App\Models\QuizResult;

class GamificationService
{
    const BADGES = [
        'first_recitation' => ['label'=>'أول تلاوة',        'desc'=>'أكملت أول جلسة تسميع'],
        'streak_3'         => ['label'=>'٣ أيام متتالية',   'desc'=>'واظبت على الحفظ ٣ أيام'],
        'streak_7'         => ['label'=>'أسبوع الإتقان',    'desc'=>'واظبت على الحفظ ٧ أيام'],
        'streak_30'        => ['label'=>'شهر الحافظ',        'desc'=>'واظبت على الحفظ ٣٠ يوماً'],
        'perfect_score'    => ['label'=>'تلاوة مثالية',     'desc'=>'حصلت على دقة ≥ ٩٨٪'],
        'surah_complete'   => ['label'=>'سورة مكتملة',      'desc'=>'أتممت حفظ سورة كاملة'],
        'quiz_master'      => ['label'=>'سيد الاختبارات',   'desc'=>'أجبت على ١٠ اختبارات صحيحة'],
    ];

    // ── الستريك ─────────────────────────────────────
    public static function updateStreak(User $user): int
    {
        $today = date('Y-m-d');
        $last  = $user->last_activity_date
            ? date('Y-m-d', strtotime($user->last_activity_date))
            : null;

        if ($last === null) {
            $user->streak_count = 1;
        } else {
            $diff = (strtotime($today) - strtotime($last)) / 86400;
            if ($diff == 0)       { /* same day, no change */ }
            elseif ($diff == 1)   { $user->streak_count++; }
            else                  { $user->streak_count = 1; }
        }

        $user->last_activity_date = now();
        $user->longest_streak = max($user->longest_streak, $user->streak_count);
        $user->save();

        return $user->streak_count;
    }

    // ── منح الأوسمة ──────────────────────────────────
    public static function hasBadge(User $user, string $type): bool
    {
        return UserBadge::where('user_id', $user->id)->where('badge_type', $type)->exists();
    }

    public static function awardBadge(User $user, string $type): ?UserBadge
    {
        if (self::hasBadge($user, $type)) return null;
        return UserBadge::create([
            'user_id'    => $user->id,
            'badge_type' => $type,
            'earned_at'  => now(),
        ]);
    }

    public static function checkAndAwardBadges(
        User $user,
        float $accuracy = 0,
        bool $surahComplete = false,
        int $totalSessions = 0,
        int $correctQuizzes = 0
    ): array {
        $newBadges = [];

        if ($totalSessions === 1)
            if ($b = self::awardBadge($user, 'first_recitation')) $newBadges[] = $b;

        if ($user->streak_count >= 3)
            if ($b = self::awardBadge($user, 'streak_3'))  $newBadges[] = $b;

        if ($user->streak_count >= 7)
            if ($b = self::awardBadge($user, 'streak_7'))  $newBadges[] = $b;

        if ($user->streak_count >= 30)
            if ($b = self::awardBadge($user, 'streak_30')) $newBadges[] = $b;

        if ($accuracy >= 0.98)
            if ($b = self::awardBadge($user, 'perfect_score')) $newBadges[] = $b;

        if ($surahComplete)
            if ($b = self::awardBadge($user, 'surah_complete')) $newBadges[] = $b;

        if ($correctQuizzes >= 10)
            if ($b = self::awardBadge($user, 'quiz_master')) $newBadges[] = $b;

        return $newBadges;
    }

    // ── النقاط ───────────────────────────────────────
    public static function addPoints(User $user, int $points): void
    {
        $user->increment('total_points', $points);
    }

    public static function calcSessionPoints(float $accuracy, int $base = 10): int
    {
        return (int)($base * $accuracy * 2);
    }

    // ── التحديات ─────────────────────────────────────
    public static function updateChallenges(User $user, string $event, int $value = 1): array
    {
        $completed = [];
        $userChallenges = UserChallenge::with('challenge')
            ->where('user_id', $user->id)
            ->where('is_completed', false)
            ->get();

        foreach ($userChallenges as $uc) {
            $uc->current_value += $value;
            if ($uc->current_value >= $uc->challenge->target_value) {
                $uc->is_completed  = true;
                $uc->completed_at  = now();
                self::addPoints($user, $uc->challenge->points_reward);
                if ($uc->challenge->badge_reward) {
                    self::awardBadge($user, $uc->challenge->badge_reward);
                }
                $completed[] = $uc;
            }
            $uc->save();
        }
        return $completed;
    }

    public static function getBadgeMeta(string $type): array
    {
        return self::BADGES[$type] ?? ['label'=>$type,'desc'=>''];
    }
}
