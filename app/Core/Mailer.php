<?php
declare(strict_types=1);

namespace App\Core;

/** Sends an email. Production and tests each plug in their own version. */
interface Mailer
{
    public function send(string $to, string $subject, string $body): void;
}
