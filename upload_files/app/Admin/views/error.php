<?php
declare(strict_types=1);

/** @var int $errorCode */
/** @var string $errorTitle */
/** @var string $errorMessage */
/** @var callable $e */
?>
<section class="mnc-card">
    <h1>ACP-Fehler <?= $e($errorCode) ?> – <?= $e($errorTitle) ?></h1>
    <p class="mnc-muted"><?= $e($errorMessage) ?></p>
    <p><a class="mnc-btn mnc-btn-primary" href="index.php?route=dashboard">Zum Dashboard</a></p>
</section>
