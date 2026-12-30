<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\App $app */
/** @var \MyNextCMS\Core\Config $config */
/** @var list<array{id: string, icon: string, title: string, view: string, sec: string|null}> $sections */
/** @var array<string, string> $presets */
/** @var bool $hasSmtpPass */
/** @var bool $hasCaptchaSecret */
/** @var list<array<string, mixed>> $pages */
/** @var array<string, string> $serviceModules */
/** @var list<string> $activeServiceRoutes */
/** @var array<string, string> $socialLinks */
/** @var callable $e */

$sections = is_array($sections ?? null) ? $sections : [];
$viewsBase = __DIR__;
?>

<section class="mnc-card" id="mnc-cfg-top" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span><?= Icons::svg('settings', 14) ?> Konfiguration Übersicht</span>
        <span style="font-size:11px;font-weight:400;opacity:.9;"><?= count($sections) ?> Bereiche direkt unten bearbeitbar</span>
    </h2>
    <div class="mnc-cfg5">
        <?php foreach ($sections as $s): ?>
            <a href="#<?= $e($s['id']) ?>">
                <?= Icons::svg($s['icon'], 14) ?>
                <span><?= $e($s['title']) ?></span>
            </a>
        <?php endforeach; ?>
        <a href="index.php?route=roles">
            <?= Icons::svg('palette', 14) ?>
            <span>Rollen &amp; Statusfarben &nearr;</span>
        </a>
    </div>
</section>

<?php foreach ($sections as $s): ?>
    <?php
    $secId = (string)$s['id'];
    $viewName = (string)$s['view'];
    $sec = $s['sec'] !== null ? (string)$s['sec'] : '';
    $viewFile = $viewsBase . '/' . $viewName . '.php';
    if (!is_file($viewFile)) {
        continue;
    }
    ?>
    <div id="<?= $e($secId) ?>" class="mnc-cfg-all-block" data-return-to="config-all#<?= $e($secId) ?>">
        <div class="mnc-cfg-all-jump">
            <a href="#mnc-cfg-top">&#9650; Nach oben zur Konfiguration Übersicht</a>
        </div>
        <?php
        (static function (
            string $__file,
            mixed $app,
            mixed $config,
            array $presets,
            array $roles,
            array $helpdeskCandidates,
            bool $hasSmtpPass,
            bool $hasCaptchaSecret,
            array $pages,
            array $forumBoards,
            array $serviceModules,
            array $activeAddonModules,
            array $activeServiceRoutes,
            array $socialLinks,
            array $socialLabels,
            string $sec,
            callable $e
        ): void {
            include $__file;
        })(
            $viewFile,
            $app,
            $config,
            $presets,
            is_array($roles ?? null) ? $roles : [],
            is_array($helpdeskCandidates ?? null) ? $helpdeskCandidates : [],
            $hasSmtpPass,
            $hasCaptchaSecret,
            $pages,
            is_array($forumBoards ?? null) ? $forumBoards : [],
            $serviceModules,
            is_array($activeAddonModules ?? null) ? $activeAddonModules : [],
            $activeServiceRoutes,
            $socialLinks,
            is_array($socialLabels ?? null) ? $socialLabels : [],
            $sec,
            $e
        );
        ?>
    </div>
<?php endforeach; ?>

<script>
(function () {
    document.querySelectorAll('.mnc-cfg-all-block[data-return-to]').forEach(function (blk) {
        var retVal = blk.getAttribute('data-return-to');
        blk.querySelectorAll('form[method="post"]').forEach(function (form) {
            if (!form.querySelector('input[name="return_to"]')) {
                var inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'return_to';
                inp.value = retVal;
                form.appendChild(inp);
            }
        });
    });
})();
</script>
