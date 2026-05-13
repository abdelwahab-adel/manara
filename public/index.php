<?php
declare(strict_types=1);

use App\Core\{Database, JWT};
use App\Middleware\CorsMiddleware;
use DI\Container;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

// ── Load .env ────────────────────────────────────────
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

// ── Init Database & JWT ───────────────────────────────
Database::init();
JWT::init();

// ── Create App ────────────────────────────────────────
$container = new Container();
AppFactory::setContainer($container);
$app = AppFactory::create();

// ── Middleware ────────────────────────────────────────
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->add(new CorsMiddleware());

$errorMiddleware = $app->addErrorMiddleware(
    (bool)($_ENV['APP_ENV'] === 'development'),
    true,
    true
);

// Custom error handler
$errorMiddleware->setDefaultErrorHandler(function (
    \Psr\Http\Message\ServerRequestInterface $request,
    \Throwable $exception,
    bool $displayErrorDetails
) use ($app) {
    $statusCode = $exception->getCode() >= 400 && $exception->getCode() < 600
        ? $exception->getCode()
        : 500;

    $response = $app->getResponseFactory()->createResponse();
    $response->getBody()->write(json_encode([
        'success' => false,
        'message' => $exception->getMessage() ?: 'حدث خطأ في الخادم',
    ], JSON_UNESCAPED_UNICODE));

    return $response
        ->withHeader('Content-Type', 'application/json; charset=utf-8')
        ->withStatus($statusCode);
});

// ── Routes ────────────────────────────────────────────
$routes = require __DIR__ . '/../routes/api.php';
$routes($app);

// ── Root ─────────────────────────────────────────────
$app->get('/', function ($req, $res) {
    $res->getBody()->write(json_encode([
        'app'     => 'منارة - Manara API',
        'version' => '1.0.0',
        'message' => 'مرحباً بك في منصة منارة لحفظ القرآن الكريم',
        'docs'    => '/docs',
    ], JSON_UNESCAPED_UNICODE));
    return $res->withHeader('Content-Type', 'application/json; charset=utf-8');
});

$app->get('/health', function ($req, $res) {
    $res->getBody()->write(json_encode(['status'=>'healthy','app'=>'Manara']));
    return $res->withHeader('Content-Type', 'application/json; charset=utf-8');
});

$app->options('/{routes:.+}', function ($req, $res) { return $res; });

$app->run();
