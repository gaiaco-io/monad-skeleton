<?php

declare(strict_types=1);

namespace App\Tests\Services;

use App\Services\Env;
use App\Tests\Support\IsolatesEnv;
use Dotenv\Dotenv;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    use IsolatesEnv;

    private const KEY = 'MONAD_ENV_TEST_VALUE';

    private ?string $dir = null;

    #[After]
    public function removeDotenvDir(): void
    {
        if ($this->dir !== null) {
            @unlink($this->dir . '/.env');
            @rmdir($this->dir);
        }
    }

    public function testReadsAValueLoadedByCreateImmutable(): void
    {
        $this->clearEnvVar(self::KEY);
        $this->dir = sys_get_temp_dir() . '/env-test-' . bin2hex(random_bytes(6));
        mkdir($this->dir);
        file_put_contents($this->dir . '/.env', self::KEY . "=from-dotenv-file\n");

        // Exactly how config/bootstrap.php loads .env.
        Dotenv::createImmutable($this->dir)->load();

        self::assertFalse(getenv(self::KEY), 'precondition: createImmutable must not populate getenv()');
        self::assertSame('from-dotenv-file', Env::get(self::KEY));
    }

    public function testPrefersEnvThenServerThenTheProcessEnvironment(): void
    {
        $this->clearEnvVar(self::KEY);
        putenv(self::KEY . '=from-getenv');
        $_SERVER[self::KEY] = 'from-server';
        $_ENV[self::KEY] = 'from-env';

        self::assertSame('from-env', Env::get(self::KEY));

        unset($_ENV[self::KEY]);
        self::assertSame('from-server', Env::get(self::KEY));

        unset($_SERVER[self::KEY]);
        self::assertSame('from-getenv', Env::get(self::KEY));
    }

    public function testReturnsTheDefaultWhenUnset(): void
    {
        $this->clearEnvVar(self::KEY);

        self::assertNull(Env::get(self::KEY));
        self::assertSame('fallback', Env::get(self::KEY, 'fallback'));
    }

    public function testReturnsTheDefaultWhenEmpty(): void
    {
        $this->setDotenvVar(self::KEY, '');

        self::assertSame('fallback', Env::get(self::KEY, 'fallback'));
    }

    public function testTrimsSurroundingWhitespace(): void
    {
        $this->setDotenvVar(self::KEY, "  value \t");

        self::assertSame('value', Env::get(self::KEY));
    }
}
