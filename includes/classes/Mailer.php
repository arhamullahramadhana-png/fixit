<?php

declare(strict_types=1);

/**
 * Pengirim email transaksional lewat API Brevo.
 *
 * Konfigurasi dibaca dari environment variable:
 * - BREVO_API_KEY
 * - MAIL_FROM
 * - MAIL_FROM_NAME (opsional)
 */
final class Mailer
{
    private string $apiKey;
    private string $fromEmail;
    private string $fromName;

    public function __construct(?string $apiKey = null, ?string $fromEmail = null, ?string $fromName = null)
    {
        $this->apiKey = trim($apiKey ?? (string) (getenv('BREVO_API_KEY') ?: ''));
        $this->fromEmail = trim($fromEmail ?? (string) (getenv('MAIL_FROM') ?: ''));
        $this->fromName = trim($fromName ?? (string) (getenv('MAIL_FROM_NAME') ?: 'FIXIT'));

        if ($this->fromName === '') {
            $this->fromName = 'FIXIT';
        }
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '' && $this->fromEmail !== '';
    }

    /** Kirim email berisi tautan reset kata sandi. */
    public function sendPasswordReset(string $toEmail, string $toName, string $resetUrl): bool
    {
        $name = $toName !== '' ? $toName : $toEmail;
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

        $subject = 'Reset kata sandi akun FIXIT';

        $html = '<!doctype html><html lang="id"><body style="margin:0;padding:0;background:#eef3f5;font-family:Arial,Helvetica,sans-serif;color:#1f2933;">'
            . '<div style="max-width:520px;margin:0 auto;padding:32px 20px;">'
            . '<div style="background:#ffffff;border:1px solid #d9e2e8;border-radius:14px;padding:28px;">'
            . '<h1 style="margin:0 0 12px;font-size:20px;color:#0e7490;">Reset kata sandi FIXIT</h1>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.6;">Halo ' . $safeName . ',</p>'
            . '<p style="margin:0 0 20px;font-size:14px;line-height:1.6;">Kami menerima permintaan untuk mengatur ulang kata sandi akun FIXIT Anda. Klik tombol di bawah untuk membuat kata sandi baru.</p>'
            . '<p style="margin:0 0 20px;text-align:center;">'
            . '<a href="' . $safeUrl . '" style="display:inline-block;padding:12px 22px;border-radius:9px;background:#0e7490;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;">Buat kata sandi baru</a>'
            . '</p>'
            . '<p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#52606d;">Tautan ini berlaku selama <strong>60 menit</strong> dan hanya dapat digunakan sekali. Bila tombol tidak berfungsi, salin alamat berikut ke browser:</p>'
            . '<p style="margin:0 0 20px;font-size:12px;line-height:1.6;word-break:break-all;"><a href="' . $safeUrl . '" style="color:#0e7490;">' . $safeUrl . '</a></p>'
            . '<p style="margin:0;font-size:13px;line-height:1.6;color:#52606d;">Abaikan email ini jika Anda tidak meminta pengaturan ulang kata sandi. Kata sandi lama tetap berlaku.</p>'
            . '</div>'
            . '<p style="margin:18px 0 0;text-align:center;font-size:12px;color:#7b8794;">FIXIT - Asisten Pemecahan Masalah Perangkat</p>'
            . '</div></body></html>';

        $text = "Halo {$name},\n\n"
            . "Kami menerima permintaan untuk mengatur ulang kata sandi akun FIXIT Anda.\n"
            . "Buka tautan berikut untuk membuat kata sandi baru:\n\n"
            . "{$resetUrl}\n\n"
            . "Tautan berlaku selama 60 menit dan hanya dapat digunakan sekali.\n"
            . "Abaikan email ini jika Anda tidak meminta pengaturan ulang kata sandi.\n\n"
            . "Salam,\nTim FIXIT\n";

        $payload = [
            'sender' => [
                'name' => $this->fromName,
                'email' => $this->fromEmail,
            ],
            'to' => [[
                'email' => $toEmail,
                'name' => $name,
            ]],
            'subject' => $subject,
            'htmlContent' => $html,
            'textContent' => $text,
        ];

        [$ok, $status, $body] = $this->postJson($payload);

        if (!$ok) {
            $snippet = mb_substr(trim($body), 0, 300);
            error_log(sprintf('FIXIT mail error: HTTP %d %s', $status, $snippet));
        }

        return $ok;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{0: bool, 1: int, 2: string}
     */
    private function postJson(array $payload): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return [false, 0, 'Gagal menyusun payload JSON.'];
        }

        $endpoint = 'https://api.brevo.com/v3/smtp/email';
        $headers = [
            'accept: application/json',
            'content-type: application/json',
            'api-key: ' . $this->apiKey,
        ];

        if (function_exists('curl_init')) {
            $ch = curl_init($endpoint);
            if ($ch === false) {
                return [false, 0, 'Gagal menginisialisasi cURL.'];
            }

            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $json,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT        => 15,
            ]);

            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($body === false) {
                return [false, $status, $error !== '' ? $error : 'Permintaan cURL gagal.'];
            }

            return [$status >= 200 && $status < 300, $status, (string) $body];
        }

        $context = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => implode("\r\n", $headers) . "\r\n",
                'content'       => $json,
                'timeout'       => 15,
                'ignore_errors' => true,
            ],
        ]);

        $body = @file_get_contents($endpoint, false, $context);
        $status = 0;
        foreach (($http_response_header ?? []) as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $matches)) {
                $status = (int) $matches[1];
            }
        }

        if ($body === false) {
            return [false, $status, 'Permintaan HTTPS gagal. Periksa allow_url_fopen dan sertifikat CA.'];
        }

        return [$status >= 200 && $status < 300, $status, (string) $body];
    }
}
