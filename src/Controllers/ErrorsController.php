<?php

namespace App\Controllers;

use App\Controllers\Controller;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ErrorsController extends Controller
{

    public function error_404(Request $request, Response $response, array $args): Response
    {


        return $this->html('errors/404');
    }

    public function error_500(Request $request, Response $response, array $args): Response
    {
        return $this->html('errors/500');
    }
}
