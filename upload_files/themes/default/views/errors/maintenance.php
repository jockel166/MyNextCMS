<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var string $maintenanceMessage */
/** @var bool $isModuleService */
/** @var callable $e */
?>
<section class="mnc-reg-shell mnc-maint-shell">
    <div class="mnc-reg-head">
        <h1 class="mnc-reg-title mnc-reg-title-accent">
            <?= $isModuleService ? 'Bereich im Servicemodus' : 'Wartungsmodus aktiv' ?>
        </h1>
    </div>
    <div class="mnc-reg-disabled-body">
        <div class="mnc-reg-notice-warn">
            <div class="mnc-maint-lead">
                <span class="mnc-maint-ico" aria-hidden="true"><?= Icons::svg('alert-triangle', 18) ?></span>
                <strong><?= $isModuleService ? 'Dieser Bereich wird gerade gewartet.' : 'Das Portal befindet sich vorübergehend im Wartungsmodus.' ?></strong>
            </div>
            <div class="mnc-maint-msg"><?= Bbcode::toHtml($maintenanceMessage) ?></div>
        </div>
        <div class="mnc-reg-notice-redirect">
            <p>
                <?php if ($isModuleService): ?>
                    <a href="index.php?route=home">Zur Startseite zurückkehren</a>
                <?php else: ?>
                    Sind Sie Administrator? <a href="index.php?route=login">Zum Administrator-Login</a>
                <?php endif; ?>
            </p>
        </div>
    </div>
</section>
