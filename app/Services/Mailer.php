<?php

declare(strict_types=1);

namespace Lirandzu\Services;

use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $enabled = filter_var(env('MAIL_ENABLED', 'false'), FILTER_VALIDATE_BOOL);
        $host = env('MAIL_HOST');
        $from = env('MAIL_FROM_ADDRESS');
        if (!$enabled || !$host || !$from) return false;
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) return false;
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = (int) env('MAIL_PORT', '587');
            $mail->SMTPAuth = (bool) env('MAIL_USERNAME');
            $mail->Username = (string) env('MAIL_USERNAME', '');
            $mail->Password = (string) env('MAIL_PASSWORD', '');
            $encryption = strtolower((string) env('MAIL_ENCRYPTION', 'tls'));
            if ($encryption === 'tls') $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            elseif ($encryption === 'ssl') $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($from, (string) env('MAIL_FROM_NAME', 'LIRANDZU'));
            $mail->addAddress($to);
            $mail->isHTML(false);
            $mail->Subject = $subject;
            $mail->Body = $body;
            return $mail->send();
        } catch (\Throwable $error) {
            log_event('mail.delivery_failed', ['reason' => get_class($error)]);
            return false;
        }
    }
}
