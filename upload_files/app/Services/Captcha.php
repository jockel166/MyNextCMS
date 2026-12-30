<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Core\Config;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;

/**
 * Multi-Provider-Captcha & Anti-Spam-Service (Lokales GD-Captcha, Cloudflare Turnstile, Google reCAPTCHA v2,
 * Honeypot, Zeitprüfung & Wortfilter).
 */
final class Captcha
{
    public const string SESSION_ANSWER_KEY = '_mnc_captcha_answer';
    public const string SESSION_TIME_KEY = '_mnc_captcha_time';

    private bool $bypassed = false;

    public function __construct(
        private readonly Config $config
    ) {
    }

    public function setBypassed(bool $bypassed): void
    {
        $this->bypassed = $bypassed;
    }

    public function isEnabled(): bool
    {
        if ($this->bypassed) {
            return false;
        }
        return $this->config->getBool('captcha_enabled', true);
    }

    public function provider(): string
    {
        $p = strtolower($this->config->getString('captcha_provider', 'local'));
        return in_array($p, ['local', 'turnstile', 'recaptcha'], true) ? $p : 'local';
    }

    /**
     * Erzeugt eine neue lokale Captcha-Challenge (Session-gespeichert) inkl. optionaler GD-PNG-Data-URI.
     *
     * @return array{question: string, image_data_uri: string, answer: string}
     */
    public function generateLocalChallenge(): array
    {
        $a = random_int(2, 19);
        $b = random_int(1, 15);
        $op = random_int(0, 1) === 0 ? '+' : '-';
        if ($op === '-' && $b > $a) {
            [$a, $b] = [$b, $a];
        }
        $answer = $op === '+' ? (string)($a + $b) : (string)($a - $b);
        $text = "{$a} {$op} {$b} = ?";

        Session::set(self::SESSION_ANSWER_KEY, hash('sha256', strtolower($answer)));
        Session::set(self::SESSION_TIME_KEY, time());

        $dataUri = '';
        if (extension_loaded('gd')) {
            $dataUri = $this->renderLocalPngDataUri($text);
        }

        return [
            'question' => $text,
            'image_data_uri' => $dataUri,
            'answer' => $answer,
        ];
    }

    /**
     * Rendert das Captcha-Widget entsprechend dem konfigurierten Provider.
     */
    public function renderWidget(): string
    {
        if (!$this->isEnabled()) {
            return '';
        }

        $provider = $this->provider();
        $siteKey = Security::escape($this->config->getString('captcha_sitekey', ''));

        if ($provider === 'turnstile' && $siteKey !== '') {
            return '<div class="mnc-captcha-box">'
                . '<div class="cf-turnstile" data-sitekey="' . $siteKey . '"></div>'
                . '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>'
                . '</div>';
        }

        if ($provider === 'recaptcha' && $siteKey !== '') {
            return '<div class="mnc-captcha-box">'
                . '<div class="g-recaptcha" data-sitekey="' . $siteKey . '"></div>'
                . '<script src="https://www.google.com/recaptcha/api.js" async defer></script>'
                . '</div>';
        }

        // Standard: 100 % lokales DSGVO-konformes Captcha (0 externe CDNs)
        $challenge = $this->generateLocalChallenge();
        $imgHtml = $challenge['image_data_uri'] !== ''
            ? '<img class="mnc-captcha-img" src="' . $challenge['image_data_uri'] . '" alt="Sicherheitsfrage" width="170" height="48">'
            : '<strong class="mnc-captcha-text">' . Security::escape($challenge['question']) . '</strong>';

        return '<div class="mnc-captcha-box">'
            . '<label class="mnc-field">'
            . '<span>Sicherheitsprüfung (Spam-Schutz)</span>'
            . '<div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">'
            . $imgHtml
            . '<input type="text" name="_mnc_captcha" inputmode="numeric" autocomplete="off" required placeholder="Ergebnis" style="max-width:140px;">'
            . '</div>'
            . '</label>'
            . '</div>';
    }

    /**
     * Prüft die Captcha-Antwort aus dem Request.
     */
    public function verify(Request $request): bool
    {
        if (!$this->isEnabled()) {
            return true;
        }

        $provider = $this->provider();
        $secret = $this->config->getString('captcha_secretkey', '');

        if ($provider === 'turnstile' && $secret !== '') {
            $token = $request->postString('cf-turnstile-response');
            return $this->verifyRemote('https://challenges.cloudflare.com/turnstile/v0/siteverify', $secret, $token, $request->clientIp());
        }

        if ($provider === 'recaptcha' && $secret !== '') {
            $token = $request->postString('g-recaptcha-response');
            return $this->verifyRemote('https://www.google.com/recaptcha/api/siteverify', $secret, $token, $request->clientIp());
        }

        return $this->verifyLocal($request->postString('_mnc_captcha'));
    }

