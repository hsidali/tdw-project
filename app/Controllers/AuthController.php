<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Views\LoginView;

final class AuthController extends Controller
{
    /** The login form. Checking the credentials (POST) comes with the login ticket. */
    public function login(): Response
    {
        return $this->page('Connexion', new LoginView(Csrf::token($this->request->session)));
    }

    /** Ends the session and goes back to the home page. */
    public function logout(): Response
    {
        $this->request->session->clear();
        return $this->redirect(Url::to('home'));
    }
}
