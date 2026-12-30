<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;

/** @var string $error */
/** @var array{name: string, email: string, subject: string, message: string, helpdesk_id: int, send_copy: bool} $old */
/** @var list<array{id: int, username: string, department: string, label: string, email: string}> $helpdeskRecipients */
/** @var string $formGuardHtml */
/** @var bool $captchaEnabled */
/** @var string $captchaProvider */
/** @var array{code: string, png: string, image_data_uri: string}|null $captchaChallenge */
/** @var string $captchaHtml */
/** @var callable $e */

$contactTitle = isset($config) && trim($config->getString('contact_page_title', '')) !== ''
    ? trim($config->getString('contact_page_title', 'Kontaktformular'))
    : 'Kontaktformular';
$contactText = isset($config) ? trim($config->getString('contact_page_text', '')) : '';
$captchaEnabled = (bool)($captchaEnabled ?? false);
$captchaProvider = (string)($captchaProvider ?? 'local');
?>
<div class="mnc-svc-wrap">
    <header class="mnc-svc-hero">
        <div class="mnc-svc-hero-main">
            <div class="mnc-svc-kicker">SERVICE &middot; KONTAKTFORMULAR</div>
            <h1 class="mnc-svc-title"><?= $e($contactTitle) ?></h1>
        </div>
        <nav class="mnc-svc-pills" aria-label="Service-Schnelllinks">
            <a href="index.php?route=imprint" class="mnc-svc-pill">Impressum &amp; Datenschutz</a>
            <a href="index.php?route=faq" class="mnc-svc-pill">FAQ</a>
            <a href="index.php?route=sitemap" class="mnc-svc-pill">Sitemap</a>
        </nav>
    </header>

    <section class="mnc-reg-shell mnc-ct-shell">
        <div class="mnc-reg-head">
            <h2 class="mnc-reg-title mnc-reg-title-accent"><?= $e($contactTitle) ?></h2>
        </div>

        <form method="post" action="index.php?route=contact" class="mnc-reg-form">
            <?= $formGuardHtml ?>

            <div class="mnc-ct-intro">
                <?php if ($contactText !== ''): ?>
                    <?= Bbcode::toHtml($contactText) ?>
                <?php else: ?>
                    <p>
                        Möchten Sie uns Ihre Meinung mitteilen?<br>
                        Haben Sie Kritik, Anregungen, Vorschläge oder eine Idee vorzubringen?<br>
                        Oder eine Frage?
                    </p>
                    <p>Für all dies haben wir ein offenes Ohr! Füllen Sie einfach dieses Formular aus und wir antworten Ihnen schnellstmöglich!</p>
                <?php endif; ?>
            </div>

            <?php if ($error !== ''): ?>
                <div class="mnc-ct-err-wrap">
                    <div class="mnc-auth-banner-danger" style="margin-bottom:0;"><?= $e($error) ?></div>
                </div>
            <?php endif; ?>

            <div class="mnc-ct-table">
                <?php if (!empty($helpdeskRecipients) && is_array($helpdeskRecipients)): ?>
                    <div class="mnc-ct-row">
                        <label class="mnc-ct-label" for="mnc-ct-hd">Ansprechpartner / Helpdesk</label>
                        <div class="mnc-ct-ctrl">
                            <select id="mnc-ct-hd" name="helpdesk_id" class="mnc-ct-input-med">
                                <option value="0">Allgemeiner Kontakt (Website-Team)</option>
                                <?php foreach ($helpdeskRecipients as $hr): ?>
                                    <option value="<?= (int)$hr['id'] ?>"<?= (int)($old['helpdesk_id'] ?? 0) === (int)$hr['id'] ? ' selected' : '' ?>><?= $e((string)$hr['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="mnc-ct-row">
                    <label class="mnc-ct-label" for="mnc-ct-name">Ihr Name</label>
                    <div class="mnc-ct-ctrl">
                        <input type="text" id="mnc-ct-name" name="name" value="<?= $e($old['name']) ?>" placeholder="Gast" class="mnc-ct-input-med" required minlength="2" maxlength="80">
                    </div>
                </div>

                <div class="mnc-ct-row">
                    <label class="mnc-ct-label" for="mnc-ct-email">Ihre E-Mail-Adresse</label>
                    <div class="mnc-ct-ctrl">
                        <input type="email" id="mnc-ct-email" name="email" value="<?= $e($old['email']) ?>" class="mnc-ct-input-med" required>
                    </div>
                </div>

                <div class="mnc-ct-row">
                    <label class="mnc-ct-label" for="mnc-ct-subject">Betreff Ihrer Nachricht</label>
                    <div class="mnc-ct-ctrl">
                        <input type="text" id="mnc-ct-subject" name="subject" value="<?= $e($old['subject']) ?>" class="mnc-ct-input-wide" required minlength="3" maxlength="160">
                    </div>
                </div>

                <div class="mnc-ct-row mnc-ct-row-top">
                    <label class="mnc-ct-label" for="mnc-ct-msg">Ihre Nachricht an uns</label>
                    <div class="mnc-ct-ctrl">
                        <textarea id="mnc-ct-msg" name="message" rows="7" class="mnc-ct-textarea" required minlength="10" maxlength="5000"><?= $e($old['message']) ?></textarea>
                    </div>
                </div>

                <div class="mnc-ct-row">
                    <label class="mnc-ct-label" for="mnc-ct-copy">Kopie an Ihre E-Mail-Adresse</label>
                    <div class="mnc-ct-ctrl">
                        <input type="checkbox" id="mnc-ct-copy" name="send_copy" value="1"<?= !empty($old['send_copy']) ? ' checked' : '' ?> class="mnc-ct-cb">
                    </div>
                </div>

                <?php if ($captchaEnabled): ?>
                    <div class="mnc-ct-row mnc-ct-row-top">
                        <label class="mnc-ct-label" for="mnc-ct-captcha">Sicherheitsprüfung</label>
                        <div class="mnc-ct-ctrl">
                            <?php if ($captchaProvider === 'local' && is_array($captchaChallenge)): ?>
                                <div class="mnc-reg-cap-wrap" style="grid-column:auto;">
                                    <div class="mnc-reg-cap-top">
                                        <?php if ($captchaChallenge['image_data_uri'] !== ''): ?>
                                            <img
                                                id="mnc-ct-cap-img"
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
                                        <a href="index.php?route=captcha-image" class="mnc-reg-cap-reload" id="mnc-ct-cap-reload">&#8635; Neu laden</a>
                                    </div>
                                    <input
                                        type="text"
                                        id="mnc-ct-captcha"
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
                <button type="submit" class="mnc-reg-submit">Senden</button>
                <button type="reset" class="mnc-ct-reset">Zurücksetzen</button>
            </div>
        </form>
    </section>
</div>

<script>
(function(){
    var img = document.getElementById('mnc-ct-cap-img');
    var link = document.getElementById('mnc-ct-cap-reload');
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
