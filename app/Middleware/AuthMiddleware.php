<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Response;
use App\Services\JwtService;
use Illuminate\Database\Capsule\Manager as DB;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response as SlimResponse;

class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(private JwtService $jwt) {}

    public function process(
        ServerRequestInterface  $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $authHeader = $request->getHeaderLine('Authorization');

        if (!str_starts_with($authHeader, 'Bearer ')) {
            return Response::error(new SlimResponse(), 'يجب توفير رمز المصادقة', 401);
        }

        $token = substr($authHeader, 7);

        try {
            $userId = $this->jwt->getUserId($token);
        } catch (\RuntimeException) {
            return Response::error(new SlimResponse(), 'رمز المصادقة غير صالح أو منتهي الصلاحية', 401);
        }

        $user = DB::table('users')
            ->where('id', $userId)
            ->where('is_active', true)
            ->first();

        if (!$user) {
            return Response::error(new SlimResponse(), 'المستخدم غير موجود', 401);
        }

        $request = $request->withAttribute('user', $user);
        $request = $request->withAttribute('user_id', $userId);

        return $handler->handle($request);
    }
}
