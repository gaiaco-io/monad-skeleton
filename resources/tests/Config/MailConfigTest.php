<?php

declare(strict_types=1);

namespace App\Tests\Config;

use Dotenv\Dotenv;
use InvalidArgumentException;
use Monad\Clarity\Services\Mail;
use Monad\Clarity\Services\Mail\MailerPool;
use Monad\Clarity\Services\MailAdapters\Postmark;
use Monad\Clarity\Services\MailAdapters\Resend;
use Monad\Clarity\Services\MailAdapters\Smtp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `config/mail.php` carries the whole of the multi-mailer decision: one name in
 * `MAIL_MAILERS` returns a single adapter, several return a `MailerPool` in that order, and
 * there is no separate "enable failover" flag (Clarity `ReleaseNotes_1.6.0.md` §2.6).
 *
 * Pinned here because the file is configuration rather than code, and configuration is
 * exactly what nobody notices has quietly stopped doing what its comment says.
 */
final class MailConfigTest extends TestCase
{
    /** @var array<string, string|false> */
    private array $original = [];

    private const KEYS = [
        'MAIL_MAILERS',
        'POSTMARK_SERVER_TOKEN',
        'RESEND_API_KEY',
        'SMTP_HOST',
        'SMTP_PORT',
        'SMTP_USERNAME',
        'SMTP_PASSWORD',
        'SMTP_ENCRYPTION',
    ];

    protected function setUp(): void
    {
        foreach (self::KEYS as $key) {
            $this->original[$key] = $_ENV[$key] ?? false;
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->original as $key => $value) {
            if ($value === false) {
                unset($_ENV[$key], $_SERVER[$key]);
                putenv($key);
            } else {
                $_ENV[$key] = $value;
            }
        }
    }

    private static function load(): Mail
    {
        // Required fresh each time: the file returns a newly built mailer per require, which
        // is what lets a test vary the environment between loads.
        return require __DIR__ . '/../../../config/mail.php';
    }

    public function testDefaultsToASingleSmtpMailerWithNoConfiguration(): void
    {
        $mail = self::load();

        self::assertInstanceOf(Smtp::class, $mail);
        self::assertSame('smtp', $mail->mailerName());
    }

    public function testOneNameReturnsThatAdapterAndNotAPool(): void
    {
        $_ENV['MAIL_MAILERS'] = 'postmark';
        $_ENV['POSTMARK_SERVER_TOKEN'] = 'token';

        $mail = self::load();

        self::assertInstanceOf(Postmark::class, $mail);
        self::assertNotInstanceOf(MailerPool::class, $mail);
    }

    /** The list is the failover setting — §2.6, and the point of the whole file. */
    public function testSeveralNamesReturnAPoolInTheOrderGiven(): void
    {
        $_ENV['MAIL_MAILERS'] = 'postmark,resend,smtp';
        $_ENV['POSTMARK_SERVER_TOKEN'] = 'token';
        $_ENV['RESEND_API_KEY'] = 'key';

        $mail = self::load();

        self::assertInstanceOf(MailerPool::class, $mail);

        $members = $mail->mailers();
        self::assertCount(3, $members);
        self::assertInstanceOf(Postmark::class, $members[0]);
        self::assertInstanceOf(Resend::class, $members[1]);
        self::assertInstanceOf(Smtp::class, $members[2]);

        self::assertSame('pool(postmark+resend+smtp)', $mail->mailerName());
    }

    public function testToleratesWhitespaceAndTrailingSeparatorsInTheList(): void
    {
        $_ENV['MAIL_MAILERS'] = ' resend , smtp , ';
        $_ENV['RESEND_API_KEY'] = 'key';

        $mail = self::load();

        self::assertInstanceOf(MailerPool::class, $mail);
        self::assertCount(2, $mail->mailers());
    }

    public function testAnUnknownNameFailsLoudlyAndNamesTheValidOnes(): void
    {
        $_ENV['MAIL_MAILERS'] = 'sparkpost';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('not a mailer this file can build');

        self::load();
    }

    /**
     * Switching encryption off has to be written down: a silent downgrade is
     * indistinguishable from an interception, so it is never inferred from the port.
     */
    public function testSmtpEncryptionIsNamedRatherThanInferred(): void
    {
        $_ENV['MAIL_MAILERS'] = 'smtp';
        $_ENV['SMTP_ENCRYPTION'] = 'none';

        self::assertInstanceOf(Smtp::class, self::load());
    }

    /**
     * Hosts where unencrypted SMTP never crosses the public internet: this machine, a private
     * network, a Docker service name, or a suffix no public name can carry.
     *
     * @return iterable<string, array{string}>
     */
    public static function localHosts(): iterable
    {
        foreach (['127.0.0.1', '127.0.0.53', 'LOCALHOST', 'localhost.', '[::1]', 'mailpit',
                  'host.docker.internal', 'app.localhost', 'printer.local', 'nas.home.arpa',
                  'mail_pit', '172.18.0.3', '192.168.1.10', 'fd00::5', 'fe80::1',
                  '[::ffff:127.0.0.1]'] as $host) {
            yield $host => [$host];
        }
    }

