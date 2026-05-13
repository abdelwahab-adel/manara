<?php
namespace App\Core;
use Firebase\JWT\JWT as FirebaseJWT;
use Firebase\JWT\Key;

class JWT {
    private static string $secret;
    private static string $algo = 'HS256';

    public static function init(): void { self::$secret = $_ENV['JWT_SECRET'] ?? 'change-me'; }

    public static function encode(array $payload): string {
        $days = (int)($_ENV['JWT_EXPIRE_DAYS'] ?? 7);
        $payload['iat'] = time();
        $payload['exp'] = time() + ($days * 86400);
        return FirebaseJWT::encode($payload, self::$secret, self::$algo);
    }

    public static function decode(string $token): array {
        try {
            return (array) FirebaseJWT::decode($token, new Key(self::$secret, self::$algo));
        } catch (\Exception $e) {
            throw new \RuntimeException('رمز المصادقة غير صالح أو منتهي الصلاحية', 401);
        }
    }
}
