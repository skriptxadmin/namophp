<?php
namespace App\Controllers;

use App\Controllers\Controller;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ExampleController extends Controller
{
    
    public function render(Request $request, Response $response, array $args): Response
    {


        return $this->html($request, 'home/index');
    }

    public function api(Request $request, Response $response, array $args): Response
    {

        // Sample for json output

        return $this->json(['success' => true], 422);
    }

}