    public function verifyLocal(string $submittedAnswer): bool
    {
        $expectedHash = (string)Session::get(self::SESSION_ANSWER_KEY, '');
        $createdAt = (int)Session::get(self::SESSION_TIME_KEY, 0);
        Session::remove(self::SESSION_ANSWER_KEY);
        Session::remove(self::SESSION_TIME_KEY);

        if ($expectedHash === '' || $createdAt <= 0 || (time() - $createdAt) > 900) {
            return false;
        }

        $clean = strtolower(trim($submittedAnswer));
        if ($clean === '') {
            return false;
        }

        return hash_equals($expectedHash, hash('sha256', $clean));
    }

    /**
     * Rendert unsichtbaren Honeypot + signierten Zeitstempel (erkennt Bots, die Formulare in < 2 Sek. absenden).
     */
    public static function renderFormGuard(string $appSecret = ''): string
    {
        $ts = (string)time();
        $sig = hash_hmac('sha256', $ts, $appSecret !== '' ? $appSecret : 'mnc_guard');
        return '<div class="mnc-hp" aria-hidden="true">'
            . '<label>Leave empty <input type="text" name="_mnc_hp_url" tabindex="-1" autocomplete="off"></label>'
            . '</div>'
            . '<input type="hidden" name="_mnc_ts" value="' . Security::escape($ts) . '">'
            . '<input type="hidden" name="_mnc_ts_sig" value="' . Security::escape($sig) . '">';
    }

    public static function verifyFormGuard(Request $request, string $appSecret = '', int $minSeconds = 2, int $maxSeconds = 7200): bool
    {
        if ($request->postString('_mnc_hp_url') !== '') {
            return false;
        }
        $ts = $request->postString('_mnc_ts');
        $sig = $request->postString('_mnc_ts_sig');
        if (!ctype_digit($ts) || $sig === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $ts, $appSecret !== '' ? $appSecret : 'mnc_guard');
        if (!hash_equals($expected, $sig)) {
            return false;
        }
        $elapsed = time() - (int)$ts;
        return $elapsed >= $minSeconds && $elapsed <= $maxSeconds;
    }

    /**
     * Ersetzt konfigurierte verbotene Wörter (komma- oder zeilengetrennt) durch ***.
     * `{wort}` ersetzt ausschließlich exakte Einzelwörter; `wort` ersetzt alle Teilübereinstimmungen (z. B. Hund -> H***).
     */
    public function censorText(string $text): string
    {
        $rawList = trim($this->config->getString('word_filter', ''));
        if ($rawList === '' || $text === '') {
            return $text;
        }

        $words = preg_split('/[\r\n,;]+/', $rawList) ?: [];
        foreach ($words as $word) {
            $w = trim($word);
            if ($w === '') {
                continue;
            }
            $exactOnly = false;
            if (str_starts_with($w, '{') && str_ends_with($w, '}') && mb_strlen($w) > 2) {
                $exactOnly = true;
                $w = trim(mb_substr($w, 1, -1));
            }
            if (mb_strlen($w) < 2) {
                continue;
            }
            $pattern = $exactOnly
                ? '/\b' . preg_quote($w, '/') . '\b/iu'
                : '/' . preg_quote($w, '/') . '/iu';
            $text = (string)preg_replace($pattern, str_repeat('*', min(8, mb_strlen($w))), $text);
        }

        return $text;
    }

