<?php
/**
 * زرع بيانات أولية: سورة الفاتحة + مراحل + اختبارات + تحديات
 * التشغيل: php database/seed.php
 */
require __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

use App\Core\Database;
use Illuminate\Database\Capsule\Manager as Capsule;

Database::init();
$db = Capsule::connection();

if ($db->table('surahs')->exists()) {
    echo "البيانات موجودة مسبقاً، يتم تجاوز الزرع.\n";
    exit(0);
}

echo "🌱 زرع بيانات سورة الفاتحة...\n\n";

// ── Surah Al-Fatiha ──────────────────────────────────
$surahId = $db->table('surahs')->insertGetId([
    'number'           => 1,
    'name_ar'          => 'الفاتحة',
    'name_en'          => 'Al-Fatiha',
    'total_ayahs'      => 7,
    'revelation_type'  => 'makki',
    'order_revealed'   => 5,
    'description'      => 'أم القرآن وأم الكتاب، تُقرأ في كل ركعة صلاة',
]);

// ── Ayahs ────────────────────────────────────────────
$ayahs = [
    [1, 'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ',
        'بسم الله الرحمن الرحيم',
        'أبدأ بذكر اسم الله مستعيناً به، وهو المتصف بالرحمة الواسعة.',
        json_encode(['الرَّحْمَٰنِ'=>'ذو الرحمة الواسعة','الرَّحِيمِ'=>'دائم الرحمة بالمؤمنين'], JSON_UNESCAPED_UNICODE)],

    [2, 'الْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ',
        'الحمد لله رب العالمين',
        'الثناء الكامل والشكر الدائم لله وحده، مالك جميع الخلق ومربيهم.',
        json_encode(['الْحَمْدُ'=>'الثناء الكامل','الْعَالَمِينَ'=>'كل ما سوى الله'], JSON_UNESCAPED_UNICODE)],

    [3, 'الرَّحْمَٰنِ الرَّحِيمِ',
        'الرحمن الرحيم',
        'ذو الرحمة الواسعة الشاملة في الدنيا، والخاصة بالمؤمنين في الآخرة.',
        null],

    [4, 'مَالِكِ يَوْمِ الدِّينِ',
        'مالك يوم الدين',
        'المتصرف وحده في يوم القيامة، يوم الحساب والجزاء.',
        json_encode(['الدِّينِ'=>'الحساب والجزاء'], JSON_UNESCAPED_UNICODE)],

    [5, 'إِيَّاكَ نَعْبُدُ وَإِيَّاكَ نَسْتَعِينُ',
        'اياك نعبد واياك نستعين',
        'نخصك وحدك بالعبادة، ونطلب منك وحدك المعونة على أمورنا.',
        json_encode(['نَعْبُدُ'=>'نطيع ونذل','نَسْتَعِينُ'=>'نطلب العون'], JSON_UNESCAPED_UNICODE)],

    [6, 'اهْدِنَا الصِّرَاطَ الْمُسْتَقِيمَ',
        'اهدنا الصراط المستقيم',
        'دلّنا وأرشدنا إلى الطريق الواضح المستقيم الموصل إليك.',
        json_encode(['الصِّرَاطَ'=>'الطريق الواضح'], JSON_UNESCAPED_UNICODE)],

    [7, 'صِرَاطَ الَّذِينَ أَنْعَمْتَ عَلَيْهِمْ غَيْرِ الْمَغْضُوبِ عَلَيْهِمْ وَلَا الضَّالِّينَ',
        'صراط الذين انعمت عليهم غير المغضوب عليهم ولا الضالين',
        'طريق من أنعمت عليهم من النبيين والصديقين والشهداء، لا طريق من غضبت عليهم ولا الضالين.',
        json_encode(['الْمَغْضُوبِ'=>'من استحق الغضب','الضَّالِّينَ'=>'من ضلوا عن الحق'], JSON_UNESCAPED_UNICODE)],
];

$ayahIds = [];
foreach ($ayahs as [$num, $text, $simple, $tafseer, $gharib]) {
    $ayahIds[$num] = $db->table('ayahs')->insertGetId([
        'surah_id'    => $surahId,
        'number'      => $num,
        'text_ar'     => $text,
        'text_simple' => $simple,
        'tafseer'     => $tafseer,
        'gharib_words'=> $gharib,
    ]);
}
echo "✅ تم إضافة 7 آيات\n";

