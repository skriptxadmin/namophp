<?php

use App\Helpers\Logger;
use App\Middlewares\Globals\CorsMiddleware;
use App\Middlewares\Globals\DevelopmentTimingMiddleware;
use App\Middlewares\Globals\LoggerMiddleware;
use App\Middlewares\Globals\RateLimitMiddleware;
use Dotenv\Dotenv;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
use Slim\Factory\AppFactory;
use Slim\Routing\RouteCollectorProxy;

define('ROOT_DIR', dirname(__DIR__));
define('PUBLIC_DIR', __DIR__);

require ROOT_DIR . '/vendor/autoload.php';

// Load environment variables.
Dotenv::createImmutable(ROOT_DIR)->load();

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Asia/Kolkata');

// Start session.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Debug mode.
$debug = filter_var(
    $_ENV['APP_DEBUG'] ?? false,
    FILTER_VALIDATE_BOOLEAN
);

// Initialize Whoops.
$whoops = null;

if ($debug) {
    $whoops = new \Whoops\Run();

    $whoops->allowQuit(false);
    $whoops->writeToOutput(true);

    $handler = new \Whoops\Handler\PrettyPageHandler();
    $handler->setPageTitle('NAMO PHP - Application Error');

    $whoops->pushHandler($handler);
}

// Create Slim application.
$app = AppFactory::create();

// Handle OPTIONS requests.
$app->options('/{routes:.+}', function (
    Request $request,
    Response $response
): Response {
    return $response;
});

/**
 * Global middlewares.
 *

 */

$app->add(new CorsMiddleware());
$app->add(new RateLimitMiddleware());
$app->add(new DevelopmentTimingMiddleware());
$app->add(new LoggerMiddleware());

// Middleware.
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();

// Ajax routes.
$app->group('/ajax', function (RouteCollectorProxy $group): void {
    require ROOT_DIR . '/src/Routes/ajax.php';
});

// Web routes.
require ROOT_DIR . '/src/Routes/web.php';

// Error handling.
$errorMiddleware = $app->addErrorMiddleware($debug, true, true);

// Determine whether the request expects JSON.
$wantsJson = static function (Request $request): bool {
    $isAjax = strtolower(
        $request->getHeaderLine('X-Requested-With')
    ) === 'xmlhttprequest';

    $accept = $request->getHeaderLine('Accept');

    return $isAjax || str_contains($accept, 'application/json');
};

// Render Whoops response.
$whoopsResponse = static function (
    Throwable $exception,
    int $status
) use ($app, $whoops): Response {

    $response = $app->getResponseFactory()->createResponse();

    if ($whoops === null) {
        return $response->withStatus($status);
    }

    ob_start();

    try {
        $output = $whoops->handleException($exception);
        $html = ob_get_clean();

        if ($html === '' && is_string($output)) {
            $html = $output;
        }
    } catch (Throwable $error) {
        ob_end_clean();
        throw $error;
    }

    $response->getBody()->write($html);

    return $response
        ->withHeader('Content-Type', 'text/html; charset=UTF-8')
        ->withStatus($status);
};

// JSON error response.
$jsonError = static function (
    Response $response,
    int $status,
    string $error,
    ?string $message = null
): Response {

    $payload = ['error' => $error];

    if ($message !== null) {
        $payload['message'] = $message;
    }

    $response->getBody()->write(
        json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE)
    );

    return $response
        ->withHeader('Content-Type', 'application/json')
        ->withStatus($status);
};

// Redirect to a named web error route.
$redirectToErrorPage = static function (
    string $routeName
) use ($app): Response {

    $response = $app->getResponseFactory()->createResponse();

    $url = $app->getRouteCollector()
        ->getRouteParser()
        ->urlFor($routeName);

    return $response
        ->withHeader('Location', $url)
        ->withStatus(302);
};

// Log exception.
$logError = static function (
    Request $request,
    Throwable $exception
): void {

    $logger = new Logger('error');

    $logger->error((string) $request->getUri(), [
        'message' => $exception->getMessage(),
        'file'    => $exception->getFile(),
        'line'    => $exception->getLine(),
    ]);
};

// 404 - Route not found.
$errorMiddleware->setErrorHandler(
    HttpNotFoundException::class,
    function (
        Request $request,
        Throwable $exception,
        bool $displayErrorDetails
    ) use (
        $app,
        $debug,
        $wantsJson,
        $jsonError,
        $whoopsResponse,
        $redirectToErrorPage
    ): Response {

        if ($wantsJson($request)) {
            $response = $app->getResponseFactory()->createResponse();

            return $jsonError(
                $response,
                404,
                'Unidentified Route'
            );
        }

        if ($debug) {
            return $whoopsResponse($exception, 404);
        }

        return $redirectToErrorPage('web.404');
    }
);

// 405 - Method not allowed.
$errorMiddleware->setErrorHandler(
    HttpMethodNotAllowedException::class,
    function (
        Request $request,
        Throwable $exception,
        bool $displayErrorDetails
    ) use (
        $app,
        $debug,
        $wantsJson,
        $jsonError,
        $whoopsResponse,
        $redirectToErrorPage
    ): Response {

        if ($wantsJson($request)) {
            $response = $app->getResponseFactory()->createResponse();

            return $jsonError(
                $response,
                405,
                'Method Not Allowed'
            );
        }

        if ($debug) {
            return $whoopsResponse($exception, 405);
        }

        return $redirectToErrorPage('web.404');
    }
);

// Default application error handler.
$errorMiddleware->setDefaultErrorHandler(
    function (
        Request $request,
        Throwable $exception,
        bool $displayErrorDetails
    ) use (
        $app,
        $debug,
        $wantsJson,
        $jsonError,
        $whoopsResponse,
        $redirectToErrorPage,
        $logError
    ): Response {

        // Log exception.
        $logError($request, $exception);

        // JSON response.
        if ($wantsJson($request)) {
            $response = $app->getResponseFactory()->createResponse();

            return $jsonError(
                $response,
                500,
                'Application Error',
                $debug ? $exception->getMessage() : null
            );
        }

        // Development: Whoops.
        if ($debug) {
            return $whoopsResponse($exception, 500);
        }

        // Production: Custom 500 page.
        return $redirectToErrorPage('web.500');
    }
);

// Run application.
$app->run();