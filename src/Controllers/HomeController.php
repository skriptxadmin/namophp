<?php
namespace App\Controllers;

use App\Controllers\Controller;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class HomeController extends Controller
{
    
    public function index(Request $request, Response $response, array $args): Response
    {


        return $this->html($request, 'home/index');
    }

   

}
