<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var string $mode */
/** @var list<array<string, mixed>> $albums */
/** @var array<string, mixed>|null $album */
/** @var list<array<string, mixed>> $images */
/** @var array<string, mixed>|null $image */
/** @var list<array<string, mixed>> $comments */
/** @var bool $canComment */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */
?>
<?php if ($mode === 'image' && $image !== null): ?>
    <section class="mnc-card">
        <p class="mnc-muted" style="margin:0 0 0.4rem;">
            <a href="index.php?route=gallery">Bildergalerie</a> &raquo;
            <a href="index.php?route=gallery&album=<?= (int)$image['album_id'] ?>"><?= $e($image['album_title']) ?></a>
        </p>
        <h1><?= $e($image['title']) ?></h1>
        <p style="text-align:center;">
            <a href="<?= $e($image['image_path']) ?>" data-mnc-lightbox="1" title="<?= $e($image['title']) ?>">
                <img class="mnc-bb-img" src="<?= $e($image['image_path']) ?>" alt="<?= $e($image['title']) ?>">
            </a>
        </p>
        <?php if (!empty($image['caption'])): ?>
            <p><?= nl2br($e($image['caption'])) ?></p>
        <?php endif; ?>
        <p class="mnc-muted" style="font-size:0.86rem;">
            Aufrufe: <?= (int)$image['views_count'] ?> &middot; Hochgeladen am <?= $e(date('d.m.Y', (int)$image['created_at'])) ?>
        </p>
    </section>

    <section class="mnc-card" id="comments">
        <h2>Kommentare (<?= count($comments) ?>)</h2>
        <?php foreach ($comments as $cm): ?>
            <div class="mnc-comment-item">
                <div class="mnc-comment-head">
                    <?= $statusColors->renderUsername((string)($cm['user_username'] ?: $cm['author_name']), (string)($cm['user_role_slug'] ?: 'user'), 'body', null, !empty($cm['user_is_main_admin'])) ?>
                    <span class="mnc-muted"><?= $e(date('d.m.Y H:i', (int)$cm['created_at'])) ?></span>
                </div>
                <div><?= Bbcode::toHtml((string)$cm['body']) ?></div>
            </div>
        <?php endforeach; ?>
        <?php if ($canComment): ?>
            <form method="post" action="index.php?route=gallery-comment" class="mnc-form">
                <input type="hidden" name="image_id" value="<?= (int)$image['id'] ?>">
                <label class="mnc-field">
                    <span>Kommentar schreiben</span>
                    <textarea name="body" rows="3" required maxlength="2000"></textarea>
                </label>
                <div><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Absenden</button></div>
            </form>
        <?php endif; ?>
    </section>

<?php elseif ($mode === 'album' && $album !== null): ?>
    <section class="mnc-card">
        <p class="mnc-muted" style="margin:0 0 0.4rem;"><a href="index.php?route=gallery">&laquo; Alle Alben</a></p>
        <h1><?= $e($album['title']) ?></h1>
        <?php if (!empty($album['description'])): ?><p class="mnc-muted"><?= $e($album['description']) ?></p><?php endif; ?>

        <?php if ($images === []): ?>
            <p class="mnc-muted">Dieses Album enthält noch keine Bilder.</p>
        <?php else: ?>
            <div class="mnc-gallery-grid">
                <?php foreach ($images as $img): ?>
                    <article class="mnc-gallery-card">
                        <a href="<?= $e($img['image_path']) ?>" data-mnc-lightbox="1" title="<?= $e($img['title']) ?>">
                            <img class="mnc-gallery-thumb" src="<?= $e($img['thumb_path']) ?>" alt="<?= $e($img['title']) ?>" loading="lazy">
                        </a>
                        <div class="mnc-gallery-meta">
                            <a href="index.php?route=gallery&image=<?= (int)$img['id'] ?>" style="font-weight:700;"><?= $e($img['title']) ?></a>
                            <div class="mnc-muted" style="font-size:0.8rem;"><?= (int)$img['views_count'] ?> Aufrufe</div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

<?php else: ?>
    <section class="mnc-card">
        <h1><?= Icons::svg('palette', 22) ?> Bildergalerie</h1>
        <?php if ($albums === []): ?>
            <p class="mnc-muted">Noch keine Galerie-Alben vorhanden.</p>
        <?php else: ?>
            <div class="mnc-gallery-grid">
                <?php foreach ($albums as $a): ?>
                    <article class="mnc-gallery-card">
                        <a href="index.php?route=gallery&album=<?= (int)$a['id'] ?>">
                            <?php if (!empty($a['cover_path'])): ?>
                                <img class="mnc-gallery-thumb" src="<?= $e($a['cover_path']) ?>" alt="<?= $e($a['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="mnc-gallery-thumb" style="display:flex;align-items:center;justify-content:center;color:var(--mnc-primary);">
                                    <?= Icons::svg('palette', 36) ?>
                                </div>
                            <?php endif; ?>
                        </a>
                        <div class="mnc-gallery-meta">
                            <a href="index.php?route=gallery&album=<?= (int)$a['id'] ?>" style="font-weight:700;"><?= $e($a['title']) ?></a>
                            <div class="mnc-muted" style="font-size:0.82rem;"><?= (int)$a['images_count'] ?> Bilder</div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
