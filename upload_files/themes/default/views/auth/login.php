<?php
declare(strict_types=1);

/** @var string $error */
/** @var string $identifier */
/** @var bool $rememberMe */
/** @var bool $registrationEnabled */
/** @var callable $e */
/** @var callable $t */

$rememberMe = (bool)($rememberMe ?? true);
?>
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
