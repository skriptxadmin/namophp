<?php

namespace App\Middlewares\Globals;

use App\Helpers\Logger;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

class LoggerMiddleware implements MiddlewareInterface
{
    public function process(Request $request, RequestHandler $handler): Response
    {
        $logger = new Logger('access');

        $uri = (string) $request->getUri();

        if ($uri !== '') {
            $context = [];

            if (!empty($_SESSION['username'])) {
                $context['user'] = $_SESSION['username'];
            }

            $logger->access($uri, $context);
        }

        return $handler->handle($request);
    }
}
