<?php

declare(strict_types=1);

namespace App\Tests\Config;

use App\Tests\Support\IsolatesEnv;
use PHPUnit\Framework\TestCase;

/**
 * config/dir.php builds $PATH from the *_DIR keys in .env_example. Those keys normally come
 * from .env, which config/bootstrap.php loads with Dotenv::createImmutable() — into $_ENV and
 * $_SERVER, not the process environment — so this sets them the same way.
 */
final class DirConfigTest extends TestCase
{
    use IsolatesEnv;

    /** @return array<string, string|null> */
    private static function loadPaths(): array
    {
        require dirname(__DIR__, 3) . '/config/dir.php';

        return $PATH;
    }

    public function testDirectoriesSetInDotenvOverrideTheDefaults(): void
    {
        $this->setDotenvVar('CACHE_DIR', 'custom/cache/');
        $this->setDotenvVar('VIEW_DIR', 'custom/views');

        $paths = self::loadPaths();
        $root = dirname(__DIR__, 3);

        self::assertSame($root . '/custom/cache/', $paths['cache']);
        self::assertSame($root . '/custom/views/', $paths['view']);
    }

    public function testDefaultsApplyWhenTheKeyIsUnsetOrEmpty(): void
    {
        $this->clearEnvVar('CACHE_DIR');
        $this->setDotenvVar('VIEW_DIR', '');

        $paths = self::loadPaths();
        $root = dirname(__DIR__, 3);

        self::assertSame($root . '/storage/cache/', $paths['cache']);
        self::assertSame($root . '/app/views/', $paths['view']);
    }
}
