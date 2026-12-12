<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Writes each email to a log file instead of sending it. Used until the
 * sign-up ticket plugs in PHPMailer over SMTP; also handy on a machine
 * without an SMTP account.
 */
final class LogMailer implements Mailer
{
    public function __construct(private string $file)
    {
    }

    public function send(string $to, string $subject, string $body): void
    {
        $entry = sprintf("[%s] To: %s\nSubject: %s\n\n%s\n%s\n", date('Y-m-d H:i:s'), $to, $subject, $body, str_repeat('-', 60));
        file_put_contents($this->file, $entry, FILE_APPEND | LOCK_EX);
    }
}
