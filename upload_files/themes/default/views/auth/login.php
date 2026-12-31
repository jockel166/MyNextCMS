<?php
declare(strict_types=1);

/** @var string $error */
/** @var string $identifier */
/** @var bool $rememberMe */
/** @var bool $registrationEnabled */
/** @var bool|null $isDemoMode */
/** @var array<string, array{key: string, label: string, identifier: string, password: string, role_label: string}>|null $demoAccounts */
/** @var callable $e */
/** @var callable $t */

$rememberMe = (bool)($rememberMe ?? true);
$isDemoMode = !empty($isDemoMode);
$demoAccounts = is_array($demoAccounts ?? null) ? $demoAccounts : [];
?>
<?php if ($isDemoMode && $demoAccounts !== []): ?>
<section class="mnc-card" style="margin-bottom:1rem;border-left:4px solid #f59e0b;padding:1rem 1.15rem;">
    <h2 style="margin:0 0 0.45rem;font-size:1.05rem;">Live-Demo Zugänge (Nur-Lesen-Modus)</h2>
    <p class="mnc-muted" style="margin:0 0 0.85rem;font-size:0.86rem;">
        Testen Sie MyNextCMS direkt als <strong>Demo-Benutzer</strong> oder werfen Sie als <strong>Demo-Administrator</strong> einen vollständigen Blick ins Admin-CP (ACP). Änderungen, Uploads, E-Mails und Löschvorgänge sind deaktiviert.
    </p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:0.75rem;">
        <?php foreach ($demoAccounts as $acc): ?>
            <div style="padding:0.8rem 0.9rem;border:1px solid var(--mnc-border);border-radius:8px;background:var(--mnc-surface-alt);">
                <div style="font-weight:700;margin-bottom:0.25rem;"><?= $e($acc['label']) ?></div>
                <?php if ($acc['role_label'] !== ''): ?>
                    <div class="mnc-muted" style="font-size:0.78rem;margin-bottom:0.45rem;"><?= $e($acc['role_label']) ?></div>
                <?php endif; ?>
                <div style="font-size:0.82rem;line-height:1.5;margin-bottom:0.65rem;">
                    E-Mail: <code><?= $e($acc['identifier']) ?></code><br>
                    <?php if ($acc['password'] !== ''): ?>
                        Passwort: <code><?= $e($acc['password']) ?></code>
                    <?php endif; ?>
                </div>
                <form method="post" action="index.php?route=demo-login" style="margin:0;">
                    <input type="hidden" name="account" value="<?= $e($acc['key']) ?>">
                    <?php if ($acc['key'] === 'admin'): ?>
                        <input type="hidden" name="goto" value="acp">
                    <?php endif; ?>
                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">
                        Direkt als <?= $e($acc['label']) ?> anmelden
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<section class="mnc-reg-shell mnc-auth-login">
    <div class="mnc-reg-head">
        <h1 class="mnc-reg-title mnc-reg-title-accent"><?= $e($t('auth.login_title')) ?></h1>
    </div>

    <form method="post" action="index.php?route=login" class="mnc-reg-form">
        <div class="mnc-reg-body">
            <?php if ($error !== ''): ?>
                <div class="mnc-auth-banner-danger"><?= $e($error) ?></div>
            <?php endif; ?>

            <div class="mnc-reg-table">
                <!-- Benutzername / E-Mail -->
                <div class="mnc-reg-row">
                    <label class="mnc-reg-label" for="mnc-login-id">Benutzername</label>
                    <div class="mnc-reg-ctrl">
                        <input
                            type="text"
                            id="mnc-login-id"
                            name="identifier"
                            value="<?= $e($identifier) ?>"
                            required
                            autofocus
                            autocomplete="username"
                        >
                    </div>
                    <div class="mnc-reg-help">
                        <a href="index.php?route=register" class="mnc-auth-inline-link">Kein Benutzerkonto? Registrieren Sie sich jetzt!</a>
                    </div>
                </div>

                <!-- Passwort -->
                <div class="mnc-reg-row">
                    <label class="mnc-reg-label" for="mnc-login-pw">Passwort</label>
                    <div class="mnc-reg-ctrl">
                        <input
                            type="password"
                            id="mnc-login-pw"
                            name="password"
                            required
                            autocomplete="current-password"
                        >
                    </div>
                    <div class="mnc-reg-help">
                        <a href="index.php?route=forgot-password" class="mnc-auth-inline-link">Benutzername oder Passwort vergessen? Kein Problem!</a>
                    </div>
                </div>

                <!-- Dauerhaft speichern -->
                <div class="mnc-reg-row mnc-auth-row-remember">
                    <span class="mnc-reg-label" aria-hidden="true"></span>
                    <div class="mnc-auth-remember-wrap">
                        <label class="mnc-auth-remember">
                            <input type="checkbox" name="remember_me" value="1"<?= $rememberMe ? ' checked' : '' ?>>
                            <span>Anmeldedaten dauerhaft speichern</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="mnc-reg-foot">
            <button type="submit" class="mnc-reg-submit"><?= $e($t('auth.login_title')) ?></button>
        </div>
    </form>
</section>
