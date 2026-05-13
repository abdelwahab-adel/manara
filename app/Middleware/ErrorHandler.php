<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Response;
use Monolog\Logger;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpException;
use Slim\Psr7\Response as SlimResponse;
use Throwable;

class ErrorHandler
{
    public function __construct(private Logger $logger) {}

    public function __invoke(
        ServerRequestInterface $request,
        Throwable              $exception,
        bool                   $displayErrorDetails,
        bool                   $logErrors,
        bool                   $logErrorDetails
    ): ResponseInterface {
        $status  = 500;
        $message = 'حدث خطأ في الخادم';

        if ($exception instanceof HttpException) {
            $status  = $exception->getCode();
            $message = $exception->getMessage();
        } elseif ($exception instanceof \RuntimeException) {
            $status  = $exception->getCode() ?: 400;
            $message = $exception->getMessage();
        }

        if ($logErrors) {
            $this->logger->error($exception->getMessage(), [
                'file'  => $exception->getFile(),
                'line'  => $exception->getLine(),
                'trace' => $displayErrorDetails ? $exception->getTraceAsString() : '',
            ]);
        }

        $response = new SlimResponse();

        if ($displayErrorDetails) {
            return Response::json($response, [
                'success' => false,
                'message' => $message,
                'details' => $exception->getMessage(),
                'file'    => $exception->getFile(),
                'line'    => $exception->getLine(),
            ], $status > 0 ? $status : 500);
        }

        return Response::error($response, $message, $status > 0 ? $status : 500);
    }
}
