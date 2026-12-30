<?php
declare(strict_types=1);

/** @var array<string, string> $form */
/** @var string $error */
/** @var string $formGuardHtml */
/** @var bool $captchaEnabled */
/** @var string $captchaProvider */
/** @var array{code: string, png: string, image_data_uri: string}|null $captchaChallenge */
/** @var string $captchaHtml */
/** @var callable $e */

$captchaEnabled = (bool)($captchaEnabled ?? false);
$captchaProvider = (string)($captchaProvider ?? 'local');
?>
<div class="mnc-svc-wrap">
    <header class="mnc-svc-hero">
        <div class="mnc-svc-hero-main">
            <div class="mnc-svc-kicker">SERVICE &middot; EMPFEHLUNG</div>
            <h1 class="mnc-svc-title">Seite weiterempfehlen</h1>
        </div>
        <nav class="mnc-svc-pills" aria-label="Service-Schnelllinks">
            <a href="index.php?route=contact" class="mnc-svc-pill">Kontaktformular</a>
            <a href="index.php?route=faq" class="mnc-svc-pill">FAQ</a>
            <a href="index.php?route=sitemap" class="mnc-svc-pill">Sitemap</a>
        </nav>
    </header>

    <section class="mnc-reg-shell mnc-ct-shell">
        <div class="mnc-reg-head">
            <h2 class="mnc-reg-title mnc-reg-title-accent">Seite weiterempfehlen</h2>
        </div>

        <form method="post" action="index.php?route=suggest" class="mnc-reg-form">
            <?= $formGuardHtml ?>

            <div class="mnc-ct-intro">
                <p>Empfehlen Sie unser Portal an einen Freund oder Teamkollegen weiter. Es werden keine E-Mail-Adressen dauerhaft gespeichert.</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="mnc-ct-err-wrap">
                    <div class="mnc-auth-banner-danger" style="margin-bottom:0;"><?= $e($error) ?></div>
                </div>
            <?php endif; ?>

            <div class="mnc-ct-table">
                <div class="mnc-ct-row">
                    <label class="mnc-ct-label" for="mnc-sug-name">Ihr Name *</label>
                    <div class="mnc-ct-ctrl">
                        <input type="text" id="mnc-sug-name" name="sender_name" value="<?= $e($form['sender_name']) ?>" class="mnc-ct-input-med" required maxlength="80">
                    </div>
                </div>

                <div class="mnc-ct-row">
                    <label class="mnc-ct-label" for="mnc-sug-email">Ihre E-Mail-Adresse *</label>
                    <div class="mnc-ct-ctrl">
                        <input type="email" id="mnc-sug-email" name="sender_email" value="<?= $e($form['sender_email']) ?>" class="mnc-ct-input-med" required>
                    </div>
                </div>

                <div class="mnc-ct-row">
                    <label class="mnc-ct-label" for="mnc-sug-rec">E-Mail des Empfängers *</label>
                    <div class="mnc-ct-ctrl">
                        <input type="email" id="mnc-sug-rec" name="recipient_email" value="<?= $e($form['recipient_email']) ?>" class="mnc-ct-input-med" required>
                    </div>
                </div>

                <div class="mnc-ct-row mnc-ct-row-top">
                    <label class="mnc-ct-label" for="mnc-sug-note">Persönliche Nachricht</label>
                    <div class="mnc-ct-ctrl">
                        <textarea id="mnc-sug-note" name="note" rows="5" class="mnc-ct-textarea" maxlength="500" placeholder="Optionale persönliche Grußnachricht…"><?= $e($form['note']) ?></textarea>
                    </div>
                </div>

                <?php if ($captchaEnabled): ?>
                    <div class="mnc-ct-row mnc-ct-row-top">
                        <label class="mnc-ct-label" for="mnc-sug-captcha">Sicherheitsprüfung</label>
                        <div class="mnc-ct-ctrl">
                            <?php if ($captchaProvider === 'local' && is_array($captchaChallenge)): ?>
                                <div class="mnc-reg-cap-wrap" style="grid-column:auto;">
                                    <div class="mnc-reg-cap-top">
                                        <?php if ($captchaChallenge['image_data_uri'] !== ''): ?>
                                            <img
                                                id="mnc-sug-cap-img"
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
                                        <a href="index.php?route=captcha-image" class="mnc-reg-cap-reload" id="mnc-sug-cap-reload">&#8635; Neu laden</a>
                                    </div>
                                    <input
                                        type="text"
                                        id="mnc-sug-captcha"
                                        name="_mnc_captcha"
                                        class="mnc-reg-cap-input"
                                        placeholder="Code eingeben"
                                        autocomplete="off"
                                        required
                                    >
                                    <div class="mnc-reg-cap-note">
                                        Bitte tragen Sie die Zeichen, die Sie auf der Grafik erkennen, in das Textfeld ein. Sie können die Grafik durch anklicken erneut laden.
                                    </div>
                                </div>
                            <?php else: ?>
                                <?= $captchaHtml ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mnc-reg-foot">
                <button type="submit" class="mnc-reg-submit">Empfehlung senden</button>
                <button type="reset" class="mnc-ct-reset">Zurücksetzen</button>
            </div>
        </form>
    </section>
</div>

<script>
(function(){
    var img = document.getElementById('mnc-sug-cap-img');
    var link = document.getElementById('mnc-sug-cap-reload');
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
