<?php
namespace App\Controllers;

use App\Core\{JWT, Response};
use App\Models\User;
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};

class AuthController
{
    // ── تسجيل مستخدم جديد ──────────────────────────
    public function register(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $body = (array)$req->getParsedBody();
        $name  = trim($body['name']  ?? '');
        $email = trim($body['email'] ?? '');
        $phone = trim($body['phone'] ?? '');
        $pass  = $body['password']   ?? '';

        if (empty($name))              return Response::error($res, 'الاسم مطلوب');
        if (empty($email) && empty($phone)) return Response::error($res, 'يجب توفير بريد إلكتروني أو رقم هاتف');

        if ($email && User::where('email', $email)->exists())
            return Response::error($res, 'البريد الإلكتروني مسجل مسبقاً');
        if ($phone && User::where('phone', $phone)->exists())
            return Response::error($res, 'رقم الهاتف مسجل مسبقاً');

        $otp     = self::generateOtp();
        $expires = date('Y-m-d H:i:s', strtotime('+' . ($_ENV['OTP_EXPIRE_MINUTES']??10) . ' minutes'));

        $user = User::create([
            'name'           => $name,
            'email'          => $email ?: null,
            'phone'          => $phone ?: null,
            'password_hash'  => $pass ? password_hash($pass, PASSWORD_BCRYPT) : null,
            'otp_code'       => $otp,
            'otp_expires_at' => $expires,
            'is_verified'    => false,
            'is_active'      => true,
            'streak_count'   => 0,
            'longest_streak' => 0,
            'total_points'   => 0,
        ]);

        self::sendOtp($email ?: $phone, $otp);

        return Response::success($res,
            ['user_id' => $user->id],
            'تم التسجيل بنجاح. تحقق من رمز OTP المرسل إليك.',
            201
        );
    }

    // ── التحقق من OTP ────────────────────────────────
    public function verifyOtp(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $body       = (array)$req->getParsedBody();
        $identifier = trim($body['identifier'] ?? '');
        $otp        = trim($body['otp_code']   ?? '');

        if (empty($identifier) || empty($otp))
            return Response::error($res, 'المعرّف ورمز OTP مطلوبان');

        $user = self::findByIdentifier($identifier);
        if (!$user) return Response::error($res, 'المستخدم غير موجود', 404);

        if ($user->otp_code !== $otp)
            return Response::error($res, 'رمز OTP غير صحيح');

        if (strtotime($user->otp_expires_at) < time())
            return Response::error($res, 'رمز OTP منتهي الصلاحية');

        $user->update(['is_verified'=>true, 'otp_code'=>null, 'otp_expires_at'=>null]);
        $token = JWT::encode(['sub' => $user->id]);

        return Response::success($res, [
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user_id'      => $user->id,
            'name'         => $user->name,
        ]);
    }

    // ── إعادة إرسال OTP ─────────────────────────────
    public function resendOtp(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $body       = (array)$req->getParsedBody();
        $identifier = trim($body['identifier'] ?? '');

        $user = self::findByIdentifier($identifier);
        if (!$user) return Response::error($res, 'المستخدم غير موجود', 404);

        $otp     = self::generateOtp();
        $expires = date('Y-m-d H:i:s', strtotime('+' . ($_ENV['OTP_EXPIRE_MINUTES']??10) . ' minutes'));
        $user->update(['otp_code'=>$otp, 'otp_expires_at'=>$expires]);

        self::sendOtp($identifier, $otp);
        return Response::success($res, null, 'تم إرسال رمز OTP جديد');
    }

    // ── تسجيل الدخول ─────────────────────────────────
    public function login(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $body       = (array)$req->getParsedBody();
        $identifier = trim($body['identifier'] ?? '');
        $password   = $body['password'] ?? '';
        $otp        = trim($body['otp_code'] ?? '');

        $user = self::findByIdentifier($identifier);
        if (!$user) return Response::error($res, 'بيانات الدخول غير صحيحة', 401);

        if (!$user->is_verified)
            return Response::error($res, 'الحساب غير مُفعَّل. تحقق من رمز OTP', 403);

        if (!empty($password)) {
            if (!$user->password_hash || !password_verify($password, $user->password_hash))
                return Response::error($res, 'كلمة المرور غير صحيحة', 401);
        } elseif (!empty($otp)) {
            if ($user->otp_code !== $otp)
                return Response::error($res, 'رمز OTP غير صحيح', 401);
            if (strtotime($user->otp_expires_at) < time())
                return Response::error($res, 'رمز OTP منتهي الصلاحية', 401);
            $user->update(['otp_code'=>null,'otp_expires_at'=>null]);
        } else {
            return Response::error($res, 'يجب توفير كلمة المرور أو رمز OTP', 400);
        }

        $token = JWT::encode(['sub' => $user->id]);
        return Response::success($res, [
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user_id'      => $user->id,
            'name'         => $user->name,
        ]);
    }

    // ── بيانات المستخدم الحالي ───────────────────────
    public function me(ServerRequestInterface $req, ResponseInterface $res): ResponseInterface
    {
        $user = $req->getAttribute('user');
        return Response::success($res, [
            'id'             => $user->id,
            'name'           => $user->name,
            'email'          => $user->email,
            'phone'          => $user->phone,
            'is_verified'    => $user->is_verified,
            'streak_count'   => $user->streak_count,
            'longest_streak' => $user->longest_streak,
            'total_points'   => $user->total_points,
            'created_at'     => $user->created_at,
        ]);
    }

    // ── Helpers ──────────────────────────────────────
    private static function generateOtp(int $len = 6): string
    {
        return str_pad((string)random_int(0, (int)str_repeat('9',$len)), $len, '0', STR_PAD_LEFT);
    }

    private static function findByIdentifier(string $id): ?User
    {
        return User::where('email', $id)->orWhere('phone', $id)->first();
    }

    private static function sendOtp(string $to, string $otp): void
    {
        // TODO: Twilio SMS / SendGrid email
        error_log("[OTP] إرسال {$otp} إلى {$to}");
    }
}
