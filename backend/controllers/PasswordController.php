<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Middleware\Auth;
use App\Middleware\Csrf;
use App\Models\LoginAttempt;
use App\Models\PasswordReset;
use App\Models\User;

final class PasswordController
{
    /**
     * Emails a reset link. The answer is the same whether or not the email has an
     * account, so this cannot be used to find out who is registered.
     */
    public function forgot(Request $request): void
    {
        $input = new Validator($request->json());
        $email = $input->email('email');
        $input->check();

        $ip = $_SERVER['REMOTE_ADDR'];
        if (PasswordReset::tooManyFromIp($ip)) {
            header('Retry-After: 3600');
            throw new HttpException(429, 'too_many_attempts', 'Too many reset requests. Please try again in an hour.');
        }

        $user = User::findActiveByEmail($email);
        if ($user !== null && !PasswordReset::tooManyForAccount($user['id'])) {
            $token = PasswordReset::create($user['id'], $ip);
            $link = rtrim(Config::get('FRONTEND_ORIGIN', 'http://localhost:5173'), '/')
                . '/reset-password?token=' . $token;
            Mailer::send($user['email'], 'Reset your Nagarik Aawaj password', implode("\n", [
                "Namaste {$user['full_name']},",
                '',
                'Someone asked to reset the password for your Nagarik Aawaj account.',
                'To choose a new password, open this link within ' . PasswordReset::VALID_MINUTES . ' minutes:',
                '',
                $link,
                '',
                'If you did not ask for this, ignore this email. Your password has not changed.',
            ]));
        }

        Response::success(['message' => 'If that email has an account, we have sent it a link to reset the password.']);
    }

    /** Sets a new password from an emailed link. It does not log the user in. */
    public function reset(Request $request): void
    {
        $input = new Validator($request->json());
        $token = $input->string('token', max: 64, min: 64);
        $password = $input->newPassword('password');
        if ($token !== null && !ctype_xdigit($token)) {
            $input->fail('token', 'This reset link is not valid.');
        }
        $input->check();

        $db = Database::connection();
        $db->beginTransaction();
        try {
            $userId = PasswordReset::claim(strtolower($token))
                ?? throw new HttpException(400, 'invalid_reset_token',
                    'This reset link is wrong, expired or already used. Please ask for a new one.');
            User::changePassword($userId, $password);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        LoginAttempt::clearAccount(User::find($userId)['email']);

        Response::success(['message' => 'Your password has been changed. Please log in with the new one.']);
    }

    /** For a logged-in user. Every other login of the account is ended; this one stays. */
    public function change(Request $request): void
    {
        $user = Auth::user();
        $input = new Validator($request->json());
        $current = $input->password('current_password');
        $new = $input->newPassword('new_password');
        $input->check();

        $ip = $_SERVER['REMOTE_ADDR'];
        if (LoginAttempt::isBlocked($user['email'], $ip)) {
            header('Retry-After: ' . LoginAttempt::WINDOW_MINUTES * 60);
            throw new HttpException(429, 'too_many_attempts', 'Too many wrong passwords. Please try again in '
                . LoginAttempt::WINDOW_MINUTES . ' minutes.');
        }

        $login = User::findLoginById($user['id']);
        if (!password_verify($current, $login['password_hash'])) {
            LoginAttempt::record($user['email'], $ip);
            throw new HttpException(422, 'validation_failed', 'Some fields are invalid.', [
                'current_password' => 'This is not your current password.',
            ]);
        }
        if ($current === $new) {
            throw new HttpException(422, 'validation_failed', 'Some fields are invalid.', [
                'new_password' => 'Must be different from your current password.',
            ]);
        }

        LoginAttempt::clear($user['email'], $ip);
        User::changePassword($user['id'], $new);
        Auth::login($user['id']); // new session id, and the new session_version

        Response::success(['user' => User::find($user['id']), 'csrf_token' => Csrf::token()]);
    }
}
