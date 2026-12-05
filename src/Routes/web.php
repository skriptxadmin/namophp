<?php
/** @var \Slim\App $app */

// use App\Middlewares\Web\GuestMiddleware;
// use App\Middlewares\Web\UserMiddleware;
use Slim\Routing\RouteCollectorProxy;

$app->get('/', [App\Controllers\HomeController::class, 'index'])->setName('web.home');


/**
 * Web Routes
 *
 * Handles public-facing website routes.
 *
 * Example: GET /
 *
 * $app->get('/', [App\Controllers\HomeController::class, 'index'])
 *     ->setName('web.home');
 *
 * Guest-only routes:
 *
 * $app->group('/guest', function (RouteCollectorProxy $group) {
 *     $group->get('/login', [App\Controllers\AuthController::class, 'login'])
 *         ->setName('web.login');
 * })->add(new GuestMiddleware());
 *
 * Authenticated user routes:
 *
 * $app->group('/dashboard', function (RouteCollectorProxy $group) {
 *     $group->get('', [App\Controllers\DashboardController::class, 'index'])
 *         ->setName('web.dashboard');
 * })->add(new UserMiddleware());
 *
 * Role-restricted routes:
 *
 * $app->group('/admin', function (RouteCollectorProxy $group) {
 *     $group->get('', [App\Controllers\AdminController::class, 'index'])
 *         ->setName('web.admin');
 * })->add(new UserMiddleware(['Administrator']));
 */