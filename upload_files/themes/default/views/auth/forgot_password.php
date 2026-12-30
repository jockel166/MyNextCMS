<?php
declare(strict_types=1);

/** @var string $error */
/** @var string $email */
/** @var bool $resetSent */
/** @var bool $captchaEnabled */
/** @var string $captchaProvider */
/** @var array{code: string, png: string, image_data_uri: string}|null $captchaChallenge */
/** @var string $captchaWidgetHtml */
/** @var callable $e */
/** @var callable $t */

$resetSent = (bool)($resetSent ?? false);
$captchaEnabled = (bool)($captchaEnabled ?? false);
$captchaProvider = (string)($captchaProvider ?? 'local');
?>
<?php if ($resetSent): ?>
    <section class="mnc-reg-shell mnc-auth-forgot-done">
        <div class="mnc-reg-head">
            <h1 class="mnc-reg-title mnc-reg-title-accent">Passwort angefordert</h1>
        </div>
        <div class="mnc-reg-disabled-body">
            <div class="mnc-reg-notice-success">
                <p>Ihre Anfrage wurde erfolgreich übermittelt.</p>
                <p>Falls ein aktives Benutzerkonto mit der angegebenen E-Mail-Adresse existiert, finden Sie in Ihrem E-Mail-Postfach einen einmalig verwendbaren Link zum Festlegen eines neuen Passworts.</p>
            </div>
            <div class="mnc-reg-notice-redirect">
                <p>Sie werden in wenigen Sekunden weitergeleitet, wenn Sie nicht warten möchten, <a href="index.php?route=login" id="mnc-forgot-redir-link">klicken Sie bitte hier</a>.</p>
            </div>
        </div>
    </section>
    <script>
    (function(){
        var link = document.getElementById('mnc-forgot-redir-link');
        if (!link) return;
        var target = link.getAttribute('href') || 'index.php?route=login';
        window.setTimeout(function(){ window.location.href = target; }, 5000);
    })();
    </script>
<?php else: ?>
    <section class="mnc-reg-shell mnc-auth-forgot">
        <div class="mnc-reg-head">
            <h1 class="mnc-reg-title mnc-reg-title-accent">Passwort anfordern</h1>
        </div>

        <form method="post" action="index.php?route=forgot-password" class="mnc-reg-form">
            <div class="mnc-reg-body">
                <div class="mnc-auth-banner-info">
                    Wenn Sie Ihr Passwort vergessen haben, können Sie hier einen einmalig verwendbaren Zugangscode anfordern. Sie erhalten eine E-Mail mit weiteren Informationen, wie Sie ein neues Passwort festlegen können.
                </div>

                <?php if ($error !== ''): ?>
                    <div class="mnc-auth-banner-danger"><?= $e($error) ?></div>
                <?php endif; ?>

                <div class="mnc-reg-table">
                    <!-- E-Mail-Adresse -->
                    <div class="mnc-reg-row">
                        <label class="mnc-reg-label" for="mnc-forgot-email">E-Mail-Adresse</label>
                        <div class="mnc-reg-ctrl">
                            <input
                                type="email"
                                id="mnc-forgot-email"
                                name="email"
                                value="<?= $e($email) ?>"
                                required
                                autofocus
                                autocomplete="email"
                            >
                        </div>
                        <div class="mnc-reg-help">
                            Geben Sie die E-Mail-Adresse an, mit der Sie sich angemeldet haben.
                        </div>
                    </div>

                    <!-- Sicherheitsprüfung (Captcha) -->
                    <?php if ($captchaEnabled): ?>
                        <div class="mnc-reg-row mnc-reg-row-cap">
                            <label class="mnc-reg-label" for="mnc-forgot-captcha">Sicherheitsprüfung</label>
                            <div class="mnc-reg-cap-wrap">
                                <?php if ($captchaProvider === 'local' && is_array($captchaChallenge)): ?>
                                    <div class="mnc-reg-cap-top">
                                        <?php if ($captchaChallenge['image_data_uri'] !== ''): ?>
                                            <img
                                                id="mnc-forgot-cap-img"
                                                class="mnc-reg-cap-img"
                                                src="<?= $e($captchaChallenge['image_data_uri']) ?>"
                                                alt="Sicherheitscode"
                                                width="176"
                                                height="48"
                                                title="Klicken, um einen neuen Sicherheitscode zu laden"
                                            >
                                        <?php else: ?>
                                            <strong class="mnc-reg-cap-fallback"><?= $e($captchaChallenge['code']) ?></strong>
                                        <?php endif; ?>
                                        <a href="index.php?route=captcha-image" class="mnc-reg-cap-reload" id="mnc-forgot-cap-reload">&#8635; Neu laden</a>
                                    </div>
                                    <input
                                        type="text"
                                        id="mnc-forgot-captcha"
                                        name="_mnc_captcha"
                                        class="mnc-reg-cap-input"
                                        placeholder="Code eingeben"
                                        autocomplete="off"
                                        required
                                    >
                                    <div class="mnc-reg-cap-note">
                                        Bitte tragen Sie die Zeichen, die Sie auf der Grafik erkennen, in das Textfeld ein. Sie können die Grafik durch anklicken erneut laden.
                                    </div>
                                <?php else: ?>
                                    <?= $captchaWidgetHtml ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mnc-reg-foot">
                <button type="submit" class="mnc-reg-submit">Abschicken</button>
                <a href="index.php?route=login" class="mnc-reg-submit mnc-reg-submit-cancel">Abbrechen</a>
            </div>
        </form>
    </section>

    <script>
    (function(){
        var img = document.getElementById('mnc-forgot-cap-img');
        var link = document.getElementById('mnc-forgot-cap-reload');
        if (!img || !link) return;
        function reloadCaptcha(ev) {
            if (ev) ev.preventDefault();
            var base = link.getAttribute('href') || 'index.php?route=captcha-image';
            var sep = base.indexOf('?') === -1 ? '?' : '&';
            img.src = base + sep + 't=' + Date.now();
        }
        link.addEventListener('click', reloadCaptcha);
        img.addEventListener('click', reloadCaptcha);
    })();
    </script>
<?php endif; ?>
