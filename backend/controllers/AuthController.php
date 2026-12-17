<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Middleware\Auth;
use App\Middleware\Csrf;
use App\Models\LoginAttempt;
use App\Models\User;

final class AuthController
{
    /** The frontend calls this first: it says who is logged in and gives the CSRF token. */
    public function session(Request $request): void
    {
        $this->respond(Auth::user());
    }

    /** Public sign-up. It always creates a citizen, whatever role the request asks for. */
    public function register(Request $request): void
    {
        $input = new Validator($request->json());
        $fullName = $input->string('full_name', max: 120, min: 2);
        $email = $input->email('email');
        $phone = $input->phone('phone');
        $password = $input->newPassword('password');
        $input->check();

        $user = User::create($fullName, $email, $phone, $password, 'citizen');
        Auth::login($user['id']);

        $this->respond($user, 201);
    }

    public function login(Request $request): void
    {
        $input = new Validator($request->json());
        $email = $input->email('email');
        $password = $input->password('password');
        $input->check();

        $ip = $_SERVER['REMOTE_ADDR'];
        if (LoginAttempt::isBlocked($email, $ip)) {
            $minutes = Config::get('login_limits.window_minutes');
            header('Retry-After: ' . $minutes * 60);
            throw new HttpException(429, 'too_many_attempts', "Too many failed logins. Please try again in $minutes minutes.");
        }

        $login = User::findLogin($email);
        // Without an account, still do one hash, so the response time does not
        // reveal which emails are registered.
        $correct = $login !== null
            ? password_verify($password, $login['password_hash'])
            : password_hash($password, PASSWORD_DEFAULT) === '';

        if (!$correct) {
            LoginAttempt::record($email, $ip);
            throw new HttpException(401, 'invalid_credentials', 'The email or password is wrong.');
        }
        if (!$login['is_active']) {
            throw new HttpException(403, 'account_disabled', 'This account has been deactivated.');
        }

        LoginAttempt::clear($email, $ip);
        if (password_needs_rehash($login['password_hash'], PASSWORD_DEFAULT)) {
            User::rehashPassword($login['id'], $password);
        }
        Auth::login($login['id']);

        $this->respond(User::find($login['id']));
    }

    public function logout(Request $request): void
    {
        Auth::logout();

        $this->respond(null);
    }

    /** The token changes at login and logout, so every answer carries the current one. */
    private function respond(?array $user, int $status = 200): void
    {
        Response::success(['user' => $user, 'csrf_token' => Csrf::token()], $status);
    }
}
