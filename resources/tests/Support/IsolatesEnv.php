<?php

declare(strict_types=1);

namespace App\Tests\Support;

use PHPUnit\Framework\Attributes\After;

/**
 * Lets a test set an environment variable exactly the way config/bootstrap.php's
 * Dotenv::createImmutable() does — into $_ENV and $_SERVER, never through putenv() — and
 * puts every touched variable back afterwards. A test that only used putenv() would pass
 * against code that reads getenv(), which is the very bug these tests exist to catch.
 */
trait IsolatesEnv
{
    /** @var array<string, array{getenv: string|false, env: mixed, server: mixed}> */
    private array $envSnapshot = [];

    /** Set $key as a .env file loaded by createImmutable() would: $_ENV and $_SERVER only. */
    protected function setDotenvVar(string $key, string $value): void
    {
        $this->clearEnvVar($key);

        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    /** Remove $key from $_ENV, $_SERVER and the process environment for this test. */
    protected function clearEnvVar(string $key): void
    {
        if (!array_key_exists($key, $this->envSnapshot)) {
            $this->envSnapshot[$key] = [
                'getenv' => getenv($key),
                'env' => $_ENV[$key] ?? null,
                'server' => $_SERVER[$key] ?? null,
            ];
        }

        putenv($key);
        unset($_ENV[$key], $_SERVER[$key]);
    }

    #[After]
    public function restoreEnvVars(): void
    {
        foreach ($this->envSnapshot as $key => $saved) {
            putenv($saved['getenv'] === false ? $key : $key . '=' . $saved['getenv']);
            unset($_ENV[$key], $_SERVER[$key]);

            if ($saved['env'] !== null) {
                $_ENV[$key] = $saved['env'];
            }

            if ($saved['server'] !== null) {
                $_SERVER[$key] = $saved['server'];
            }
        }

        $this->envSnapshot = [];
    }
}
