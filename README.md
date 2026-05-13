# 🕌 منارة - Manara API (PHP)

منصة تفاعلية لحفظ القرآن الكريم | **PHP 8.2 + Slim 4 + MySQL + Vosk**

---

## 🏗️ هيكل المشروع

```
manara-php/
├── app/
│   ├── Controllers/
│   │   ├── AuthController.php         # تسجيل + OTP + تسجيل دخول
│   │   ├── QuranController.php        # السور والآيات والمراحل
│   │   ├── RecitationController.php   # التسميع وتحليل الصوت
│   │   └── GamificationController.php # الاختبارات والأوسمة والتحديات
│   ├── Core/
│   │   ├── Database.php               # Eloquent ORM
│   │   ├── JWT.php                    # firebase/php-jwt
│   │   └── Response.php               # JSON responses
│   ├── Middleware/
│   │   ├── AuthMiddleware.php          # JWT حماية المسارات
│   │   └── CorsMiddleware.php          # CORS headers
│   ├── Models/                         # Eloquent Models (12 نموذج)
│   └── Services/
│       ├── AudioService.php            # Vosk STT + مقارنة عربية LCS
│       └── GamificationService.php     # ستريك + أوسمة + تحديات
├── database/
│   ├── migrate.php                     # إنشاء الجداول
│   └── seed.php                        # البيانات الأولية
├── routes/api.php                      # جميع المسارات
├── scripts/vosk_transcribe.py          # جسر Python/Vosk
├── public/index.php                    # نقطة الدخول
├── docker-compose.yml
└── Dockerfile
```

---

## ⚡ تشغيل المشروع

### المتطلبات
- PHP 8.1+  |  Composer  |  MySQL 8.0+  |  ffmpeg  |  Python3 + Vosk

```bash
# 1. تثبيت المكتبات
composer install

# 2. إعداد البيئة
cp .env.example .env
# عدّل بيانات قاعدة البيانات في .env

# 3. إنشاء قاعدة البيانات
mysql -u root -p -e "CREATE DATABASE manara_db CHARACTER SET utf8mb4;"

# 4. تشغيل migrations
php database/migrate.php

# 5. زرع البيانات الأولية
php database/seed.php

# 6. تحميل نموذج Vosk العربي
mkdir -p models
wget https://alphacephei.com/vosk/models/vosk-model-ar-mgb2-0.4.zip
unzip vosk-model-ar-mgb2-0.4.zip -d models/
mv models/vosk-model-ar-mgb2-0.4 models/vosk-model-ar
pip3 install vosk

# 7. تشغيل السيرفر
composer start
# أو: php -S 0.0.0.0:8000 -t public
```

### Docker (أسرع)
```bash
docker-compose up -d
docker-compose exec api php database/migrate.php
docker-compose exec api php database/seed.php
```

---

## 📡 API Endpoints

| Method | Endpoint | الوصف | Auth |
|--------|----------|-------|------|
| POST | `/auth/register` | تسجيل جديد | ❌ |
| POST | `/auth/otp/verify` | تأكيد OTP | ❌ |
| POST | `/auth/otp/resend` | إعادة OTP | ❌ |
| POST | `/auth/login` | تسجيل دخول | ❌ |
| GET | `/auth/me` | بياناتي | ✅ |
| GET | `/quran/surahs` | قائمة السور | ❌ |
| GET | `/quran/surahs/{id}` | تفاصيل سورة | ❌ |
| GET | `/quran/surahs/{id}/ayahs` | آيات سورة | ❌ |
| GET | `/quran/surahs/{id}/stages` | المراحل التعليمية | ❌ |
| GET | `/quran/stages/{id}` | مرحلة مع آياتها | ❌ |
| GET | `/quran/progress` | تقدمي | ✅ |
| POST | `/recitation/analyze` | رفع وتحليل التلاوة | ✅ |
| GET | `/recitation/feedback/{id}` | نتائج الجلسة | ✅ |
| GET | `/recitation/sessions` | سجل الجلسات | ✅ |
| GET | `/recitation/mistakes` | أخطائي | ✅ |
| GET | `/gamification/stages/{id}/quizzes` | اختبارات مرحلة | ✅ |
| POST | `/gamification/quiz/submit` | إرسال إجابات | ✅ |
| GET | `/gamification/badges` | أوسمتي | ✅ |
| GET | `/gamification/challenges` | التحديات | ✅ |
| POST | `/gamification/challenges/{id}/join` | انضمام لتحدي | ✅ |
| GET | `/gamification/stats` | إحصائياتي | ✅ |

---

## 🎙️ مثال: تحليل التلاوة

```bash
curl -X POST http://localhost:8000/recitation/analyze \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "surah_id=1" \
  -F "ayah_start=1" \
  -F "ayah_end=3" \
  -F "audio=@tilawa.wav"
```

**الاستجابة:**
```json
{
  "success": true,
  "data": {
    "session_id": 5,
    "accuracy_score": 0.87,
    "word_accuracy": 0.89,
    "fluency_score": 0.82,
    "feedback_ar": "جيد جداً! نسبة الدقة: 87%.",
    "ayah_results": [
      {
        "ayah_number": 1,
        "is_correct": true,
        "score": 0.95,
        "word_diff": [
          {"word":"بسم","status":"correct"},
          {"word":"الله","status":"correct"},
          {"word":"الرحمن","status":"correct"},
          {"word":"الرحيم","status":"correct"}
        ]
      }
    ]
  }
}
```

---

## 🏆 الأوسمة

| الوسام | الشرط |
|--------|-------|
| أول تلاوة | أول جلسة |
| ٣ أيام متتالية | ستريك 3 |
| أسبوع الإتقان | ستريك 7 |
| شهر الحافظ | ستريك 30 |
| تلاوة مثالية | دقة ≥ 98٪ |
| سورة مكتملة | إتمام سورة |
| سيد الاختبارات | 10 إجابات صحيحة |
