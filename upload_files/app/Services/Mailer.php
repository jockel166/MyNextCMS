<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Core\Config;

/**
 * Zero-Dependency E-Mail-Versand (PHP mail(), natives SMTP mit STARTTLS/SMTPS/AUTH LOGIN, Memory-Transport für Tests).
 */
final class Mailer
{
    private string $lastError = '';

    /** @var list<array{to: string, subject: string, body: string, is_html: bool, from: string}> */
    private array $sentLog = [];

    public function __construct(
        private readonly Config $config
    ) {
    }

    public function lastError(): string
    {
        return $this->lastError;
    }

    /**
     * @return list<array{to: string, subject: string, body: string, is_html: bool, from: string}>
     */
    public function sentLog(): array
    {
        return $this->sentLog;
    }

    public function send(string $to, string $subject, string $body, bool $isHtml = false, ?string $replyTo = null, ?string $fromNameOverride = null): bool
    {
        $this->lastError = '';
        if ($this->config->isDemoMode()) {
            $this->lastError = 'Demo-Modus (Nur-Lesen): Der E-Mail-Versand ist deaktiviert.';
            return false;
        }
        $toClean = self::sanitizeHeaderValue($to);
        if (filter_var($toClean, FILTER_VALIDATE_EMAIL) === false) {
            $this->lastError = 'Ungültige Empfänger-E-Mail-Adresse.';
            return false;
        }

        $fromEmail = self::sanitizeHeaderValue($this->config->getString('site_email', 'noreply@localhost'));
        if (filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false) {
            $fromEmail = 'noreply@localhost';
        }
        $rawFromName = ($fromNameOverride !== null && trim($fromNameOverride) !== '')
            ? $fromNameOverride
            : $this->config->getString('site_name', 'MyNextCMS');
        $fromName = self::sanitizeHeaderValue($rawFromName);
        $cleanSubject = self::sanitizeHeaderValue($subject);

        if ($isHtml) {
            $footerHtml = trim($this->config->getString('mail_footer_html', ''));
            if ($footerHtml !== '') {
                $body .= "\n" . $footerHtml;
            }
        } else {
            $footerText = trim($this->config->getString('mail_footer_text', ''));
            if ($footerText !== '') {
                $body = rtrim($body) . "\n\n--\n" . $footerText . "\n";
            }
        }

        $transport = strtolower($this->config->getString('mail_transport', 'php'));

        if ($transport === 'memory') {
            $this->sentLog[] = [
                'to' => $toClean,
                'subject' => $cleanSubject,
                'body' => $body,
                'is_html' => $isHtml,
                'from' => $fromEmail,
                'from_name' => $fromName,
            ];
            return true;
        }

        if ($transport === 'smtp') {
            return $this->sendViaSmtp($toClean, $fromEmail, $fromName, $cleanSubject, $body, $isHtml, $replyTo);
        }

        return $this->sendViaPhpMail($toClean, $fromEmail, $fromName, $cleanSubject, $body, $isHtml, $replyTo);
    }

    private function sendViaPhpMail(
        string $to,
        string $fromEmail,
        string $fromName,
        string $subject,
        string $body,
        bool $isHtml,
        ?string $replyTo
    ): bool {
        $headers = $this->buildHeaders($fromEmail, $fromName, $isHtml, $replyTo);
        $encodedSubject = self::encodeMimeHeader($subject);
        $ok = @mail($to, $encodedSubject, $body, implode("\r\n", $headers));
        if (!$ok) {
            $this->lastError = 'PHP mail() konnte die E-Mail nicht versenden.';
        }
        return $ok;
    }

