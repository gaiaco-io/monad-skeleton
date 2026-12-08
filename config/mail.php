<?php

/**
 * The application's mailer — `Monad\Clarity\Services\Mail`, Clarity 1.6.0+.
 *
 * Returns a `Services\Mail`: one adapter, or a `MailerPool` of several tried in priority
 * order. **Which of those it returns is the whole of the multi-mailer decision** — there is
 * no "enable failover" flag anywhere, because the object this file hands back already says
 * (Clarity's `ReleaseNotes_1.6.0.md` §2.6). Set `MAIL_MAILERS` to one name for a single
 * mailer, or to a comma-separated list to fail over through them left to right:
 *
 *     MAIL_MAILERS=postmark                 # one mailer
 *     MAIL_MAILERS=postmark,resend,smtp     # try each in turn
 *
 * Application code requires this file and calls `send()` on what it gets, without caring
 * which of the two it is:
 *
 *     $mail = require __DIR__ . '/../config/mail.php';
 *     $sent = $mail->send($message);
 *
 * Unlike `config/llm.php`, which centralises credentials and leaves construction to the call
 * site, this file constructs. That is not an inconsistency between the two: an LLM adapter
 * has no single application-wide instance — llm.php's own docblock says exactly that —
 * whereas a failover pool is precisely such an instance, and a composition has to be
 * composed somewhere.
 *
 * **Amazon SES is deliberately absent.** `MailAdapters\AmazonSes` takes an
 * `Aws\SesV2Client`-shaped object rather than a credential, so it belongs wherever your AWS
 * client is built; construct it there, and pass it into a `MailerPool` yourself if you want
 * it pooled.
 *
 * Before trusting a pool, send one message through each member on its own. A pool exists to
 * reach its later members when the earlier ones fail, so a standby whose credentials and
 * egress have never been exercised is a standby you have no evidence about — and SMTP to a real
 * relay wants outbound 587 or 465, the one Clarity component needing a port other than 443.
 * `.env_example` points SMTP at Mailpit on 127.0.0.1:1025 for local development.
 */

declare(strict_types=1);

use Monad\Clarity\Services\HttpClient;
use Monad\Clarity\Services\Mail;
use Monad\Clarity\Services\Mail\MailerPool;
use Monad\Clarity\Services\Mail\SmtpEncryption;
use Monad\Clarity\Services\MailAdapters\Mailgun;
use Monad\Clarity\Services\MailAdapters\Mailtrap;
use Monad\Clarity\Services\MailAdapters\Postmark;
use Monad\Clarity\Services\MailAdapters\Resend;
use Monad\Clarity\Services\MailAdapters\SendGrid;
use Monad\Clarity\Services\MailAdapters\Smtp;

