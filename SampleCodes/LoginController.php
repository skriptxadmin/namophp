<?php

namespace App\Controllers;

use App\Controllers\Controller;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Models\User;

class LoginController extends Controller
{

    public function index(Request $request, Response $response, array $args): Response
    {


        return $this->html(
            'guest/login'
        );
    }

    public function validate(Request $request, Response $response, array $args): Response
    {

        $validator = new \App\Helpers\Validator();

        $data = $request->getParsedBody();

        $rules = [
            'username'    => 'required|string',
            'password'    => 'required|string|min:8|max:20',
            'redirectUrl' => 'nullable|string',
        ];

        $validationResult = $validator->make($data, $rules, []);

        if ($validationResult !== true) {
            return $this->json(['errors' => $validationResult], 422);
        }

        $validData = $validator->validData;

        $model = new User;

        $where = [
            'OR' => [
                'username' => $validData->username,
                'email' => $validData->username,
                'mobile' => $validData->username
            ]
        ];
        $user = $model->get($where);

        if (empty($user)) {

            return $this->json(['error' => 'Invalid Credentials'], 422);
        }

        if ($user->active != 1) {

            return $this->json(['error' => 'Invalid Credentials'], 422);
        }

        if(empty($user->password)){

            return $this->json(['error'=> 'Invalid Credenitals'], 422);
        }


        if (!$model->password_valid($validData->password, $user->password)) {
            return $this->json(['error' => 'Invalid Credentials'], 422);
        }

        $_SESSION['username'] = $user->username;

        $redirect = $_ENV['APP_URL'].'/dashboard';

        if(!empty($validData->redirect)){

            $redirect = $validData->redirect;
        }

        return $this->json(compact('redirect'));
    }
}
