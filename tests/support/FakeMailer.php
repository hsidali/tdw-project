<?php
declare(strict_types=1);

namespace Tests\Support;

use App\Core\Mailer;

/** Keeps every sent message in memory so tests can read them. */
final class FakeMailer implements Mailer
{
    /** @var array<int, array{to: string, subject: string, body: string}> */
    public array $sent = [];

    public function send(string $to, string $subject, string $body): void
    {
        $this->sent[] = ['to' => $to, 'subject' => $subject, 'body' => $body];
    }
}
