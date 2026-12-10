<?php

// app/utils/Mailer.php
namespace App\Utils;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    /**
     * Obtiene la configuración SMTP desde DatosSistema (si existe) o desde config.php.
     */
    private static function getConfig(): array
    {
        if (class_exists('App\\Models\\Sigi\\DatosSistema')) {
            $cfg = (new \App\Models\Sigi\DatosSistema())->buscar();
            if (is_array($cfg) && !empty($cfg['host_mail']) && !empty($cfg['email_email'])) {
                return [
                    'host'      => trim((string) $cfg['host_mail']),
                    'port'      => (int) ($cfg['puerto_email'] ?? 587),
                    'username'  => trim((string) $cfg['email_email']),
                    'password'  => (string) ($cfg['password_email'] ?? ''),
                    'from_name' => trim((string) ($cfg['nombre_corto'] ?? 'SIGI VENTAS')),
                ];
            }
        }

        return [
            'host'      => defined('MAIL_HOST') ? trim((string) MAIL_HOST) : '',
            'port'      => defined('MAIL_PORT') ? (int) MAIL_PORT : 587,
            'username'  => defined('MAIL_USERNAME') ? trim((string) MAIL_USERNAME) : '',
            'password'  => defined('MAIL_PASSWORD') ? (string) MAIL_PASSWORD : '',
            'from_name' => defined('MAIL_FROM_NAME') ? trim((string) MAIL_FROM_NAME) : 'SIGI VENTAS',
        ];
    }

    public static function send(string $toEmail, string $toName, string $subject, string $html, string $alt = ''): array
    {
        $cfg = self::getConfig();

        if ($cfg['host'] === '' || $cfg['username'] === '' || $cfg['password'] === '') {
            return ['ok' => false, 'error' => 'Credenciales SMTP no configuradas en config/config.php.'];
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $cfg['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $cfg['username'];
            $mail->Password   = $cfg['password'];
            $port             = $cfg['port'] > 0 ? $cfg['port'] : 587;
            $mail->Port       = $port;
            $mail->Timeout    = 10;
            $mail->SMTPSecure = ($port === 587)
                ? PHPMailer::ENCRYPTION_STARTTLS
                : PHPMailer::ENCRYPTION_SMTPS;
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer'       => false,
                    'verify_peer_name'  => false,
                    'allow_self_signed' => true,
                ]
            ];
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($cfg['username'], $cfg['from_name'] !== '' ? $cfg['from_name'] : 'SIGI VENTAS');
            $mail->Sender   = $cfg['username'];
            $mail->addAddress($toEmail, $toName);
            $mail->Subject = $subject;
            $mail->isHTML(true);
            $mail->Body    = $html;
            $mail->AltBody = $alt ?: strip_tags($html);

            $ok  = $mail->send();
            $mid = $mail->getLastMessageID();
            return ['ok' => $ok, 'error' => $ok ? null : $mail->ErrorInfo, 'mid' => $mid];
        } catch (Exception $e) {
            return ['ok' => false, 'error' => $mail->ErrorInfo ?: $e->getMessage()];
        }
    }
}
