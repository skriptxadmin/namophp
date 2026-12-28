<?php

namespace App\Middlewares\Ajax;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

class GuestMiddleware implements MiddlewareInterface
{
    public function process(Request $request, RequestHandler $handler): Response
    {
        if (!empty($_SESSION['username'])) {
            $response = new SlimResponse();

            $payload = json_encode([
                'error' => 'You are not authorized to access this route.'
            ]);

            $response->getBody()->write($payload);

            return $response
                ->withHeader('Content-Type', 'application/json; charset=utf-8')
                ->withStatus(403);
        }

        return $handler->handle($request);
    }
}