// ── Learning Stages ──────────────────────────────────
$stage1 = $db->table('learning_stages')->insertGetId([
    'surah_id'=>$surahId,'stage_number'=>1,'title'=>'البسملة والحمد',
    'ayah_start'=>1,'ayah_end'=>2,'points_reward'=>15,
    'description'=>'تعلم أول آيتين من سورة الفاتحة',
]);
$stage2 = $db->table('learning_stages')->insertGetId([
    'surah_id'=>$surahId,'stage_number'=>2,'title'=>'صفات الله ويوم الدين',
    'ayah_start'=>3,'ayah_end'=>4,'points_reward'=>15,
    'description'=>'الرحمة والملك في يوم الدين',
]);
$stage3 = $db->table('learning_stages')->insertGetId([
    'surah_id'=>$surahId,'stage_number'=>3,'title'=>'الدعاء والهداية',
    'ayah_start'=>5,'ayah_end'=>7,'points_reward'=>20,
    'description'=>'الآيات الختامية والدعاء',
]);
echo "✅ تم إضافة 3 مراحل تعليمية\n";

// ── Quizzes ──────────────────────────────────────────
$quizzes = [
    [$stage1, 'ما معنى كلمة "الرَّحْمَٰنِ"؟',
        ['المنتقم','ذو الرحمة الواسعة','المالك','الهادي'], 1,
        'الرحمن من أسماء الله الحسنى، يدل على الرحمة الواسعة الشاملة لجميع الخلق.', 10],

    [$stage1, '"الحمد لله" تعني:',
        ['الشكر لله فقط','الثناء الكامل لله','الدعاء لله','العبادة لله'], 1,
        'الحمد هو الثناء الكامل المتضمن للشكر والمحبة والتعظيم.', 10],

    [$stage2, 'ما معنى "يوم الدين"؟',
        ['يوم الجمعة','يوم الميلاد','يوم القيامة والحساب','يوم العيد'], 2,
        'يوم الدين هو يوم القيامة حين يجازي الله الناس بأعمالهم.', 10],

    [$stage2, 'كم مرة تُقرأ الفاتحة في الصلوات الخمس؟',
        ['10 مرات','15 مرة','17 مرة','20 مرة'], 2,
        'تُقرأ الفاتحة في كل ركعة، والصلوات الخمس لها 17 ركعة.', 10],

    [$stage3, 'من هم "الذين أنعمت عليهم"؟',
        ['الأغنياء','النبيون والصديقون والشهداء','العلماء فقط','الحكام'], 1,
        'هم النبيون والصديقون والشهداء والصالحون كما في سورة النساء آية 69.', 15],

    [$stage3, 'ما المقصود بـ "الصراط المستقيم"؟',
        ['طريق الجنة فقط','الطريق المؤدي لرضا الله','طريق العلم','طريق الغنى'], 1,
        'هو الإسلام، الطريق الواضح المؤدي إلى رضا الله ورحمته.', 15],
];

foreach ($quizzes as [$stageId, $q, $choices, $correct, $exp, $pts]) {
    $db->table('quizzes')->insert([
        'stage_id'             => $stageId,
        'question'             => $q,
        'choices'              => json_encode($choices, JSON_UNESCAPED_UNICODE),
        'correct_answer_index' => $correct,
        'explanation'          => $exp,
        'points'               => $pts,
    ]);
}
echo "✅ تم إضافة 6 اختبارات\n";

// ── Challenges ───────────────────────────────────────
$challenges = [
    ['تحدي الأيام الثلاثة',  'سمّع يومياً ٣ أيام متتالية',       'daily',   3,  30,  'streak_3'],
    ['تحدي الأسبوع',          'سمّع يومياً ٧ أيام متتالية',        'weekly',  7,  100, 'streak_7'],
    ['تحدي الشهر الذهبي',    'سمّع يومياً ٣٠ يوماً متتالية',      'special', 30, 500, 'streak_30'],
    ['تحدي الإتقان',          'احصل على دقة ٩٠٪ في ٣ جلسات',     'special', 3,  75,  null],
    ['تحدي الاختبارات',      'أجب على ١٠ اختبارات بشكل صحيح',    'special', 10, 60,  'quiz_master'],
];

foreach ($challenges as [$title, $desc, $type, $target, $pts, $badge]) {
    $db->table('challenges')->insert([
        'title'          => $title,
        'description'    => $desc,
        'challenge_type' => $type,
        'target_value'   => $target,
        'points_reward'  => $pts,
        'badge_reward'   => $badge,
        'is_active'      => true,
        'created_at'     => now(),
        'updated_at'     => now(),
    ]);
}
echo "✅ تم إضافة 5 تحديات\n";

echo "\n🎉 تم زرع البيانات بنجاح!\n";
