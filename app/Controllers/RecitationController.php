<?php
namespace App\Controllers;

use App\Core\Response;
use App\Models\{Ayah, RecitationSession, RecitationResult, UserMistake, UserProgress};
use App\Services\{AudioService, GamificationService};
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};

class RecitationController
{
    private static array $allowedTypes = [
        'audio/wav','audio/wave','audio/mpeg','audio/mp4',
        'audio/ogg','audio/webm','audio/x-wav',
    ];

    // POST /recitation/analyze
    public function analyze(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $user      = $req->getAttribute('user');
        $body      = (array)$req->getParsedBody();
        $surahId   = (int)($body['surah_id']   ?? 0);
        $ayahStart = (int)($body['ayah_start'] ?? 0);
        $ayahEnd   = (int)($body['ayah_end']   ?? 0);

        if (!$surahId || !$ayahStart || !$ayahEnd)
            return Response::error($res, 'surah_id و ayah_start و ayah_end مطلوبة');

        // Validate + save audio
        $files = $req->getUploadedFiles();
        if (empty($files['audio']))
            return Response::error($res, 'ملف الصوت مطلوب');

        $audio = $files['audio'];
        if ($audio->getError() !== UPLOAD_ERR_OK)
            return Response::error($res, 'حدث خطأ في رفع الملف');

        $mime = $audio->getClientMediaType();
        if (!in_array($mime, self::$allowedTypes))
            return Response::error($res, 'نوع الملف غير مدعوم. استخدم WAV أو MP3 أو OGG', 415);

        if ($audio->getSize() > 50 * 1024 * 1024)
            return Response::error($res, 'حجم الملف يتجاوز 50MB', 413);

        $uploadDir = $_ENV['AUDIO_UPLOAD_DIR'] ?? 'uploads/audio';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $ext      = pathinfo($audio->getClientFilename(), PATHINFO_EXTENSION) ?: 'wav';
        $filename = uniqid('rec_') . '.' . $ext;
        $filePath = $uploadDir . '/' . $filename;
        $audio->moveTo($filePath);

        // Fetch ayahs
        $ayahs = Ayah::where('surah_id', $surahId)
            ->whereBetween('number', [$ayahStart, $ayahEnd])
            ->orderBy('number')->get();

        if ($ayahs->isEmpty())
            return Response::error($res, 'لم يتم العثور على الآيات المطلوبة', 404);

        // Create session
        $session = RecitationSession::create([
            'user_id'    => $user->id,
            'surah_id'   => $surahId,
            'ayah_start' => $ayahStart,
            'ayah_end'   => $ayahEnd,
            'audio_path' => $filePath,
            'is_analyzed'=> false,
        ]);

        // Run analysis (synchronous - for async use queue)
        $ayahsData = $ayahs->map(fn($a) => [
            'id'          => $a->id,
            'number'      => $a->number,
            'text_ar'     => $a->text_ar,
            'text_simple' => $a->text_simple,
        ])->toArray();

        try {
            $result = AudioService::analyzeRecitation($filePath, $ayahsData);
            $this->saveAnalysisResult($session, $result, $user);
        } catch (\Exception $e) {
            $session->update(['feedback_ar'=>'حدث خطأ في التحليل: '.$e->getMessage(), 'is_analyzed'=>true]);
        }

        $session->refresh();
        return Response::success($res,
            ['session_id' => $session->id],
            'تم تحليل التلاوة بنجاح.',
            201
        );
    }

