<?php
declare(strict_types=1);

namespace App\Core;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

/**
 * Sends an email through an SMTP server with PHPMailer (the teacher-approved
 * library, a local copy in app/Lib/PHPMailer/). The server and account come
 * from the 'smtp' entry of config/config.php.
 */
final class SmtpMailer implements Mailer
{
    /** @param array{host: string, port: int, username: string, password: string, encryption: string, from: string, from_name: string} $smtp */
    public function __construct(private array $smtp)
    {
    }

    /** True when the PHPMailer files are present and the configuration names a server. */
    public static function isAvailable(array $smtp): bool
    {
        return ($smtp['host'] ?? '') !== '' && is_file(self::libraryDir() . '/PHPMailer.php');
    }

    public function send(string $to, string $subject, string $body): void
    {
        require_once self::libraryDir() . '/Exception.php';
        require_once self::libraryDir() . '/PHPMailer.php';
        require_once self::libraryDir() . '/SMTP.php';

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $this->smtp['host'];
            $mail->Port = $this->smtp['port'];
            $mail->SMTPAuth = $this->smtp['username'] !== '';
            $mail->Username = $this->smtp['username'];
            $mail->Password = $this->smtp['password'];
            $mail->SMTPSecure = $this->smtp['encryption']; // 'tls', 'ssl' or ''
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($this->smtp['from'], $this->smtp['from_name']);
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->send();
        } catch (MailException $e) {
            throw new RuntimeException('Envoi de l\'e-mail impossible : ' . $e->getMessage(), 0, $e);
        }
    }

    private static function libraryDir(): string
    {
        return dirname(__DIR__) . '/Lib/PHPMailer';
    }
}
