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
 * A missing or blank secret throws rather than returning '': Clarity's HMAC::sign() accepts
 * an empty key without complaint, so carrying on would issue tokens anyone can forge — a
 * failure indistinguishable from success.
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
