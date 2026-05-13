<?php
namespace App\Controllers;

use App\Core\Response;
use App\Models\{Surah, Ayah, LearningStage, UserProgress};
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};

class QuranController
{
    // GET /quran/surahs
    public function listSurahs(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $surahs = Surah::orderBy('number')->get();
        return Response::success($res, $surahs);
    }

    // GET /quran/surahs/{id}
    public function getSurah(ServerRequestInterface $req, ResponseInterface $res, array $args): ResponseInterface
    {
        $surah = Surah::with(['ayahs','learningStages'])->find($args['id']);
        if (!$surah) return Response::error($res, 'السورة غير موجودة', 404);
        return Response::success($res, $surah);
    }

    // GET /quran/surahs/{id}/ayahs
    public function getAyahs(ServerRequestInterface $req, ResponseInterface $res, array $args): ResponseInterface
    {
        $params = $req->getQueryParams();
        $query  = Ayah::where('surah_id', $args['id']);
        if (!empty($params['start'])) $query->where('number', '>=', (int)$params['start']);
        if (!empty($params['end']))   $query->where('number', '<=', (int)$params['end']);
        return Response::success($res, $query->orderBy('number')->get());
    }

    // GET /quran/ayahs/{id}
    public function getAyah(ServerRequestInterface $req, ResponseInterface $res, array $args): ResponseInterface
    {
        $ayah = Ayah::find($args['id']);
        if (!$ayah) return Response::error($res, 'الآية غير موجودة', 404);
        return Response::success($res, $ayah);
    }

    // GET /quran/surahs/{id}/stages
    public function getStages(ServerRequestInterface $req, ResponseInterface $res, array $args): ResponseInterface
    {
        $stages = LearningStage::where('surah_id', $args['id'])->orderBy('stage_number')->get();
        return Response::success($res, $stages);
    }

    // GET /quran/stages/{id}
    public function getStage(ServerRequestInterface $req, ResponseInterface $res, array $args): ResponseInterface
    {
        $stage = LearningStage::find($args['id']);
        if (!$stage) return Response::error($res, 'المرحلة غير موجودة', 404);

        $ayahs = Ayah::where('surah_id', $stage->surah_id)
            ->whereBetween('number', [$stage->ayah_start, $stage->ayah_end])
            ->orderBy('number')->get();

        $data = $stage->toArray();
        $data['ayahs'] = $ayahs;
        return Response::success($res, $data);
    }

    // GET /quran/progress
    public function getProgress(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $user     = $req->getAttribute('user');
        $progress = UserProgress::with(['surah','stage'])->where('user_id', $user->id)->get();

        $result = $progress->map(fn($p) => [
            'surah_id'     => $p->surah_id,
            'surah_name'   => $p->surah?->name_ar,
            'stage_id'     => $p->stage_id,
            'stage_number' => $p->stage?->stage_number,
            'is_completed' => $p->is_completed,
            'best_score'   => $p->best_score,
            'attempts'     => $p->attempts,
            'completed_at' => $p->completed_at,
        ]);

        return Response::success($res, $result);
    }
}
