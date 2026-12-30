<?php
declare(strict_types=1);

/** @var string $token */
/** @var string $error */
/** @var callable $e */
/** @var callable $t */
?>
<section class="mnc-reg-shell mnc-auth-reset">
    <div class="mnc-reg-head">
        <h1 class="mnc-reg-title mnc-reg-title-accent"><?= $e($t('auth.reset_title')) ?></h1>
    </div>

    <form method="post" action="index.php?route=reset-password" class="mnc-reg-form">
        <input type="hidden" name="token" value="<?= $e($token) ?>">

        <div class="mnc-reg-body">
            <?php if ($error !== ''): ?>
                <div class="mnc-auth-banner-danger"><?= $e($error) ?></div>
            <?php endif; ?>

            <div class="mnc-reg-table">
                <div class="mnc-reg-row">
                    <label class="mnc-reg-label" for="mnc-reset-pw"><?= $e($t('auth.new_password')) ?></label>
                    <div class="mnc-reg-ctrl mnc-reg-stack">
                        <input type="password" id="mnc-reset-pw" name="password" required minlength="8" autocomplete="new-password">
                        <input type="password" id="mnc-reset-pw2" name="password_confirm" required minlength="8" autocomplete="new-password" aria-label="<?= $e($t('auth.password_confirm')) ?>">
                    </div>
                    <div class="mnc-reg-help">
                        Legen Sie hier Ihr neues Passwort fest (mind. 8 Zeichen) und wiederholen Sie die Eingabe im Feld darunter.
                    </div>
                </div>
            </div>
        </div>

        <div class="mnc-reg-foot">
            <button type="submit" class="mnc-reg-submit"><?= $e($t('auth.reset_button')) ?></button>
            <a href="index.php?route=login" class="mnc-reg-submit mnc-reg-submit-cancel">Abbrechen</a>
        </div>
    </form>
</section>
