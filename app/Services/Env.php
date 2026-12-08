<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Reads an environment variable the way the $env helper in config/*.php does: $_ENV, then
 * $_SERVER, then getenv(); unset or empty means $default; anything else comes back trimmed.
 *
 * Application code must read configuration through this rather than calling getenv()
 * directly. config/bootstrap.php loads .env with Dotenv::createImmutable(), which fills
 * $_ENV and $_SERVER but never calls putenv(), so getenv() alone does not see a value that
 * was set only in .env.
 *
 * @package App\Services
 */
final class Env
{
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null || $value === '') {
            return $default;
        }

        return trim((string) $value);
    }
}
