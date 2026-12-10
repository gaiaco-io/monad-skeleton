<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * The application's HMAC key (APP_SECRET), as handed to Clarity's Csrf and Authentication
 * engines for signing CSRF tokens and session cookies.
 *
 * Read through Env::get() — $_ENV, then $_SERVER, then getenv() — because bootstrap loads
 * .env with Dotenv::createImmutable(), which populates the first two but never calls
 * putenv(). A bare getenv('APP_SECRET') therefore sees nothing when the secret lives only
 * in .env.
 *
 * A missing or blank secret throws rather than returning '', since a token signed with an
 * empty key is one anyone can forge. Clarity's HMAC::sign() refuses an empty key too, but
 * only once something signs, and without naming the variable to set; this fails first, at
 * the middleware's construction, and says which.
 *
 * @package App\Services
 */
final class AppSecret
{
    private const KEY = 'APP_SECRET';

    public static function value(): string
    {
        $value = Env::get(self::KEY, '');

        if ($value === '') {
            throw new RuntimeException(
                'APP_SECRET is not set. Set it in .env (or the process environment) to a long random value, '
                . 'e.g. the output of: php -r "echo bin2hex(random_bytes(32));"'
            );
        }

        return $value;
    }
}
