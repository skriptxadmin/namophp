<?php

namespace App\Middlewares\Ajax;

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
           $response = $handler->handle($request);
            $data = [
                'error' => 'You are not authorized to access this route.'
            ];
            $status = 422;
            $payload = json_encode(
                $data,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            $response->getBody()->write($payload ?: '');

            return $response
                ->withHeader('Content-Type', 'application/json; charset=utf-8')
                ->withStatus($status);
    }
}
