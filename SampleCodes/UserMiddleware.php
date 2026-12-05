<?php

namespace App\Middlewares\Web;

use App\Helpers\DB;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Routing\RouteContext;

class UserMiddleware implements MiddlewareInterface
{
    private ?array $args;

    public function __construct(?array $args = null)
    {
        $this->args = $args;
    }

    public function process(Request $request, RequestHandler $handler): Response
    {
        $userId = $_SESSION['user_id'] ?? null;

        if (empty($userId)) {
            $routeParser = RouteContext::fromRequest($request)->getRouteParser();
            $url = $routeParser->urlFor('web.login');
            $uri = (string) $request->getUri();

            return $handler->handle($request)
                ->withHeader('Location', $url . '?redirect=' . urlencode($uri))
                ->withStatus(302);
        }

        $db = new DB();

        $join = [
            '[>]roles(r)' => ['u.role_id' => 'id'],
        ];

        $select = [
            'r.name(role)',
            'u.id',
            'u.username',
            'u.blocked_at',
        ];

        $user = $db->db->get(
            'users(u)',
            $join,
            $select,
            ['u.id' => $userId]
        );

        if (!$user) {
            $routeParser = RouteContext::fromRequest($request)->getRouteParser();
            $url = $routeParser->urlFor('web.404');

            return $handler->handle($request)
                ->withHeader('Location', $url)
                ->withStatus(302);
        }

        if (!empty($this->args)) {
            $role = $user['role'];

            if (empty($role) || !in_array($role, $this->args, true)) {
                $routeParser = RouteContext::fromRequest($request)->getRouteParser();
                $url = $routeParser->urlFor('web.404');

                return $handler->handle($request)
                    ->withHeader('Location', $url)
                    ->withStatus(302);
            }
        }

        if ($user['blocked_at']) {
            $routeParser = RouteContext::fromRequest($request)->getRouteParser();
            $url = $routeParser->urlFor('web.404');

            return $handler->handle($request)
                ->withHeader('Location', $url)
                ->withStatus(302);
        }

        $request = $request->withAttribute('user_id', $user['id']);

        return $handler->handle($request);
    }
}
