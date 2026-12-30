<?php
declare(strict_types=1);

/** @var int $errorCode */
/** @var string $errorTitle */
/** @var string $errorMessage */
/** @var array<string, mixed>|null $currentUser */
/** @var callable $e */
?>
<section class="mnc-reg-shell mnc-err-shell">
    <div class="mnc-reg-head">
        <h1 class="mnc-reg-title mnc-reg-title-accent">Fehler <?= $e($errorCode) ?> &ndash; <?= $e($errorTitle) ?></h1>
    </div>
    <div class="mnc-reg-disabled-body">
        <div class="mnc-reg-notice-danger">
            <p><?= $e($errorMessage) ?></p>
        </div>
        <div class="mnc-reg-notice-redirect">
            <p>
                <a href="index.php?route=home">Zurück zur Startseite</a>
                <?php if ((int)$errorCode === 403 && empty($currentUser)): ?>
                    &nbsp;&middot;&nbsp;
                    <a href="index.php?route=login">Anmelden</a>
                <?php endif; ?>
            </p>
        </div>
    </div>
</section>
