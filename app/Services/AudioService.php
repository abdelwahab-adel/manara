<?php
namespace App\Services;

class AudioService
{
    private static array $diacritics = [
        "\u{064B}","\u{064C}","\u{064D}","\u{064E}","\u{064F}",
        "\u{0650}","\u{0651}","\u{0652}","\u{0653}","\u{0654}",
        "\u{0655}","\u{0670}",
    ];

    private static array $alefVariants = [
        'أ'=>'ا','إ'=>'ا','آ'=>'ا','ٱ'=>'ا','ى'=>'ي','ة'=>'ه',
    ];

    // ── تطبيع النص العربي ──────────────────────────
    public static function normalizeArabic(string $text): string
    {
        $text = str_replace(self::$diacritics, '', $text);
        $text = strtr($text, self::$alefVariants);
        $text = str_replace("\u{0640}", '', $text);
        return trim(preg_replace('/\s+/', ' ', $text));
    }

    public static function tokenize(string $text): array
    {
        $n = self::normalizeArabic($text);
        return empty($n) ? [] : explode(' ', $n);
    }

    // ── تحويل الصوت إلى نص ─────────────────────────
    public static function transcribeAudio(string $audioPath): string
    {
        $useGoogle = filter_var($_ENV['USE_GOOGLE_STT'] ?? false, FILTER_VALIDATE_BOOLEAN);
        return $useGoogle
            ? self::transcribeWithGoogle($audioPath)
            : self::transcribeWithVosk($audioPath);
    }

    private static function transcribeWithVosk(string $audioPath): string
    {
        $script   = escapeshellarg($_ENV['VOSK_SCRIPT_PATH'] ?? 'scripts/vosk_transcribe.py');
        $model    = escapeshellarg($_ENV['VOSK_MODEL_PATH']  ?? 'models/vosk-model-ar');
        $wavPath  = self::ensureWav($audioPath);
        $wavEsc   = escapeshellarg($wavPath);

        $output = shell_exec("python3 $script --audio $wavEsc --model $model 2>/dev/null");

        if ($wavPath !== $audioPath && file_exists($wavPath)) unlink($wavPath);
        return trim($output ?? '');
    }

