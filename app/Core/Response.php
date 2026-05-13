<?php

declare(strict_types=1);

namespace App\Core;

use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Response as SlimResponse;

class Response
{
    public static function json(
        ResponseInterface $response,
        mixed $data,
        int $status = 200
    ): ResponseInterface {
        $payload = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $response->getBody()->write($payload);
        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }

    public static function success(
        ResponseInterface $response,
        string $message,
        mixed $data = null,
        int $status = 200
    ): ResponseInterface {
        return self::json($response, [
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $status);
    }

    public static function error(
        ResponseInterface $response,
        string $message,
        int $status = 400,
        mixed $errors = null
    ): ResponseInterface {
        $body = ['success' => false, 'message' => $message];
        if ($errors !== null) {
            $body['errors'] = $errors;
        }
        return self::json($response, $body, $status);
    }
}
