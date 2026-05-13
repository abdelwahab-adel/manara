<?php

declare(strict_types=1);

use App\Core\Database;
use App\Services\JwtService;
use App\Services\AudioService;
use App\Services\GamificationService;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Psr\Container\ContainerInterface;

return [

    // ─── Logger ───────────────────────────────────────────────
    Logger::class => function () {
        $logger = new Logger('manara');
        $logger->pushHandler(
            new StreamHandler(ROOT_PATH . '/storage/logs/app.log', Logger::DEBUG)
        );
        return $logger;
    },

    // ─── Database ─────────────────────────────────────────────
    Database::class => function () {
        return new Database();
    },

    \Illuminate\Database\Capsule\Manager::class => function (ContainerInterface $c) {
        return $c->get(Database::class)->getCapsule();
    },

    // ─── Services ─────────────────────────────────────────────
    JwtService::class => function () {
        return new JwtService(
            secret: $_ENV['JWT_SECRET'] ?? 'change-me',
            expireDays: (int)($_ENV['JWT_EXPIRE_DAYS'] ?? 7)
        );
    },

    AudioService::class => function () {
        return new AudioService(
            uploadDir: ROOT_PATH . '/' . ($_ENV['AUDIO_UPLOAD_DIR'] ?? 'uploads/audio'),
            useGoogleStt: filter_var($_ENV['USE_GOOGLE_STT'] ?? false, FILTER_VALIDATE_BOOLEAN),
            googleSttKey: $_ENV['GOOGLE_STT_KEY'] ?? ''
        );
    },

    GamificationService::class => function () {
        return new GamificationService();
    },

    // ─── Middleware ────────────────────────────────────────────
    \App\Middleware\AuthMiddleware::class => function (ContainerInterface $c) {
        return new \App\Middleware\AuthMiddleware($c->get(JwtService::class));
    },

    \App\Middleware\ErrorHandler::class => function (ContainerInterface $c) {
        return new \App\Middleware\ErrorHandler($c->get(Logger::class));
    },

    \App\Middleware\CorsMiddleware::class => function () {
        return new \App\Middleware\CorsMiddleware();
    },
];
