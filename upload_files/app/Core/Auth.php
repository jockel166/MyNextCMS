<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

use MyNextCMS\Models\User;
use MyNextCMS\Services\Mailer;

/**
 * Authentifizierung, Registrierung (inkl. Double-Opt-In), Passwort-Reset, E-Mail-Bestätigung & Session-Tracking.
 */
final class Auth
{
    public const string SESSION_USER_KEY = '_mnc_user_id';

    /** @var array<string, mixed>|null */
    private ?array $currentUser = null;
    private bool $resolved = false;

    public function __construct(
        private readonly Database $db,
        private readonly Config $config,
        private readonly User $users,
        private readonly Permissions $permissions,
        private readonly Mailer $mailer,
        private readonly EventBus $events
    ) {
    }

    /** @return array<string, mixed>|null */
    public function user(): ?array
    {
        if ($this->resolved) {
            return $this->currentUser;
        }
        $this->resolved = true;

        $uid = (int)Session::get(self::SESSION_USER_KEY, 0);
        if ($uid <= 0) {
            $this->currentUser = null;
            return null;
        }

        $row = $this->users->findById($uid);
        if ($row === null || (int)$row['status'] !== User::STATUS_ACTIVE) {
            Session::remove(self::SESSION_USER_KEY);
            $this->currentUser = null;
            return null;
        }

        $this->currentUser = $row;
        return $this->currentUser;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function id(): int
    {
        $u = $this->user();
        return $u !== null ? (int)$u['id'] : 0;
    }

    public function can(string $permission): bool
    {
        return $this->permissions->can($this->user(), $permission);
    }

    public function hasMinRole(string $roleSlug): bool
    {
        return $this->permissions->hasMinRole($this->user(), $roleSlug);
    }

    /**
     * Meldet einen Benutzer per E-Mail (primär) oder Benutzername + Passwort an.
     *
     * @return array{ok: bool, error?: string, user?: array<string, mixed>}
     */
    public function attemptLogin(string $identifier, string $password, string $clientIp = '127.0.0.1'): array
    {
        $cleanId = trim($identifier);
        if ($cleanId === '' || $password === '') {
            return ['ok' => false, 'error' => 'Bitte E-Mail-Adresse und Passwort eingeben.'];
        }

        $isDemo = $this->config->isDemoMode();
        if (!$isDemo && !Security::checkRateLimit('auth_login', $clientIp, 10, 900)) {
            return ['ok' => false, 'error' => 'Zu viele Anmeldeversuche. Bitte warten Sie 15 Minuten.'];
        }

        $user = str_contains($cleanId, '@')
            ? $this->users->findByEmail($cleanId)
            : $this->users->findByUsername($cleanId);

        if ($user === null || !Security::verifyPassword($password, (string)$user['password_hash'])) {
            if (!$isDemo) {
                $this->audit(0, 'auth.login_failed', ['identifier' => mb_substr($cleanId, 0, 80)], $clientIp);
            }
            return ['ok' => false, 'error' => 'Sie haben einen falschen Benutzernamen oder ein falsches Passwort eingegeben!'];
        }

        $status = (int)$user['status'];
        if ($status === User::STATUS_PENDING) {
            return ['ok' => false, 'error' => 'Ihr Benutzerkonto wurde noch nicht aktiviert. Bitte prüfen Sie Ihr E-Mail-Postfach.'];
        }
        if ($status === User::STATUS_BANNED || (string)$user['role_slug'] === 'banned') {
            return ['ok' => false, 'error' => 'Dieses Benutzerkonto ist gesperrt.'];
        }

        $userId = (int)$user['id'];

        // Transparenter Passwort-Rehash (z. B. nach Migration von Legacy-MD5 auf Argon2id/Bcrypt)
        if (!$isDemo && Security::needsRehash((string)$user['password_hash'])) {
            $newHash = Security::hashPassword($password);
            $this->users->updatePasswordHash($userId, $newHash);
            $user['password_hash'] = $newHash;
        }

        Session::regenerate();
        Security::rotateCsrfToken();
        Session::set(self::SESSION_USER_KEY, $userId);

        if (!$isDemo) {
            $this->users->touchActivity($userId, true);
        }
        $this->currentUser = $user;
        $this->resolved = true;

        if (!$isDemo) {
            $this->audit($userId, 'auth.login', ['username' => (string)$user['username']], $clientIp);
            $this->events->dispatch('auth.logged_in', $user);
        }

        return ['ok' => true, 'user' => $user];
    }

    /**
     * 1-Klick-Anmeldung für konfigurierte Demo-Konten (ausschließlich im demo_mode aktiv, 0 DB-Schreibvorgänge).
     *
     * @return array{ok: bool, error?: string, user?: array<string, mixed>}
     */
    public function loginDemoAccount(string $accountKey): array
    {
        if (!$this->config->isDemoMode()) {
            return ['ok' => false, 'error' => 'Demo-Modus ist nicht aktiviert.'];
        }
        $accounts = $this->config->demoAccounts();
        $cleanKey = strtolower(trim($accountKey));
        if (!isset($accounts[$cleanKey])) {
            return ['ok' => false, 'error' => 'Unbekanntes Demo-Konto.'];
        }
        $id = $accounts[$cleanKey]['identifier'];
        $user = str_contains($id, '@')
            ? $this->users->findByEmail($id)
            : $this->users->findByUsername($id);
        if ($user === null || (int)$user['status'] !== User::STATUS_ACTIVE) {
            return ['ok' => false, 'error' => 'Das gewählte Demo-Konto ist derzeit nicht verfügbar.'];
        }

        Session::regenerate();
        Security::rotateCsrfToken();
        Session::set(self::SESSION_USER_KEY, (int)$user['id']);
        $this->currentUser = $user;
        $this->resolved = true;

        return ['ok' => true, 'user' => $user];
    }

    public function logout(string $clientIp = '127.0.0.1'): void
    {
        $isDemo = $this->config->isDemoMode();
        $user = $this->user();
        if ($user !== null && !$isDemo) {
            $this->audit((int)$user['id'], 'auth.logout', [], $clientIp);
            $this->events->dispatch('auth.logged_out', $user);
        }

        $sid = session_id();
        if ($sid !== '' && !$isDemo) {
            $this->db->delete('sessions', ['session_id' => $sid]);
        }

        Session::remove(self::SESSION_USER_KEY);
        Session::regenerate();
        Session::clearPersistent();
        Security::rotateCsrfToken();
        $this->currentUser = null;
        $this->resolved = true;
    }

    /**
     * Registriert einen neuen Benutzer inkl. optionalem Double-Opt-In per E-Mail
     * sowie optionalen Profildaten (Geschlecht, Geburtsdatum, Herkunftsland).
     *
     * @param array<string, mixed> $profile
     * @return array{ok: bool, error?: string, user_id?: int, requires_activation?: bool, requires_admin_activation?: bool, activation_token?: string}
     */
    public function register(
        string $username,
        string $email,
        string $password,
        string $passwordConfirm,
        string $clientIp = '127.0.0.1',
        string $baseUrl = '',
        array $profile = []
    ): array {
        if (!$this->config->getBool('registration_enabled', true)) {
            return ['ok' => false, 'error' => 'Die Registrierung ist derzeit deaktiviert.'];
        }

        if (!Security::checkRateLimit('auth_register', $clientIp, 5, 3600)) {
            return ['ok' => false, 'error' => 'Zu viele Registrierungsversuche. Bitte versuchen Sie es später erneut.'];
        }

        $cleanUser = trim($username);
        $cleanEmail = strtolower(trim($email));

        $minNameLen = max(2, min(20, $this->config->getInt('member_name_min', 3)));
        $maxNameLen = max($minNameLen, min(64, $this->config->getInt('member_name_max', 50)));
        if (mb_strlen($cleanUser) < $minNameLen || mb_strlen($cleanUser) > $maxNameLen || preg_match('/[\x00-\x1F\x7F<>"\'\\\\]/u', $cleanUser) === 1) {
            return ['ok' => false, 'error' => "Der Benutzername muss {$minNameLen}–{$maxNameLen} Zeichen lang sein und darf keine Steuer- oder HTML-Zeichen (<, >, \", ') enthalten."];
        }
        if (filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false || strlen($cleanEmail) > 191) {
            return ['ok' => false, 'error' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.'];
        }
        if (self::matchesPatternList($cleanUser, $this->config->getString('censor_usernames', ''))) {
            return ['ok' => false, 'error' => 'Dieser Benutzername ist reserviert oder gesperrt.'];
        }
        if (self::matchesPatternList($cleanEmail, $this->config->getString('censor_emails', ''))) {
            return ['ok' => false, 'error' => 'Diese E-Mail-Adresse bzw. Domain ist für die Registrierung gesperrt.'];
        }
        $minPwLen = max(6, min(32, $this->config->getInt('register_min_password_len', 8)));
        if (mb_strlen($password) < $minPwLen) {
            return ['ok' => false, 'error' => "Das Passwort muss mindestens {$minPwLen} Zeichen lang sein."];
        }
        if ($password !== $passwordConfirm) {
            return ['ok' => false, 'error' => 'Die eingegebenen Passwörter stimmen nicht überein.'];
        }

        if ($this->users->findByEmail($cleanEmail) !== null) {
            return ['ok' => false, 'error' => 'Diese E-Mail-Adresse ist bereits registriert.'];
        }
        if ($this->users->findByUsername($cleanUser) !== null) {
            return ['ok' => false, 'error' => 'Dieser Benutzername ist bereits vergeben.'];
        }

        $gender = trim((string)($profile['gender'] ?? ''));
        if (!in_array($gender, ['', 'm', 'w', 'd'], true)) {
            $gender = '';
        }

        $birthday = trim((string)($profile['birthday'] ?? ''));
        if ($birthday !== '' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $birthday, $bm) === 1) {
            if (!checkdate((int)$bm[2], (int)$bm[3], (int)$bm[1])) {
                $birthday = '';
            }
        } else {
            $birthday = '';
        }

        $country = strtoupper((string)preg_replace('/[^A-Za-z]/', '', (string)($profile['country_code'] ?? '')));
        $country = substr($country, 0, 3);
        if ($country !== '' && !isset(User::COUNTRIES[$country])) {
            $country = '';
        }

        $requireEmailActivation = $this->config->getBool('registration_require_activation', true);
        $adminApproval = $this->config->getString('register_activation_mode', 'auto') === 'admin';
        $requiresActivation = $requireEmailActivation || $adminApproval;
        $activationToken = ($requireEmailActivation && !$adminApproval) ? Security::randomHex(32) : '';

        $userId = $this->users->create([
            'email' => $cleanEmail,
            'username' => $cleanUser,
            'password_hash' => Security::hashPassword($password),
            'role_slug' => 'user',
            'status' => $requiresActivation ? User::STATUS_PENDING : User::STATUS_ACTIVE,
            'activation_token' => $activationToken,
            'gender' => $gender,
            'birthday' => $birthday !== '' ? $birthday : null,
            'country_code' => $country,
        ]);

        $siteName = $this->config->getString('site_name', 'MyNextCMS');
        $siteUrl = rtrim($baseUrl !== '' ? $baseUrl : $this->config->getString('site_url', 'http://localhost'), '/');

        if ($requireEmailActivation && !$adminApproval) {
            $link = $siteUrl . '/index.php?route=activate&token=' . $activationToken;
            $body = "Hallo {$cleanUser},\n\n"
                . "vielen Dank für Ihre Registrierung bei {$siteName}.\n"
                . "Bitte bestätigen Sie Ihre E-Mail-Adresse über folgenden Link:\n\n"
                . "{$link}\n\n"
                . "Falls Sie sich nicht registriert haben, ignorieren Sie diese Nachricht bitte.\n";
            $this->mailer->send($cleanEmail, "Konto aktivieren – {$siteName}", $body, false);
        }

        $this->audit($userId, 'auth.register', ['requires_activation' => $requiresActivation, 'admin_approval' => $adminApproval], $clientIp);
        $this->events->dispatch('auth.registered', ['id' => $userId, 'username' => $cleanUser, 'email' => $cleanEmail]);

        return [
            'ok' => true,
            'user_id' => $userId,
            'requires_activation' => $requiresActivation,
            'requires_admin_activation' => $adminApproval,
            'activation_token' => $activationToken,
        ];
    }

    /**
     * Aktiviert ein Benutzerkonto über den Double-Opt-In-Token.
     *
     * @return array{ok: bool, error?: string, username?: string}
     */
    public function activateAccount(string $token, string $clientIp = '127.0.0.1'): array
    {
        $user = $this->users->findByActivationToken($token);
        if ($user === null) {
            return ['ok' => false, 'error' => 'Der Aktivierungslink ist ungültig oder wurde bereits verwendet.'];
        }

        $userId = (int)$user['id'];
        $this->db->update('users', [
            'status' => User::STATUS_ACTIVE,
            'activation_token' => '',
        ], ['id' => $userId]);

        $this->audit($userId, 'auth.activated', [], $clientIp);
        $this->events->dispatch('auth.activated', $user);

        return ['ok' => true, 'username' => (string)$user['username']];
    }

    /**
     * Startet einen Passwort-Reset (neutrale Rückmeldung gegen E-Mail-Enumeration).
     *
     * @return array{ok: bool, error?: string, token?: string}
     */
    public function requestPasswordReset(string $email, string $clientIp = '127.0.0.1', string $baseUrl = ''): array
    {
        $cleanEmail = strtolower(trim($email));
        if (filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'error' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.'];
        }

        if (!Security::checkRateLimit('auth_reset', $clientIp, 5, 3600)) {
            return ['ok' => false, 'error' => 'Zu viele Anfragen. Bitte versuchen Sie es später erneut.'];
        }

        $user = $this->users->findByEmail($cleanEmail);
        if ($user === null || (int)$user['status'] !== User::STATUS_ACTIVE) {
            // Bewusst ok=true, um keine Konten preiszugeben
            return ['ok' => true];
        }

        $token = Security::randomHex(32);
        $expiresAt = time() + 3600;
        $userId = (int)$user['id'];

        $this->db->update('users', [
            'reset_token' => $token,
            'reset_expires_at' => $expiresAt,
        ], ['id' => $userId]);

        $siteName = $this->config->getString('site_name', 'MyNextCMS');
        $siteUrl = rtrim($baseUrl !== '' ? $baseUrl : $this->config->getString('site_url', 'http://localhost'), '/');
        $link = $siteUrl . '/index.php?route=reset-password&token=' . $token;

        $body = "Hallo {$user['username']},\n\n"
            . "Sie haben ein neues Passwort für {$siteName} angefordert.\n"
            . "Der folgende Link ist 60 Minuten gültig:\n\n"
            . "{$link}\n\n"
            . "Falls Sie diese Anfrage nicht gestellt haben, können Sie diese E-Mail ignorieren.\n";

        $this->mailer->send($cleanEmail, "Passwort zurücksetzen – {$siteName}", $body, false);
        $this->audit($userId, 'auth.reset_requested', [], $clientIp);

        return ['ok' => true, 'token' => $token];
    }

    /**
     * Setzt ein neues Passwort per Reset-Token.
     *
     * @return array{ok: bool, error?: string}
     */
    public function resetPassword(string $token, string $newPassword, string $confirmPassword, string $clientIp = '127.0.0.1'): array
    {
        if (mb_strlen($newPassword) < 8) {
            return ['ok' => false, 'error' => 'Das neue Passwort muss mindestens 8 Zeichen lang sein.'];
        }
        if ($newPassword !== $confirmPassword) {
            return ['ok' => false, 'error' => 'Die eingegebenen Passwörter stimmen nicht überein.'];
        }

        $user = $this->users->findByResetToken($token);
        if ($user === null || (int)$user['reset_expires_at'] < time()) {
            return ['ok' => false, 'error' => 'Der Zurücksetzen-Link ist ungültig oder abgelaufen.'];
        }

        $userId = (int)$user['id'];
        $this->users->updatePasswordHash($userId, Security::hashPassword($newPassword));
        $this->audit($userId, 'auth.password_reset', [], $clientIp);

        return ['ok' => true];
    }

    /**
     * Ändert das Passwort des aktuell angemeldeten Benutzers (mit Alt-Passwort-Prüfung).
     *
     * @return array{ok: bool, error?: string}
     */
    public function changePassword(
        int $userId,
        string $currentPassword,
        string $newPassword,
        string $confirmPassword,
        string $clientIp = '127.0.0.1'
    ): array {
        $user = $this->users->findById($userId);
        if ($user === null) {
            return ['ok' => false, 'error' => 'Benutzer nicht gefunden.'];
        }
        if (!Security::verifyPassword($currentPassword, (string)$user['password_hash'])) {
            return ['ok' => false, 'error' => 'Das aktuelle Passwort ist nicht korrekt.'];
        }
        if (mb_strlen($newPassword) < 8) {
            return ['ok' => false, 'error' => 'Das neue Passwort muss mindestens 8 Zeichen lang sein.'];
        }
        if ($newPassword !== $confirmPassword) {
            return ['ok' => false, 'error' => 'Die neuen Passwörter stimmen nicht überein.'];
        }

        $this->users->updatePasswordHash($userId, Security::hashPassword($newPassword));
        Session::regenerate();
        Security::rotateCsrfToken();
        $this->audit($userId, 'auth.password_changed', [], $clientIp);

        return ['ok' => true];
    }

    /**
     * Stößt eine E-Mail-Änderung mit Bestätigungs-Token an.
     *
     * @return array{ok: bool, error?: string, token?: string}
     */
    public function requestEmailChange(
        int $userId,
        string $newEmail,
        string $currentPassword,
        string $clientIp = '127.0.0.1',
        string $baseUrl = ''
    ): array {
        $user = $this->users->findById($userId);
        if ($user === null) {
            return ['ok' => false, 'error' => 'Benutzer nicht gefunden.'];
        }
        if (!Security::verifyPassword($currentPassword, (string)$user['password_hash'])) {
            return ['ok' => false, 'error' => 'Das aktuelle Passwort ist nicht korrekt.'];
        }

        $cleanEmail = strtolower(trim($newEmail));
        if (filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false || strlen($cleanEmail) > 191) {
            return ['ok' => false, 'error' => 'Bitte geben Sie eine gültige neue E-Mail-Adresse ein.'];
        }
        if ($cleanEmail === strtolower((string)$user['email'])) {
            return ['ok' => false, 'error' => 'Diese E-Mail-Adresse ist bereits hinterlegt.'];
        }
        if ($this->users->findByEmail($cleanEmail) !== null) {
            return ['ok' => false, 'error' => 'Diese E-Mail-Adresse wird bereits von einem anderen Konto verwendet.'];
        }

        $token = Security::randomHex(32);
        $this->db->update('users', [
            'pending_email' => $cleanEmail,
            'email_confirm_token' => $token,
        ], ['id' => $userId]);

        $siteName = $this->config->getString('site_name', 'MyNextCMS');
        $siteUrl = rtrim($baseUrl !== '' ? $baseUrl : $this->config->getString('site_url', 'http://localhost'), '/');
        $link = $siteUrl . '/index.php?route=confirm-email&token=' . $token;

        $body = "Hallo {$user['username']},\n\n"
            . "bitte bestätigen Sie Ihre neue E-Mail-Adresse für {$siteName} über folgenden Link:\n\n"
            . "{$link}\n";

        $this->mailer->send($cleanEmail, "Neue E-Mail-Adresse bestätigen – {$siteName}", $body, false);
        $this->audit($userId, 'auth.email_change_requested', ['pending_email' => $cleanEmail], $clientIp);

        return ['ok' => true, 'token' => $token];
    }

    /**
     * Bestätigt die neue E-Mail-Adresse per Token.
     *
     * @return array{ok: bool, error?: string, email?: string}
     */
    public function confirmEmailChange(string $token, string $clientIp = '127.0.0.1'): array
    {
        $user = $this->users->findByEmailConfirmToken($token);
        if ($user === null || (string)$user['pending_email'] === '') {
            return ['ok' => false, 'error' => 'Der Bestätigungslink ist ungültig oder wurde bereits verwendet.'];
        }

        $newEmail = strtolower((string)$user['pending_email']);
        $conflict = $this->users->findByEmail($newEmail);
        if ($conflict !== null && (int)$conflict['id'] !== (int)$user['id']) {
            return ['ok' => false, 'error' => 'Die E-Mail-Adresse wurde zwischenzeitlich bereits vergeben.'];
        }

        $userId = (int)$user['id'];
        $this->db->update('users', [
            'email' => $newEmail,
            'pending_email' => '',
            'email_confirm_token' => '',
        ], ['id' => $userId]);

        $this->audit($userId, 'auth.email_changed', ['email' => $newEmail], $clientIp);

        return ['ok' => true, 'email' => $newEmail];
    }

    /**
     * Protokolliert die aktuelle Sitzung in mnc_sessions (Basis für „Wer ist online?“).
     */
    public function trackSession(Request $request, string $routePath): void
    {
        $sid = session_id();
        if ($sid === '') {
            return;
        }

        $now = time();
        $expires = $now + 900;
        $userId = $this->id();
        $ua = $request->userAgent();
        $isBot = preg_match('/bot|crawl|spider|slurp|bingpreview|duckduck/i', $ua) ? 1 : 0;

        $exists = $this->db->fetchValue(
            'SELECT session_id FROM ' . $this->db->table('sessions') . ' WHERE session_id = ? LIMIT 1',
            [$sid]
        );

        $data = [
            'user_id' => $userId,
            'ip_address' => mb_substr($request->clientIp(), 0, 45),
            'user_agent' => $ua,
            'current_path' => mb_substr($routePath, 0, 255),
            'is_bot' => $isBot,
            'expires_at' => $expires,
            'updated_at' => $now,
        ];

        if ($exists !== null) {
            $this->db->update('sessions', $data, ['session_id' => $sid]);
        } else {
            $data['session_id'] = $sid;
            $this->db->insert('sessions', $data);
        }

        if ($userId > 0) {
            $this->users->touchActivity($userId, false);
        }
    }

    /**
     * Schreibt ein Sicherheits-/Audit-Ereignis in mnc_audit_log.
     *
     * @param array<string, mixed> $context
     */
    public function audit(int $userId, string $action, array $context = [], string $ip = ''): void
    {
        $this->db->insert('audit_log', [
            'user_id' => $userId,
            'action' => mb_substr($action, 0, 64),
            'context_json' => (string)json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip_address' => mb_substr($ip, 0, 45),
            'created_at' => time(),
        ]);
    }

    /**
     * Prüft, ob ein Wert (Benutzername oder E-Mail) gegen eine Zeilen-/Komma-Sperrliste verstößt.
     * Unterstützt: `{wort}` = exakter Treffer, `*`/`?` = Wildcard-Muster, sonst Teilübereinstimmung.
     */
    private static function matchesPatternList(string $value, string $list): bool
    {
        $cleanList = trim($list);
        if ($cleanList === '') {
            return false;
        }
        $valLower = mb_strtolower($value, 'UTF-8');
        $entries = preg_split('/[\r\n,;]+/', $cleanList) ?: [];
        foreach ($entries as $raw) {
            $pat = trim($raw);
            if ($pat === '') {
                continue;
            }
            if (str_starts_with($pat, '{') && str_ends_with($pat, '}') && mb_strlen($pat) > 2) {
                $exact = mb_strtolower(trim(mb_substr($pat, 1, -1)), 'UTF-8');
                if ($exact !== '' && $valLower === $exact) {
                    return true;
                }
                continue;
            }
            if (str_contains($pat, '*') || str_contains($pat, '?')) {
                if (fnmatch($pat, $value, FNM_CASEFOLD)) {
                    return true;
                }
                continue;
            }
            if (str_contains($valLower, mb_strtolower($pat, 'UTF-8'))) {
                return true;
            }
        }
        return false;
    }
}
