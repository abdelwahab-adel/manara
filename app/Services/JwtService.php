<?php

declare(strict_types=1);

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class JwtService
{
    private string $secret;
    private int $expireDays;
    private string $algorithm = 'HS256';

    public function __construct(string $secret, int $expireDays = 7)
    {
        $this->secret     = $secret;
        $this->expireDays = $expireDays;
    }

    public function generate(int $userId): string
    {
        $payload = [
            'iss' => 'manara-api',
            'sub' => $userId,
            'iat' => time(),
            'exp' => time() + ($this->expireDays * 86400),
        ];

        return JWT::encode($payload, $this->secret, $this->algorithm);
    }

    public function decode(string $token): object
    {
        try {
            return JWT::decode($token, new Key($this->secret, $this->algorithm));
        } catch (Exception $e) {
            throw new \RuntimeException('رمز المصادقة غير صالح أو منتهي الصلاحية', 401);
        }
    }

    public function getUserId(string $token): int
    {
        return (int)$this->decode($token)->sub;
    }
}
