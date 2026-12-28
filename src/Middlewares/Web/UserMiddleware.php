<?php

namespace App\Middlewares\Web;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Routing\RouteContext;
use App\Models\User;
use App\Models\Role;

class UserMiddleware implements MiddlewareInterface
{
    private ?array $args;

    public function __construct(?array $args = [])
    {
        $this->args = $args;
    }

    public function process(Request $request, RequestHandler $handler): Response
    {
        $username = $_SESSION['username'] ?? null;


        if (empty($username)) {
            return $this->throwError($request, $handler);
        }
        $model = new User;

        $userWhere = [
            'username' => $username,
            'active' => 1
        ];

        if (!empty($this->args)) {
            $roleModel = new Role;
            $roleWhere = [
                'OR' => [
                    'name' => $this->args,
                    'slug' => $this->args
                ],
                'active' => 1
            ];
            $role_ids = $roleModel->select($roleWhere, 'id');

            if (empty($role_ids)) {
                return $this->throwError($request, $handler);
            }

            $userWhere['role_id'] = $role_ids;
        }

        $userId = $model->get($userWhere, 'id');

        if (empty($userId)) {
            return $this->throwError($request, $handler);
        }



        $request = $request->withAttribute('user_id', $userId);

        return $handler->handle($request);
    }

    private function throwError(Request $request, RequestHandler $handler)
    {
        if ($_SESSION['username']) {
            $_SESSION = [];

            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();

                setcookie(session_name(), '', [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'],
                ]);
            }

            session_destroy();
        }
        $routeParser = RouteContext::fromRequest($request)->getRouteParser();
        $url = $routeParser->urlFor('web.guest.login');
        $uri = (string) $request->getUri();

        return $handler->handle($request)
            ->withHeader('Location', $url . '?redirect=' . urlencode($uri))
            ->withStatus(302);
    }
}
