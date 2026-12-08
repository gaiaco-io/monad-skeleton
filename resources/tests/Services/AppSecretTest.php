<?php

declare(strict_types=1);

namespace App\Tests\Services;

use App\Middlewares\Authentication;
use App\Middlewares\Csrf;
use App\Services\AppSecret;
use Dotenv\Dotenv;
use Monad\Clarity\Middlewares\Csrf as BaseCsrf;
use Monad\Clarity\Services\Request;
use Monad\Clarity\Services\Response;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * APP_SECRET has to reach the HMAC-signing middlewares however it was provided. The case
 * that matters most is the production one: config/bootstrap.php loads .env with
 * Dotenv::createImmutable(), which fills $_ENV/$_SERVER but never calls putenv() — so a
 * plain getenv('APP_SECRET') sees nothing, and Clarity's HMAC::sign() would happily sign
 * every CSRF token and session cookie with an empty key. Each test here starts with
 * APP_SECRET removed from all three places and restores the suite's value afterwards.
 */
final class AppSecretTest extends TestCase
{
    private const KEY = 'APP_SECRET';
    private const HOST = '127.0.0.1:8000';

    private string|false $savedGetenv = false;
    private ?string $savedEnv = null;
    private ?string $savedServer = null;
    private ?string $dir = null;

    #[Before]
    public function clearSecret(): void
    {
        $this->savedGetenv = getenv(self::KEY);
        $this->savedEnv = $_ENV[self::KEY] ?? null;
        $this->savedServer = $_SERVER[self::KEY] ?? null;

        putenv(self::KEY);
        unset($_ENV[self::KEY], $_SERVER[self::KEY]);
    }

    #[After]
    public function restoreSecret(): void
    {
        putenv($this->savedGetenv === false ? self::KEY : self::KEY . '=' . $this->savedGetenv);
        unset($_ENV[self::KEY], $_SERVER[self::KEY]);

        if ($this->savedEnv !== null) {
            $_ENV[self::KEY] = $this->savedEnv;
        }

        if ($this->savedServer !== null) {
            $_SERVER[self::KEY] = $this->savedServer;
        }

        if ($this->dir !== null) {
            @unlink($this->dir . '/.env');
            @rmdir($this->dir);
        }
    }

    /** Load a .env exactly the way config/bootstrap.php does. */
    private function loadDotenv(string $contents): void
    {
        $this->dir = sys_get_temp_dir() . '/app-secret-test-' . bin2hex(random_bytes(6));
        mkdir($this->dir);
        file_put_contents($this->dir . '/.env', $contents);

        Dotenv::createImmutable($this->dir)->load();
    }

    public function testReadsASecretLoadedByCreateImmutable(): void
    {
        $this->loadDotenv("APP_SECRET=from-dotenv-file\n");

        self::assertFalse(getenv(self::KEY), 'precondition: createImmutable must not populate getenv()');
        self::assertSame('from-dotenv-file', AppSecret::value());
    }

    public function testReadsASecretFromTheProcessEnvironment(): void
    {
        putenv('APP_SECRET=from-process-env');

        self::assertSame('from-process-env', AppSecret::value());
    }

    public function testThrowsWhenTheSecretIsNotSetAnywhere(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_SECRET');

        AppSecret::value();
    }

    public function testThrowsWhenTheSecretIsBlank(): void
    {
        $this->loadDotenv("APP_SECRET=\n");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_SECRET');

        AppSecret::value();
    }

    public function testThrowsWhenTheSecretIsOnlyWhitespace(): void
    {
        putenv('APP_SECRET=   ');

        $this->expectException(RuntimeException::class);

        AppSecret::value();
    }

    public function testCsrfSignsTokensWithTheSecretLoadedFromDotenv(): void
    {
        $this->loadDotenv("APP_SECRET=from-dotenv-file\n");

        $token = (new Csrf())->tokenFor(self::request('GET'));
        $post = self::request('POST', ['HTTP_ORIGIN' => 'http://' . self::HOST], ['_csrf' => $token]);
        $next = static fn (Request $request): Response => Response::text('ok');

        // Only an engine keyed with the .env secret accepts the token; one keyed with
        // anything else (including the empty string the old getenv() read produced) rejects it.
        self::assertSame('ok', (new BaseCsrf(hmacSecret: 'from-dotenv-file'))($post, $next)->content());
        self::assertSame(403, (new BaseCsrf(hmacSecret: ''))($post, $next)->status());
    }

    public function testCsrfRefusesToConstructWithoutASecret(): void
    {
        $this->expectException(RuntimeException::class);

        new Csrf();
    }

    public function testAuthenticationRefusesToConstructWithoutASecret(): void
    {
        $this->expectException(RuntimeException::class);

        new Authentication();
    }

    private static function request(string $method, array $extraServer = [], array $input = []): Request
    {
        return Request::fromArrays(
            input: $input,
            server: ['REQUEST_METHOD' => $method, 'HTTP_HOST' => self::HOST, ...$extraServer],
        );
    }
}
