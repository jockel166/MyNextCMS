<?php
declare(strict_types=1);

/** @var list<array<string, mixed>> $polls */
/** @var array<string, array<string, mixed>> $roles */
/** @var callable $e */
$roles = $roles ?? [];
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">Forenumfragen verwalten (<?= count($polls) ?>)</h2>
    <?php if ($polls === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.9rem;">Es wurden noch keine Umfragen in Forenthemen erstellt. Umfragen können direkt beim Erstellen eines neuen Forenthemas hinzugefügt werden.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead>
                    <tr>
                        <th>Umfrage / Thema</th>
                        <th style="width:120px;text-align:center;">Ersteller</th>
                        <th style="width:95px;text-align:center;">Stimmen</th>
                        <th style="width:110px;text-align:center;">Status</th>
                        <th style="width:130px;text-align:center;">Ab Status</th>
                        <th style="width:240px;">Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($polls as $p): ?>
                    <?php
                    $pid = (int)$p['id'];
                    $total = (int)$p['total_votes'];
                    $optsCount = count((array)($p['options'] ?? []));
                    $isClosed = !empty($p['is_closed']);
                    $isHidden = !empty($p['hide_results']);
                    $minRoleSlug = (string)($p['min_role'] ?? 'user');
                    $minRoleLabel = isset($roles[$minRoleSlug]) ? (string)$roles[$minRoleSlug]['label'] : $minRoleSlug;
                    $authorName = trim((string)($p['author_name'] ?? '')) !== '' ? (string)$p['author_name'] : '—';
                    ?>
                    <tr>
                        <td>
                            <strong><?= $e((string)$p['question']) ?></strong>
                            <?php if (!empty($p['allow_multiple'])): ?>
                                <span class="mnc-pill" style="margin-left:0.25rem;">Mehrfachwahl</span>
                            <?php endif; ?>
                            <div class="mnc-muted" style="font-size:11.5px;margin-top:2px;">
                                Thema:
                                <?php if (!empty($p['topic_title'])): ?>
                                    <a href="../index.php?route=forum-topic&amp;id=<?= (int)$p['topic_id'] ?>" target="_blank" rel="noopener">#<?= (int)$p['topic_id'] ?> <?= $e((string)$p['topic_title']) ?></a><?php if (!empty($p['board_title'])): ?> (<?= $e((string)$p['board_title']) ?>)<?php endif; ?>
                                <?php else: ?>
                                    #<?= (int)$p['topic_id'] ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td style="text-align:center;"><?= $e($authorName) ?></td>
                        <td style="text-align:center;">
                            <strong><?= $total ?></strong>
                            <div class="mnc-muted" style="font-size:11px;"><?= $optsCount ?> Antw.</div>
                        </td>
                        <td style="text-align:center;">
                            <div>
                                <?php if ($isClosed): ?>
                                    <span class="mnc-pill mnc-pill-err">Zu</span>
                                <?php else: ?>
                                    <span class="mnc-pill mnc-pill-ok">Offen</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size:11px;font-weight:600;margin-top:2px;color:<?= $isHidden ? '#b45309' : '#147a42' ?>;">
                                <?= $isHidden ? 'Versteckt' : 'Sichtbar' ?>
                            </div>
                        </td>
                        <td style="text-align:center;"><?= $e($minRoleLabel) ?></td>
                        <td>
                            <form method="post" action="index.php?route=forum-polls" style="display:flex;gap:0.3rem;align-items:center;margin:0;" onsubmit="var s=this.querySelector('select');if(!s||!s.value){return false;}if(s.value==='delete'){return confirm('Forenumfrage wirklich dauerhaft löschen?');}return true;">
                                <input type="hidden" name="poll_id" value="<?= $pid ?>">
                                <select name="poll_action" style="flex:1;padding:0.24rem 0.4rem;font-size:12px;">
                                    <option value="">Aktion wählen…</option>
                                    <?php if ($isClosed): ?>
                                        <option value="reopen">Umfrage öffnen</option>
                                    <?php else: ?>
                                        <option value="close">Umfrage schließen</option>
                                    <?php endif; ?>
                                    <?php if ($isHidden): ?>
                                        <option value="show_results">Ergebnis anzeigen</option>
                                    <?php else: ?>
                                        <option value="hide_results">Ergebnis verstecken</option>
                                    <?php endif; ?>
                                    <?php if ($roles !== []): ?>
                                        <optgroup label="Mindeststatus setzen">
                                            <?php foreach ($roles as $rSlug => $rInfo): ?>
                                                <option value="set_role:<?= $e((string)$rSlug) ?>">Status: <?= $e((string)$rInfo['label']) ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                    <option value="reset">Stimmen zurücksetzen</option>
                                    <option value="delete">Umfrage löschen</option>
                                </select>
                                <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">OK</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