    private function verifyRemote(string $endpoint, string $secret, string $token, string $ip): bool
    {
        if ($token === '') {
            return false;
        }

        $postData = http_build_query([
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $ip,
        ]);

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $postData,
                'timeout' => 8,
            ],
        ]);

        $raw = @file_get_contents($endpoint, false, $ctx);
        if (!is_string($raw) || $raw === '') {
            return false;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) && !empty($decoded['success']);
    }

    /**
     * Erzeugt eine neue lokale Zeichen-Captcha-Challenge (6 gut lesbare Zeichen, Session-gespeichert)
     * inkl. GD-PNG-Binärdaten & Data-URI (0 externe Schriftarten, 100 % DSGVO-lokal).
     *
     * @return array{code: string, png: string, image_data_uri: string}
     */
    public function generateCodeChallenge(int $length = 6): array
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIdx = strlen($alphabet) - 1;
        $len = max(4, min(8, $length));
        $code = '';
        for ($i = 0; $i < $len; $i++) {
            $code .= $alphabet[random_int(0, $maxIdx)];
        }

        Session::set(self::SESSION_ANSWER_KEY, hash('sha256', strtolower($code)));
        Session::set(self::SESSION_TIME_KEY, time());

        $png = '';
        if (extension_loaded('gd')) {
            $png = $this->renderCodePngBinary($code);
        }

        return [
            'code' => $code,
            'png' => $png,
            'image_data_uri' => $png !== '' ? 'data:image/png;base64,' . base64_encode($png) : '',
        ];
    }

    /**
     * Rendert eine gut lesbare, leicht geneigte Zeichen-Captcha-Grafik als PNG-Binärstring (reines GD).
     */
    private function renderCodePngBinary(string $code): string
    {
        $w = 176;
        $h = 48;
        $im = imagecreatetruecolor($w, $h);
        if ($im === false) {
            return '';
        }

        $bg = imagecolorallocate($im, 240, 245, 242);
        $border = imagecolorallocate($im, 200, 214, 206);
        $waveCol = imagecolorallocate($im, 148, 168, 157);
        $noiseCol = imagecolorallocate($im, 178, 196, 185);
        $dotCol = imagecolorallocate($im, 160, 176, 168);

        imagefilledrectangle($im, 0, 0, $w - 1, $h - 1, $bg);

        // Sanfte Störlinien & Punkte
        for ($i = 0; $i < 4; $i++) {
            imageline($im, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $noiseCol);
        }
        for ($i = 0; $i < 45; $i++) {
            imagesetpixel($im, random_int(2, $w - 3), random_int(2, $h - 3), $dotCol);
        }

        // Sanfte Wellenlinie durch das Bild
        $amp = random_int(4, 7);
        $phase = random_int(0, 628) / 100.0;
        $midY = (int)($h / 2) + random_int(-3, 3);
        $prevX = 4;
        $prevY = $midY;
        for ($x = 6; $x < $w - 4; $x += 4) {
            $y = (int)round($midY + sin(($x / 22.0) + $phase) * $amp);
            imageline($im, $prevX, $prevY, $x, $y, $waveCol);
            $prevX = $x;
            $prevY = $y;
        }

        // Zeichen einzeln leicht vergrößert & geneigt einsetzen (ohne externe TTF-Abhängigkeit)
        $len = strlen($code);
        $slotW = ($w - 18) / max(1, $len);
        $palette = [
            [24, 52, 37],
            [18, 68, 42],
            [42, 62, 50],
            [30, 74, 48],
        ];

        for ($i = 0; $i < $len; $i++) {
            $ch = $code[$i];
            $glyph = imagecreatetruecolor(18, 22);
            if ($glyph === false) {
                continue;
            }
            $gBg = imagecolorallocate($glyph, 255, 0, 255);
            imagecolortransparent($glyph, $gBg);
            imagefilledrectangle($glyph, 0, 0, 17, 21, $gBg);

            $rgb = $palette[random_int(0, count($palette) - 1)];
            $fg = imagecolorallocate($glyph, $rgb[0], $rgb[1], $rgb[2]);
            imagestring($glyph, 5, 4, 3, $ch, $fg);

            // Auf 26x32 skalieren für kräftige, gut lesbare Buchstaben
            $scaled = imagecreatetruecolor(26, 32);
            if ($scaled !== false) {
                $sBg = imagecolorallocate($scaled, 255, 0, 255);
                imagecolortransparent($scaled, $sBg);
                imagefilledrectangle($scaled, 0, 0, 25, 31, $sBg);
                imagecopyresized($scaled, $glyph, 0, 0, 0, 0, 26, 32, 18, 22);

                $angle = random_int(-14, 14);
                $rot = imagerotate($scaled, $angle, $sBg);
                if ($rot !== false) {
                    imagecolortransparent($rot, $sBg);
                    $rw = imagesx($rot);
                    $rh = imagesy($rot);
                    $destX = (int)round(9 + ($i * $slotW) + random_int(-2, 2));
                    $destY = (int)round((($h - $rh) / 2) + random_int(-4, 4));
                    imagecopy($im, $rot, $destX, $destY, 0, 0, $rw, $rh);
                    unset($rot);
                }
                unset($scaled);
            }
            unset($glyph);
        }

        imagerectangle($im, 0, 0, $w - 1, $h - 1, $border);

        ob_start();
        imagepng($im);
        $png = (string)ob_get_clean();
        unset($im);

        return $png;
    }

    private function renderLocalPngDataUri(string $text): string
    {
        $w = 170;
        $h = 48;
        $im = imagecreatetruecolor($w, $h);
        if ($im === false) {
            return '';
        }

        $bg = imagecolorallocate($im, 236, 247, 241);
        $fg = imagecolorallocate($im, 15, 81, 45);
        $lineCol = imagecolorallocate($im, 167, 219, 190);
        imagefilledrectangle($im, 0, 0, $w, $h, $bg);

        for ($i = 0; $i < 6; $i++) {
            imageline($im, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $lineCol);
        }

        imagestring($im, 5, 22, 16, $text, $fg);

        ob_start();
        imagepng($im);
        $png = (string)ob_get_clean();
        unset($im);

        return $png !== '' ? 'data:image/png;base64,' . base64_encode($png) : '';
    }
}