return (static function (): Mail {
    $env = static function (string $key, string $default = ''): string {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null || $value === '') {
            return $default;
        }

        return trim((string) $value);
    };

    $httpClient = new HttpClient();

    // Whether SMTP_HOST, as written, names this machine or a private network. Local is:
    //   - an IPv4 address outside the global range (loopback, private, link-local), or
    //     an IPv6 address that is loopback, unique-local or link-local. An IPv4-mapped
    //     IPv6 address is judged as the IPv4 address it is;
    //   - a dotless name that starts with a letter, such as a Docker service called
    //     `mailpit` (an integer like 16843009 is an IPv4 address in disguise);
    //   - a name under a suffix no public name can carry.
    // The name is judged as written, not resolved: a dotless name that a DNS search domain
    // completes to a public host is not caught. Case, a trailing dot and IPv6 brackets do
    // not change the answer.
    $isLocalRelay = static function (string $host): bool {
        $host = rtrim(strtolower(trim($host, '[] ')), '.');
        $address = @inet_pton($host);

        if ($address !== false) {
            if (str_starts_with($address, str_repeat("\0", 10) . "\xff\xff")) {
                $address = substr($address, 12);
            }

            if (strlen($address) === 4) {
                return filter_var(inet_ntop($address), FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false;
            }

            return $address === inet_pton('::1')
                || (ord($address[0]) & 0xfe) === 0xfc                          // fc00::/7
                || ($address[0] === "\xfe" && (ord($address[1]) & 0xc0) === 0x80); // fe80::/10
        }

        return preg_match('/^[a-z][a-z0-9_-]*$/', $host) === 1
            || preg_match('/\.(localhost|internal|local|home\.arpa)$/', $host) === 1;
    };

    $smtp = static function () use ($env, $isLocalRelay): Smtp {
        $host = $env('SMTP_HOST', '127.0.0.1');

        // Named, never inferred from the port. A silent downgrade is indistinguishable from an
        // interception, so switching it off has to be written down.
        $encryption = match ($env('SMTP_ENCRYPTION', 'starttls')) {
            'implicit', 'tls', 'ssl' => SmtpEncryption::ImplicitTls,
            'none' => SmtpEncryption::None,
            default => SmtpEncryption::StartTls,
        };

        // `none` exists for Mailpit. A development .env copied to a server must fail here,
        // loudly, rather than send mail and credentials in the clear to a real relay.
        if ($encryption === SmtpEncryption::None && !$isLocalRelay($host)) {
            throw new InvalidArgumentException(sprintf(
                'SMTP_ENCRYPTION is "none", which sends mail unencrypted, so it is only accepted '
                . 'for a relay on this machine or a private network, such as Mailpit on '
                . '127.0.0.1. SMTP_HOST is "%s". For a real mail server, set SMTP_ENCRYPTION to '
                . 'starttls with SMTP_PORT 587 (or implicit with 465), and its SMTP_USERNAME and '
                . 'SMTP_PASSWORD. If the relay is on a private network, use its private IP '
                . 'address as SMTP_HOST instead.',
                $host
            ));
        }

        return new Smtp(
            host: $host,
            port: (int) $env('SMTP_PORT', '587'),
            username: $env('SMTP_USERNAME') !== '' ? $env('SMTP_USERNAME') : null,
            password: $env('SMTP_PASSWORD') !== '' ? $env('SMTP_PASSWORD') : null,
            encryption: $encryption,
        );
    };

    $build = static function (string $name) use ($env, $httpClient, $smtp): Mail {
        return match ($name) {
            'postmark' => new Postmark(
                $env('POSTMARK_SERVER_TOKEN'),
                $httpClient,
                $env('POSTMARK_MESSAGE_STREAM', 'outbound'),
            ),
            'resend' => new Resend($env('RESEND_API_KEY'), $httpClient),
            'sendgrid' => new SendGrid($env('SENDGRID_API_KEY'), $httpClient),
            'mailgun' => new Mailgun(
                $env('MAILGUN_API_KEY'),
                $env('MAILGUN_DOMAIN'),
                $httpClient,
                $env('MAILGUN_REGION', 'us') === 'eu' ? Mailgun::REGION_EU : Mailgun::REGION_US,
            ),
            'mailtrap' => Mailtrap::sending($env('MAILTRAP_API_TOKEN'), $httpClient),
            // A distinct name rather than a flag on 'mailtrap': the difference is whether the
            // mail reaches a human, which is not something to leave to a boolean that reads
            // as nothing at all when it is wrong.
            'mailtrap_sandbox' => Mailtrap::sandbox(
                $env('MAILTRAP_API_TOKEN'),
                $env('MAILTRAP_INBOX_ID'),
                $httpClient,
            ),
            'smtp' => $smtp(),
            default => throw new InvalidArgumentException(sprintf(
                'MAIL_MAILERS names "%s", which is not a mailer this file can build. Use one or '
                . 'more of: postmark, resend, sendgrid, mailgun, mailtrap, mailtrap_sandbox, smtp. '
                . 'Amazon SES is built where your AWS client is, not here.',
                $name
            )),
        };
    };

    $names = array_values(array_filter(
        array_map('trim', explode(',', $env('MAIL_MAILERS', 'smtp'))),
        static fn (string $name): bool => $name !== ''
    ));

    if ($names === []) {
        $names = ['smtp'];
    }

    $mailers = array_map($build, $names);

    // One name is one mailer; several is a pool, in the order given — §2.6.
    return count($mailers) === 1 ? $mailers[0] : new MailerPool($mailers);
})();