    private function sendViaSmtp(
        string $to,
        string $fromEmail,
        string $fromName,
        string $subject,
        string $body,
        bool $isHtml,
        ?string $replyTo
    ): bool {
        $host = trim($this->config->getString('smtp_host', ''));
        $port = $this->config->getInt('smtp_port', 587);
        $encryption = strtolower($this->config->getString('smtp_encryption', 'tls'));
        $user = $this->config->getString('smtp_user', '');
        $pass = $this->config->getString('smtp_pass', '');

        if ($host === '' || $port <= 0 || $port > 65535) {
            $this->lastError = 'SMTP-Host oder Port ist nicht konfiguriert.';
            return false;
        }

        $scheme = ($encryption === 'ssl' || $encryption === 'smtps') ? 'ssl://' : 'tcp://';
        $errno = 0;
        $errstr = '';
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $socket = @stream_socket_client($scheme . $host . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!is_resource($socket)) {
            $this->lastError = "SMTP-Verbindung fehlgeschlagen ({$errno}): {$errstr}";
            return false;
        }

        stream_set_timeout($socket, 15);

        try {
            $this->smtpExpect($socket, [220]);
            $ehloHost = preg_replace('/[^a-z0-9.\-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
            $this->smtpCommand($socket, 'EHLO ' . $ehloHost, [250]);

            if ($encryption === 'tls' || $encryption === 'starttls') {
                $this->smtpCommand($socket, 'STARTTLS', [220]);
                $crypto = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
                if ($crypto !== true) {
                    throw new \RuntimeException('STARTTLS-Handshake fehlgeschlagen.');
                }
                $this->smtpCommand($socket, 'EHLO ' . $ehloHost, [250]);
            }

            if ($user !== '') {
                $this->smtpCommand($socket, 'AUTH LOGIN', [334]);
                $this->smtpCommand($socket, base64_encode($user), [334]);
                $this->smtpCommand($socket, base64_encode($pass), [235]);
            }

            $this->smtpCommand($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
            $this->smtpCommand($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
            $this->smtpCommand($socket, 'DATA', [354]);

            $headers = $this->buildHeaders($fromEmail, $fromName, $isHtml, $replyTo);
            $headers[] = 'To: <' . $to . '>';
            $headers[] = 'Subject: ' . self::encodeMimeHeader($subject);
            $headers[] = 'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000';

            $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
            $normalizedBody = str_replace("\n.", "\n..", $normalizedBody);
            $normalizedBody = str_replace("\n", "\r\n", $normalizedBody);

            $payload = implode("\r\n", $headers) . "\r\n\r\n" . $normalizedBody . "\r\n.\r\n";
            fwrite($socket, $payload);
            $this->smtpExpect($socket, [250]);
            $this->smtpCommand($socket, 'QUIT', [221]);

            fclose($socket);
            return true;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            @fclose($socket);
            return false;
        }
    }

    /**
     * @param resource $socket
     * @param list<int> $expectedCodes
     */
    private function smtpCommand($socket, string $command, array $expectedCodes): void
    {
        fwrite($socket, $command . "\r\n");
        $this->smtpExpect($socket, $expectedCodes);
    }

    /**
     * @param resource $socket
     * @param list<int> $expectedCodes
     */
    private function smtpExpect($socket, array $expectedCodes): void
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new \RuntimeException('Unerwartete SMTP-Antwort (' . $code . '): ' . trim($response));
        }
    }

    /** @return list<string> */
    private function buildHeaders(string $fromEmail, string $fromName, bool $isHtml, ?string $replyTo): array
    {
        $headers = [
            'MIME-Version: 1.0',
            'From: ' . self::encodeMimeHeader($fromName) . ' <' . $fromEmail . '>',
            'Content-Type: ' . ($isHtml ? 'text/html' : 'text/plain') . '; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'X-Mailer: MyNextCMS/' . \MyNextCMS\Core\Version::VERSION,
        ];

        if ($replyTo !== null && $replyTo !== '') {
            $cleanReply = self::sanitizeHeaderValue($replyTo);
            if (filter_var($cleanReply, FILTER_VALIDATE_EMAIL) !== false) {
                $headers[] = 'Reply-To: <' . $cleanReply . '>';
            }
        }

        return $headers;
    }

    public static function sanitizeHeaderValue(string $value): string
    {
        return trim(str_replace(["\r", "\n", "\0"], '', $value));
    }

    public static function encodeMimeHeader(string $text): string
    {
        $clean = self::sanitizeHeaderValue($text);
        if (preg_match('/^[\x20-\x7E]*$/', $clean)) {
            return $clean;
        }
        return '=?UTF-8?B?' . base64_encode($clean) . '?=';
    }
}
