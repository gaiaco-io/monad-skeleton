<?php

declare(strict_types=1);

namespace App\Tests\Config;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * .env_example becomes every new project's .env (scripts/setup-env.php), so a value in it is a
 * default the application ships with. An image path there that names no file renders as a
 * broken og:image / logo link on every page that doesn't set its own.
 */
final class EnvExampleTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function imageKeys(): array
    {
        return [
            'SEO_DEFAULT_IMAGE' => ['SEO_DEFAULT_IMAGE'],
            'SEO_ORG_LOGO' => ['SEO_ORG_LOGO'],
        ];
    }

    #[DataProvider('imageKeys')]
    public function testAnImagePathItShipsPointsAtAFileThatExists(string $key): void
    {
        $root = dirname(__DIR__, 3);
        $template = (string) file_get_contents($root . '/.env_example');

        self::assertMatchesRegularExpression("/^{$key}=/m", $template, "{$key} is missing from .env_example");
        preg_match("/^{$key}=(.*)$/m", $template, $match);
        $value = trim($match[1]);

        if ($value === '' || !str_starts_with($value, '/')) {
            // Empty means "no default"; an absolute URL is the developer's own host.
            $this->addToAssertionCount(1);

            return;
        }

        self::assertFileExists($root . '/public' . $value, "{$key}={$value} names a file the skeleton does not ship");
    }
}