    private static function transcribeWithGoogle(string $audioPath): string
    {
        $credPath = $_ENV['GOOGLE_CREDENTIALS_PATH'] ?? '';
        if (!file_exists($credPath)) throw new \RuntimeException('ملف اعتماد Google غير موجود');

        $audioContent = base64_encode(file_get_contents($audioPath));
        $token = self::getGoogleToken(json_decode(file_get_contents($credPath), true));

        $ch = curl_init('https://speech.googleapis.com/v1/speech:recognize');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', "Authorization: Bearer $token"],
            CURLOPT_POSTFIELDS     => json_encode([
                'config' => ['encoding'=>'LINEAR16','sampleRateHertz'=>16000,'languageCode'=>'ar-SA'],
                'audio'  => ['content' => $audioContent],
            ]),
        ]);
        $res = json_decode(curl_exec($ch), true);
        curl_close($ch);

        return implode(' ', array_column(array_column($res['results'] ?? [], 'alternatives'), 'transcript'));
    }

    private static function getGoogleToken(array $creds): string
    {
        // في الإنتاج: استخدم مكتبة google/auth
        throw new \RuntimeException('يجب تنفيذ Google OAuth2 token');
    }

    private static function ensureWav(string $path): string
    {
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'wav') return $path;
        $wav = sys_get_temp_dir() . '/' . uniqid('manara_') . '.wav';
        exec("ffmpeg -i " . escapeshellarg($path) . " -ar 16000 -ac 1 -f wav " . escapeshellarg($wav) . " 2>/dev/null", $out, $code);
        if ($code !== 0) throw new \RuntimeException('فشل تحويل الملف الصوتي، تأكد من تثبيت ffmpeg');
        return $wav;
    }

    // ── مقارنة النصوص (LCS) ────────────────────────
    public static function compareTexts(string $original, string $recited): array
    {
        $orig = self::tokenize($original);
        $rec  = self::tokenize($recited);
        if (empty($orig)) return [[], 0.0];

        $n = count($orig); $m = count($rec);
        $dp = array_fill(0, $n+1, array_fill(0, $m+1, 0));
        for ($i=1; $i<=$n; $i++)
            for ($j=1; $j<=$m; $j++)
                $dp[$i][$j] = $orig[$i-1]===$rec[$j-1]
                    ? $dp[$i-1][$j-1]+1
                    : max($dp[$i-1][$j], $dp[$i][$j-1]);

        // Backtrack
        $raw = []; $i=$n; $j=$m;
        while ($i>0 || $j>0) {
            if ($i>0 && $j>0 && $orig[$i-1]===$rec[$j-1])
                { $raw[] = ['t'=>'eq','o'=>$orig[$i-1],'p'=>$i-1]; $i--; $j--; }
            elseif ($j>0 && ($i===0 || $dp[$i][$j-1]>=$dp[$i-1][$j]))
                { $raw[] = ['t'=>'ex','r'=>$rec[$j-1]]; $j--; }
            else
                { $raw[] = ['t'=>'ms','o'=>$orig[$i-1],'p'=>$i-1]; $i--; }
        }
        $raw = array_reverse($raw);

        $diff = []; $correct = 0;
        foreach ($raw as $item) {
            if ($item['t']==='eq') {
                $diff[] = ['word'=>$item['o'],'status'=>'correct','recited'=>null,'position'=>$item['p']];
                $correct++;
            } elseif ($item['t']==='ms') {
                $diff[] = ['word'=>$item['o'],'status'=>'missing','recited'=>null,'position'=>$item['p']];
            } else {
                $diff[] = ['word'=>$item['r'],'status'=>'extra','recited'=>null,'position'=>null];
            }
        }

        return [$diff, round($correct/count($orig), 4)];
    }

    // ── التحليل الكامل لجلسة التسميع ───────────────
    public static function analyzeRecitation(string $audioPath, array $ayahs): array
    {
        try { $transcribed = self::transcribeAudio($audioPath); }
        catch (\Exception $e) { $transcribed = ''; }

        $fullOriginal = implode(' ', array_map(
            fn($a) => self::normalizeArabic($a['text_simple'] ?? $a['text_ar']), $ayahs
        ));

        [, $overallAccuracy] = self::compareTexts($fullOriginal, $transcribed);

        $ayahResults = []; $totalW = 0; $correctW = 0;
        $tokens = self::tokenize($transcribed); $cursor = 0;

        foreach ($ayahs as $ayah) {
            $ayahText = self::normalizeArabic($ayah['text_simple'] ?? $ayah['text_ar']);
            $ayahToks = self::tokenize($ayahText);
            $count    = count($ayahToks);
            $slice    = implode(' ', array_slice($tokens, $cursor, $count + 3));
            $cursor  += $count;

            [$diffs, $score] = self::compareTexts($ayahText, $slice);
            $c = count(array_filter($diffs, fn($d) => $d['status']==='correct'));
            $totalW += $count; $correctW += $c;

            $ayahResults[] = [
                'ayah_id'       => $ayah['id'],
                'ayah_number'   => $ayah['number'],
                'original_text' => $ayah['text_ar'],
                'recited_text'  => $slice ?: null,
                'is_correct'    => $score >= 0.85,
                'score'         => $score,
                'word_diff'     => $diffs,
            ];
        }

        $wordAccuracy = $totalW > 0 ? round($correctW/$totalW, 4) : 0.0;
        $fluency      = self::calcFluency($transcribed, $fullOriginal);
        $feedback     = self::generateFeedback($wordAccuracy, $fluency, $ayahResults);
        $mistakes     = array_sum(array_map(
            fn($r) => count(array_filter($r['word_diff'], fn($d) => in_array($d['status'],['wrong','missing']))),
            $ayahResults
        ));

        return [
            'transcribed_text' => $transcribed,
            'accuracy_score'   => round($overallAccuracy, 4),
            'word_accuracy'    => $wordAccuracy,
            'fluency_score'    => round($fluency, 4),
            'feedback_ar'      => $feedback,
            'ayah_results'     => $ayahResults,
            'mistakes_count'   => $mistakes,
        ];
    }

    private static function calcFluency(string $recited, string $original): float
    {
        if (empty($recited)||empty($original)) return 0.0;
        $origLen  = count(self::tokenize($original));
        $recLen   = count(self::tokenize($recited));
        $coverage = $origLen>0 ? min($recLen/$origLen, 1.0) : 0.0;
        similar_text($recited, $original, $pct);
        return round($coverage*0.4 + ($pct/100)*0.6, 4);
    }

    private static function generateFeedback(float $acc, float $fluency, array $results): string
    {
        $pct = (int)($acc*100);
        $label = match(true) {
            $acc>=0.95 => 'ممتاز! تلاوتك دقيقة جداً',
            $acc>=0.80 => 'جيد جداً! أداؤك مقبول مع بعض الأخطاء البسيطة',
            $acc>=0.60 => 'جيد! تحتاج إلى مزيد من المراجعة',
            default    => 'تحتاج إلى تدريب أكثر على هذا الجزء',
        };
        $fb = "{$label}. نسبة الدقة: {$pct}%.";
        $weak = array_filter($results, fn($r)=>!$r['is_correct']);
        if ($weak) {
            $nums = implode('، ', array_map(fn($r)=>"الآية {$r['ayah_number']}", $weak));
            $fb .= " يُنصح بمراجعة: {$nums}.";
        }
        if ($fluency<0.7) $fb .= ' حاول تحسين طلاقة التلاوة والتدفق بين الآيات.';
        return $fb;
    }

    public static function extractMistakes(array $results, int $userId, int $sessionId): array
    {
        $out = [];
        foreach ($results as $r)
            foreach ($r['word_diff'] as $d)
                if (in_array($d['status'],['wrong','missing']))
                    $out[] = [
                        'session_id'    => $sessionId,
                        'user_id'       => $userId,
                        'ayah_id'       => $r['ayah_id'],
                        'wrong_word'    => $d['recited'] ?? '',
                        'correct_word'  => $d['word'],
                        'word_position' => $d['position'],
                        'created_at'    => date('Y-m-d H:i:s'),
                    ];
        return $out;
    }
}