    // GET /recitation/feedback/{session_id}
    public function getFeedback(ServerRequestInterface $req, ResponseInterface $res, array $args): ResponseInterface
    {
        $user    = $req->getAttribute('user');
        $session = RecitationSession::where('id', $args['session_id'])
            ->where('user_id', $user->id)->first();

        if (!$session) return Response::error($res, 'جلسة التسميع غير موجودة', 404);
        if (!$session->is_analyzed) return Response::error($res, 'التحليل لا يزال جارياً', 202);

        $results = RecitationResult::where('session_id', $session->id)->get();
        $mistakes = UserMistake::where('session_id', $session->id)->count();

        $ayahResults = $results->map(fn($r) => [
            'ayah_id'       => $r->ayah_id,
            'ayah_number'   => $r->ayah_number,
            'original_text' => $r->original_text,
            'recited_text'  => $r->recited_text,
            'is_correct'    => $r->is_correct,
            'score'         => $r->score,
            'word_diff'     => $r->word_diff,
        ]);

        return Response::success($res, [
            'session_id'     => $session->id,
            'surah_id'       => $session->surah_id,
            'ayah_start'     => $session->ayah_start,
            'ayah_end'       => $session->ayah_end,
            'accuracy_score' => $session->accuracy_score,
            'word_accuracy'  => $session->word_accuracy,
            'fluency_score'  => $session->fluency_score,
            'feedback_ar'    => $session->feedback_ar,
            'ayah_results'   => $ayahResults,
            'mistakes_count' => $mistakes,
            'created_at'     => $session->created_at,
        ]);
    }

    // GET /recitation/sessions
    public function getSessions(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $user   = $req->getAttribute('user');
        $params = $req->getQueryParams();
        $query  = RecitationSession::where('user_id', $user->id);
        if (!empty($params['surah_id'])) $query->where('surah_id', $params['surah_id']);
        $sessions = $query->orderByDesc('created_at')->limit(20)->get();
        return Response::success($res, $sessions);
    }

    // GET /recitation/mistakes
    public function getMistakes(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $user   = $req->getAttribute('user');
        $params = $req->getQueryParams();
        $query  = UserMistake::where('user_id', $user->id);
        if (!empty($params['surah_id']))
            $query->whereHas('ayah', fn($q) => $q->where('surah_id', $params['surah_id']));
        $mistakes = $query->orderByDesc('created_at')->limit(50)->get();
        return Response::success($res, $mistakes);
    }

    // ── Helper ────────────────────────────────────────
    private function saveAnalysisResult(RecitationSession $session, array $result, $user): void
    {
        $session->update([
            'transcribed_text' => $result['transcribed_text'],
            'accuracy_score'   => $result['accuracy_score'],
            'word_accuracy'    => $result['word_accuracy'],
            'fluency_score'    => $result['fluency_score'],
            'feedback_ar'      => $result['feedback_ar'],
            'is_analyzed'      => true,
        ]);

        // Save per-ayah results
        foreach ($result['ayah_results'] as $ar) {
            RecitationResult::create([
                'session_id'    => $session->id,
                'ayah_id'       => $ar['ayah_id'],
                'ayah_number'   => $ar['ayah_number'],
                'original_text' => $ar['original_text'],
                'recited_text'  => $ar['recited_text'],
                'is_correct'    => $ar['is_correct'],
                'score'         => $ar['score'],
                'word_diff'     => $ar['word_diff'],
            ]);
        }

        // Save mistakes
        $mistakes = AudioService::extractMistakes($result['ayah_results'], $user->id, $session->id);
        foreach ($mistakes as $m) UserMistake::create($m);

        // Gamification
        GamificationService::updateStreak($user);

        $totalSessions = RecitationSession::where('user_id',$user->id)->where('is_analyzed',true)->count();

        // Update progress
        $progress = UserProgress::firstOrCreate(
            ['user_id'=>$user->id, 'surah_id'=>$session->surah_id],
            ['attempts'=>0,'best_score'=>0]
        );
        $progress->increment('attempts');
        if ($result['accuracy_score'] > ($progress->best_score ?? 0)) {
            $progress->best_score = $result['accuracy_score'];
        }
        $surahComplete = false;
        if ($result['accuracy_score'] >= 0.9 && !$progress->is_completed) {
            $progress->is_completed  = true;
            $progress->completed_at  = now();
            $surahComplete = true;
        }
        $progress->save();

        $correctQuizzes = \App\Models\QuizResult::where('user_id',$user->id)->where('is_correct',true)->count();

        GamificationService::checkAndAwardBadges(
            $user, $result['accuracy_score'], $surahComplete, $totalSessions, $correctQuizzes
        );

        $points = GamificationService::calcSessionPoints($result['accuracy_score']);
        GamificationService::addPoints($user, $points);
        GamificationService::updateChallenges($user, 'recitation');
    }
}
