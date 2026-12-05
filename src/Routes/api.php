<?php
/** @var \Slim\App $group */

// use App\Middlewares\Web\GuestMiddleware;
// use App\Middlewares\Web\UserMiddleware;
use Slim\Routing\RouteCollectorProxy;

$group->get('/', [App\Controllers\HomeController::class, 'api'])->setName('api.index');


/**
 * API Users Routes
 *
 * Handles user-related API endpoints.
 * The entire group is restricted to users with the Administrator role.
 *
 * Example: GET /api/users
 *
 * $group->group('/users', function (RouteCollectorProxy $group) {
 *     $group->get('', [App\Controllers\Users\IndexController::class, 'index'])
 *         ->setName('api.users.index');
 * })->add(new UserMiddleware(['Administrator']));
 *
 */

