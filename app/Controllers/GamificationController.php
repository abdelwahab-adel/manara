<?php
namespace App\Controllers;

use App\Core\Response;
use App\Models\{Quiz, QuizResult, UserBadge, Challenge, UserChallenge, RecitationSession, UserProgress};
use App\Services\GamificationService;
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};

class GamificationController
{
    // GET /gamification/stages/{stage_id}/quizzes
    public function getQuizzes(ServerRequestInterface $req, ResponseInterface $res, array $args): ResponseInterface
    {
        $quizzes = Quiz::where('stage_id', $args['stage_id'])->get()
            ->map(fn($q) => [
                'id'       => $q->id,
                'question' => $q->question,
                'choices'  => $q->choices,
                'points'   => $q->points,
            ]);

        if ($quizzes->isEmpty())
            return Response::error($res, 'لا توجد اختبارات لهذه المرحلة', 404);

        return Response::success($res, $quizzes);
    }

    // POST /gamification/quiz/submit
    public function submitQuiz(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $user    = $req->getAttribute('user');
        $body    = (array)$req->getParsedBody();
        $answers = $body['answers'] ?? [];

        if (empty($answers))
            return Response::error($res, 'الإجابات مطلوبة');

        $total = count($answers);
        $correctCount = 0;
        $pointsEarned = 0;
        $results = [];

        foreach ($answers as $answer) {
            $quizId   = (int)($answer['quiz_id'] ?? 0);
            $selected = (int)($answer['selected_answer'] ?? -1);

            $quiz = Quiz::find($quizId);
            if (!$quiz) continue;

            $isCorrect = ($selected === $quiz->correct_answer_index);
            $earned    = $isCorrect ? $quiz->points : 0;

            if ($isCorrect) { $correctCount++; $pointsEarned += $earned; }

            QuizResult::create([
                'user_id'         => $user->id,
                'quiz_id'         => $quizId,
                'selected_answer' => $selected,
                'is_correct'      => $isCorrect,
                'points_earned'   => $earned,
                'created_at'      => now(),
            ]);

            $results[] = [
                'quiz_id'        => $quizId,
                'question'       => $quiz->question,
                'selected'       => $selected,
                'correct_answer' => $quiz->correct_answer_index,
                'is_correct'     => $isCorrect,
                'explanation'    => $quiz->explanation,
                'points_earned'  => $earned,
            ];
        }

        GamificationService::addPoints($user, $pointsEarned);

        $totalCorrect = QuizResult::where('user_id', $user->id)->where('is_correct', true)->count();
        GamificationService::checkAndAwardBadges($user, 0, false, 0, $totalCorrect);
        GamificationService::updateChallenges($user, 'quiz', $correctCount);

        return Response::success($res, [
            'total_questions'  => $total,
            'correct_answers'  => $correctCount,
            'points_earned'    => $pointsEarned,
            'score_percentage' => $total > 0 ? round($correctCount / $total * 100, 1) : 0,
            'results'          => $results,
        ]);
    }

    // GET /gamification/badges
    public function getBadges(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $user   = $req->getAttribute('user');
        $badges = UserBadge::where('user_id', $user->id)->get()
            ->map(fn($b) => [
                'badge_type'  => $b->badge_type,
                'earned_at'   => $b->earned_at,
                'label'       => GamificationService::getBadgeMeta($b->badge_type)['label'],
                'description' => GamificationService::getBadgeMeta($b->badge_type)['desc'],
            ]);

        return Response::success($res, $badges);
    }

    // GET /gamification/challenges
    public function getChallenges(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $user       = $req->getAttribute('user');
        $challenges = Challenge::where('is_active', true)->get();

        $result = $challenges->map(function ($c) use ($user) {
            $uc = UserChallenge::where('user_id', $user->id)
                               ->where('challenge_id', $c->id)->first();
            return [
                'id'            => $c->id,
                'title'         => $c->title,
                'description'   => $c->description,
                'challenge_type'=> $c->challenge_type,
                'target_value'  => $c->target_value,
                'points_reward' => $c->points_reward,
                'current_value' => $uc?->current_value ?? 0,
                'is_completed'  => $uc?->is_completed ?? false,
                'joined'        => $uc !== null,
            ];
        });

        return Response::success($res, $result);
    }

    // POST /gamification/challenges/{id}/join
    public function joinChallenge(ServerRequestInterface $req, ResponseInterface $res, array $args): ResponseInterface
    {
        $user      = $req->getAttribute('user');
        $challenge = Challenge::where('id', $args['id'])->where('is_active', true)->first();

        if (!$challenge)
            return Response::error($res, 'التحدي غير موجود أو منتهي', 404);

        $exists = UserChallenge::where('user_id', $user->id)
                               ->where('challenge_id', $challenge->id)->exists();
        if ($exists)
            return Response::error($res, 'أنت مشترك في هذا التحدي مسبقاً');

        UserChallenge::create(['user_id'=>$user->id, 'challenge_id'=>$challenge->id, 'current_value'=>0]);

        return Response::success($res, null, "تم الانضمام إلى تحدي: {$challenge->title}");
    }

    // GET /gamification/stats
    public function getStats(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $user = $req->getAttribute('user');

        $totalSessions = RecitationSession::where('user_id',$user->id)->where('is_analyzed',true)->count();
        $avgAccuracy   = RecitationSession::where('user_id',$user->id)->where('is_analyzed',true)->avg('accuracy_score');
        $surahsDone    = UserProgress::where('user_id',$user->id)->where('is_completed',true)->count();
        $badgesCount   = UserBadge::where('user_id',$user->id)->count();

        return Response::success($res, [
            'user_id'          => $user->id,
            'name'             => $user->name,
            'streak_count'     => $user->streak_count,
            'longest_streak'   => $user->longest_streak,
            'total_points'     => $user->total_points,
            'total_sessions'   => $totalSessions,
            'average_accuracy' => $avgAccuracy ? round((float)$avgAccuracy, 4) : null,
            'surahs_completed' => $surahsDone,
            'badges_count'     => $badgesCount,
        ]);
    }
}
