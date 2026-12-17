<?php

namespace App\Libraries;

use Throwable;

/**
 * Transactional email. Renders app/Views/emails/{template}.php inside the email layout.
 * In development every message is also written to writable/mail/ so it can be previewed
 * without an SMTP server.
 */
class Mailer
{
    public static function send(string $to, string $subject, string $template, array $data = [], ?string $replyTo = null): bool
    {
        $data['subject'] = $subject;
        try {
            $body = view('emails/layout', ['subject' => $subject, 'content' => view('emails/' . $template, $data)]);
        } catch (Throwable $e) {
            log_message('error', 'Email render failed (' . $template . '): ' . $e->getMessage());
            return false;
        }

        if (ENVIRONMENT !== 'production') {
            $dir = WRITEPATH . 'mail';
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            @file_put_contents($dir . '/' . date('Ymd-His') . '-' . preg_replace('/[^a-z0-9]+/i', '-', $template) . '-' . substr(md5($to . microtime()), 0, 6) . '.html',
                '<!-- To: ' . esc($to) . ' | Subject: ' . esc($subject) . " -->\n" . $body);
        }

        try {
            $email = service('email');
            $email->clear(true);
            $email->setFrom(setting('store_email_from', config('Email')->fromEmail ?: 'no-reply@example.co.za'), setting('store_name', 'Weightloss Store'));
            $email->setTo($to);
            if ($replyTo) {
                $email->setReplyTo($replyTo);
            }
            $email->setSubject($subject);
            $email->setMailType('html');
            $email->setMessage($body);
            $ok = $email->send(false);
            if (! $ok) {
                log_message('warning', 'Email not sent to ' . $to . ': ' . strip_tags($email->printDebugger(['headers'])));
            }
            return $ok;
        } catch (Throwable $e) {
            log_message('error', 'Email send failed: ' . $e->getMessage());
            return false;
        }
    }

    public static function admin(string $subject, string $template, array $data = [], ?string $replyTo = null): bool
    {
        return self::send(setting('admin_notify_email', setting('store_email', 'sales@example.co.za')), $subject, $template, $data, $replyTo);
    }
}