    /**
     * Includes spellings that look local but reach the public internet: an integer or hex name
     * resolves to a public IPv4 address, an IPv4-mapped IPv6 address is its IPv4 address, and
     * 6to4 and NAT64 addresses are routed onward to one.
     *
     * @return iterable<string, array{string}>
     */
    public static function publicHosts(): iterable
    {
        foreach (['smtp.example.com', 'smtp.gmail.com.', 'mailpit.example.com',
                  'localhost.example.com', '8.8.8.8', '2606:4700:4700::1111',
                  '16843009', '0x1010101', '[::ffff:1.1.1.1]', '::8.8.8.8',
                  '[2002:808:808::1]', '64:ff9b::8.8.8.8'] as $host) {
            yield $host => [$host];
        }
    }

    #[DataProvider('localHosts')]
    public function testUnencryptedSmtpIsAcceptedForALocalRelay(string $host): void
    {
        $_ENV['MAIL_MAILERS'] = 'smtp';
        $_ENV['SMTP_HOST'] = $host;
        $_ENV['SMTP_ENCRYPTION'] = 'none';

        self::assertInstanceOf(Smtp::class, self::load());
    }

    /** A development `.env` copied to a server must fail loudly, not send in the clear. */
    #[DataProvider('publicHosts')]
    public function testUnencryptedSmtpIsRefusedForAnythingElse(string $host): void
    {
        $_ENV['MAIL_MAILERS'] = 'smtp';
        $_ENV['SMTP_HOST'] = $host;
        $_ENV['SMTP_ENCRYPTION'] = 'none';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('SMTP_HOST is "%s"', $host));

        self::load();
    }

    /**
     * The template leaves SMTP_PORT at Mailpit's 1025 and the credentials blank, so the fix the
     * refusal names must cover all three, or the next deploy hangs on a closed port.
     */
    public function testTheRefusalNamesEverySettingARealRelayNeeds(): void
    {
        $_ENV['MAIL_MAILERS'] = 'smtp';
        $_ENV['SMTP_HOST'] = 'smtp.example.com';
        $_ENV['SMTP_ENCRYPTION'] = 'none';

        try {
            self::load();
            self::fail('Unencrypted SMTP to a public host was accepted.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('set SMTP_ENCRYPTION to starttls with SMTP_PORT 587', $e->getMessage());
            self::assertStringContainsString('SMTP_USERNAME and SMTP_PASSWORD', $e->getMessage());
        }
    }

    /** A relay with a dotted internal name is refused, so the message offers the way through. */
    public function testTheRefusalOffersThePrivateAddressForAnInternalRelay(): void
    {
        $_ENV['MAIL_MAILERS'] = 'smtp';
        $_ENV['SMTP_HOST'] = 'relay.corp.example.com';
        $_ENV['SMTP_ENCRYPTION'] = 'none';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('If the relay is on a private network, use its private IP address');

        self::load();
    }

    /**
     * The template must turn encryption *off*, not merely build an Smtp: the same template
     * aimed at a public host has to be refused, which only happens if `none` resolved to None.
     */
    public function testTheEnvTemplateTurnsEncryptionOffSoTheGuardCoversIt(): void
    {
        $template = Dotenv::parse((string) file_get_contents(__DIR__ . '/../../../.env_example'));

        foreach (['MAIL_MAILERS', 'SMTP_PORT', 'SMTP_ENCRYPTION'] as $key) {
            $_ENV[$key] = $template[$key];
        }
        $_ENV['SMTP_HOST'] = 'smtp.example.com';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('SMTP_HOST is "smtp.example.com"');

        self::load();
    }

    /** A new project's `.env` is this template, so its first send must reach Mailpit. */
    public function testTheEnvTemplatePointsAtMailpitAndPassesTheGuard(): void
    {
        $template = Dotenv::parse((string) file_get_contents(__DIR__ . '/../../../.env_example'));

        self::assertSame('127.0.0.1', $template['SMTP_HOST']);
        self::assertSame('1025', $template['SMTP_PORT']);
        self::assertSame('none', $template['SMTP_ENCRYPTION']);
        self::assertSame('', $template['SMTP_USERNAME']);

        foreach (['MAIL_MAILERS', 'SMTP_HOST', 'SMTP_PORT', 'SMTP_ENCRYPTION'] as $key) {
            $_ENV[$key] = $template[$key];
        }

        self::assertInstanceOf(Smtp::class, self::load());
    }

    public function testEncryptedSmtpToAPublicHostIsUntouchedByTheGuard(): void
    {
        $_ENV['MAIL_MAILERS'] = 'smtp';
        $_ENV['SMTP_HOST'] = 'smtp.example.com';
        $_ENV['SMTP_ENCRYPTION'] = 'starttls';

        self::assertInstanceOf(Smtp::class, self::load());
    }

    /** Clarity refuses a half-written credential; the config must not paper over it. */
    public function testAUsernameWithoutAPasswordIsRefused(): void
    {
        $_ENV['MAIL_MAILERS'] = 'smtp';
        $_ENV['SMTP_USERNAME'] = 'someone';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('both a username and a password, or neither');

        self::load();
    }
}
