<?php
use App\Controllers\{AuthController, QuranController, RecitationController, GamificationController};
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {

    // ── Public: Auth ─────────────────────────────────
    $app->group('/auth', function (RouteCollectorProxy $g) {
        $g->post('/register',     [AuthController::class, 'register']);
        $g->post('/otp/verify',   [AuthController::class, 'verifyOtp']);
        $g->post('/otp/resend',   [AuthController::class, 'resendOtp']);
        $g->post('/login',        [AuthController::class, 'login']);
    });

    // ── Public: Quran content (no auth needed to browse) ─
    $app->group('/quran', function (RouteCollectorProxy $g) {
        $g->get('/surahs',                    [QuranController::class, 'listSurahs']);
        $g->get('/surahs/{id:[0-9]+}',        [QuranController::class, 'getSurah']);
        $g->get('/surahs/{id:[0-9]+}/ayahs',  [QuranController::class, 'getAyahs']);
        $g->get('/surahs/{id:[0-9]+}/stages', [QuranController::class, 'getStages']);
        $g->get('/stages/{id:[0-9]+}',        [QuranController::class, 'getStage']);
        $g->get('/ayahs/{id:[0-9]+}',         [QuranController::class, 'getAyah']);
    });

    // ── Protected routes ─────────────────────────────
    $app->group('', function (RouteCollectorProxy $g) {

        // Auth/Me
        $g->get('/auth/me', [AuthController::class, 'me']);

        // Progress
        $g->get('/quran/progress', [QuranController::class, 'getProgress']);

        // Recitation
        $g->post('/recitation/analyze',                          [RecitationController::class, 'analyze']);
        $g->get('/recitation/feedback/{session_id:[0-9]+}',      [RecitationController::class, 'getFeedback']);
        $g->get('/recitation/sessions',                          [RecitationController::class, 'getSessions']);
        $g->get('/recitation/mistakes',                          [RecitationController::class, 'getMistakes']);

        // Gamification
        $g->get('/gamification/stages/{stage_id:[0-9]+}/quizzes', [GamificationController::class, 'getQuizzes']);
        $g->post('/gamification/quiz/submit',                      [GamificationController::class, 'submitQuiz']);
        $g->get('/gamification/badges',                            [GamificationController::class, 'getBadges']);
        $g->get('/gamification/challenges',                        [GamificationController::class, 'getChallenges']);
        $g->post('/gamification/challenges/{id:[0-9]+}/join',      [GamificationController::class, 'joinChallenge']);
        $g->get('/gamification/stats',                             [GamificationController::class, 'getStats']);

    })->add(new AuthMiddleware());
};
