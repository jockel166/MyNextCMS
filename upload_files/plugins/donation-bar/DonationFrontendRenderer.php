<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\DonationBar;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Bbcode;

/**
 * 1:1 Frontend- & Widget-Renderer für AddOn #17 „Spenden & Clankasse 2.0“
 * (Smaragd-Hero, 4 KPI-Kacheln, Monatsbarometer + PayPal + Bankverbindung,
 * Admin-Schnellerfassung, Fixkosten, Spendenübersicht mit Jahres-Pills & Sortierung,
 * Jahres-/Monatsverlauf, Zahlungsbox-Helper sowie Seitenbox-Widget).
 */
final class DonationFrontendRenderer
{
    public static function renderDonations(Request $request, App $app): Response
    {
        $db = $app->db();
        DonationService::ensureSchema($db);
        $cfg = DonationService::getConfig($app->config());
        $canManage = DonationService::canManageFrontend($app, $cfg);

        // Frontend-Schnellerfassung & -Löschung (nur für berechtigte Admins / freigegebene Gruppe)
        if ($request->isPost()) {
            if (!$canManage) {
                return $app->renderError(403, 'Zugriff verweigert', 'Keine Berechtigung zum Verwalten von Spenden.');
            }
            $act = $request->postString('spend_action');
            if ($act === 'quick_add') {
                $cents = DonationService::parseEuroToCents($request->postString('sp_payment'));
                if ($cents <= 0) {
                    Session::flash('danger', 'Bitte einen gültigen Betrag größer 0,00 € angeben.');
                } else {
                    $uid = max(0, $request->postInt('sp_userid', 0));
                    $customName = trim($request->postString('sp_donor_name'));
                    $anon = $request->postInt('sp_anonymous', 0) === 1 ? 1 : 0;
                    $donorName = 'Anonym';
                    if ($uid > 0) {
                        $uName = (string)($db->fetchValue('SELECT username FROM ' . $db->table('users') . ' WHERE id = ? LIMIT 1', [$uid]) ?? '');
                        if ($uName !== '') {
                            $donorName = $uName;
                        } else {
                            $uid = 0;
                        }
                    } elseif ($customName !== '') {
                        $donorName = mb_substr($customName, 0, 80);
                    } else {
                        $anon = 1;
                    }
                    $dateRaw = trim($request->postString('sp_date'));
                    $ts = $dateRaw !== '' ? (strtotime($dateRaw . ' 12:00:00') ?: time()) : time();
                    $note = mb_substr(trim($request->postString('sp_text')), 0, 255);

                    $db->insert('plug_donations', [
                        'user_id'      => $uid,
                        'donor_name'   => $donorName,
                        'amount_cents' => $cents,
                        'note'         => $note,
                        'is_anonymous' => $anon,
                        'donated_at'   => $ts,
                    ]);
                    Session::flash('success', 'Spende über ' . DonationService::formatCents($cents) . ' wurde gespeichert.');
                }
            } elseif ($act === 'quick_del') {
                $delId = $request->postInt('sp_id', 0);
                if ($delId > 0) {
                    $db->delete('plug_donations', ['id' => $delId]);
                    Session::flash('success', 'Spende #' . $delId . ' wurde gelöscht.');
                }
            }
            return Response::redirect('index.php?route=donations');
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $user = $app->auth()->user();
        $ov = DonationService::computeOverview($db, $cfg);

        $title = trim((string)($cfg['title'] ?? '')) ?: 'Spendenliste & Spendenbarometer';
        $curMonthLabel = DonationService::monthNameDe((int)date('n')) . ' ' . date('Y');
        $covLabel = $ov['pct'] . ' % gedeckt';
        $paypalUrl = DonationService::buildPayPalUrl((string)($cfg['paypal_target'] ?? ''));

        $hasTreasuryRoute = $app->frontendRouter()->has('treasury');
        $treasuryUrl = $hasTreasuryRoute ? 'index.php?route=treasury' : 'index.php?route=donations&amp;view=treasury';
        $bilanzUrl = $hasTreasuryRoute ? 'index.php?route=treasury#bilanz' : 'index.php?route=donations&amp;view=treasury#bilanz';

        if ($request->getString('view') === 'treasury') {
            return self::renderTreasuryFallback($request, $app);
        }

        // Hero-Buttons (1:1 Reihenfolge: Status-Pill | Spendenliste | Clankasse | Kassen-Bilanz | ACP-Verwaltung)
        $heroActions = '<span class="mnc-don-cov-pill">' . $e($covLabel) . '</span>'
            . '<a class="mnc-don-hbtn is-active" href="index.php?route=donations">Spendenliste</a>';
        if (!empty($cfg['warcash_active'])) {
            $heroActions .= '<a class="mnc-don-hbtn" href="' . $treasuryUrl . '">Clankasse</a>'
                . '<a class="mnc-don-hbtn" href="' . $bilanzUrl . '">Kassen-Bilanz</a>';
        }
        if ($app->auth()->can('plugin.donation_bar')) {
            $heroActions .= '<a class="mnc-don-hbtn is-acp" href="admin/index.php?route=donation-bar" target="_blank">ACP-Verwaltung</a>';
        }

        // 4 KPI-Kacheln (1:1 Farben: Grün | Neutral | Grün/Rot | Gold)
        $diffPos = $ov['diff_cents'] >= 0;
        $costKpiLabel = $ov['costs_count'] > 0 ? 'Fixkosten (' . $ov['costs_count'] . ')' : 'Monatsziel';
        $kpiHtml = '<div class="mnc-don-kpis">'
            . '<div class="mnc-don-kpi"><div class="mnc-don-kpi-v">' . $e(DonationService::formatCents($ov['month_cents'])) . '</div>'
            . '<div class="mnc-don-kpi-l">Diesen Monat (' . $ov['month_count'] . ')</div></div>'
            . '<div class="mnc-don-kpi is-neutral"><div class="mnc-don-kpi-v">' . $e(DonationService::formatCents($ov['goal_cents'])) . '</div>'
            . '<div class="mnc-don-kpi-l">' . $e($costKpiLabel) . '</div></div>'
            . '<div class="mnc-don-kpi ' . ($diffPos ? 'is-pos' : 'is-neg') . '"><div class="mnc-don-kpi-v">' . $e(DonationService::formatSignedCents($ov['diff_cents'])) . '</div>'
            . '<div class="mnc-don-kpi-l">' . ($diffPos ? 'Überschuss' : 'Fehlbetrag') . '</div></div>'
            . '<div class="mnc-don-kpi is-gold"><div class="mnc-don-kpi-v">' . $e(DonationService::formatCents($ov['total_cents'])) . '</div>'
            . '<div class="mnc-don-kpi-l">Gesamt (' . $ov['total_count'] . ')</div></div>'
            . '</div>';

        // Optionaler Infotext (BBCode)
        $introRaw = trim((string)($cfg['intro_text'] ?? ''));
        $introHtml = $introRaw !== ''
            ? '<div class="mnc-don-intro">' . Bbcode::toHtml($introRaw) . '</div>'
            : '';

        // 1:1 Kombiniertes Spendenbarometer-Panel (Fortschrittsbalken + links PayPal-Button / rechts Bankverbindung-Box)
        $showBank = !empty($cfg['show_bank']) && DonationService::hasBankDetails($cfg);
        $ppLeftHtml = '<div class="mnc-don-pay-left">'
            . ($paypalUrl !== ''
                ? '<a class="mnc-don-pp-btn" href="' . $e($paypalUrl) . '" target="_blank" rel="noopener noreferrer">'
                  . DonationService::paypalSvg(15) . '<span>Jetzt via PayPal unterstützen</span></a>'
                : '')
            . '<span class="mnc-muted" style="font-size:11px;">Freiwillige Unterstützung für Server- &amp; Hostingkosten.</span>'
            . '</div>';

        $bankRightHtml = '';
        if ($showBank) {
            if ($user !== null) {
                $bankRightHtml = self::renderBankBoxHtml($cfg, $e);
            } else {
                $bankRightHtml = '<div class="mnc-don-bank-box" style="text-align:center;">'
                    . '<div class="mnc-don-bank-title">Bankverbindung (Überweisung)</div>'
                    . '<span class="mnc-muted" style="font-size:11.5px;">Bankverbindung für Überweisungen wird nach dem Anmelden angezeigt.</span>'
                    . '</div>';
            }
        }

        $topGrid = '<section class="mnc-don-panel">'
            . '<div class="mnc-don-phead"><span>Spendenbarometer &ndash; ' . $e($curMonthLabel) . '</span>'
            . '<span class="mnc-don-pbadge">' . $e($covLabel) . '</span></div>'
            . '<div class="mnc-don-pbody">'
            . '<div class="mnc-don-bar-track" role="progressbar" aria-valuenow="' . $ov['pct'] . '" aria-valuemin="0" aria-valuemax="100" title="' . $e(DonationService::formatCents($ov['month_cents']) . ' / ' . DonationService::formatCents($ov['goal_cents'])) . '">'
            . '<div class="mnc-don-bar-fill" style="width:' . $ov['pct'] . '%;"></div></div>'
            . '<div class="mnc-don-pay-row' . (!$showBank ? ' is-single' : '') . '">'
            . $ppLeftHtml . $bankRightHtml
            . '</div></div></section>';

        // Admin-/Gruppen-Schnellerfassung (klappbar – 1:1 kompakte weiße Zeile)
        $quickAddHtml = '';
        if ($canManage) {
            $users = $db->fetchAll('SELECT id, username FROM ' . $db->table('users') . ' WHERE status = 1 ORDER BY username ASC LIMIT 300');
            $uOpts = '<option value="0">-- Anonym / Freitext --</option>';
            foreach ($users as $u) {
                $uOpts .= '<option value="' . (int)$u['id'] . '">' . $e($u['username']) . '</option>';
            }
            $quickAddHtml = '<details class="mnc-don-details">'
                . '<summary>+ Neue Spende direkt erfassen</summary>'
                . '<form method="post" action="index.php?route=donations" style="padding:14px;">'
                . '<input type="hidden" name="spend_action" value="quick_add">'
                . '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;">'
                . '<label class="mnc-field"><span>Spender (Mitglied)</span><select name="sp_userid">' . $uOpts . '</select></label>'
                . '<label class="mnc-field"><span>Freitext-Name (optional)</span><input type="text" name="sp_donor_name" maxlength="80" placeholder="Falls kein Mitglied"></label>'
                . '<label class="mnc-field"><span>Betrag (€)*</span><input type="text" name="sp_payment" required placeholder="10,00"></label>'
                . '<label class="mnc-field"><span>Datum</span><input type="date" name="sp_date" value="' . date('Y-m-d') . '"></label>'
                . '</div>'
                . '<div style="display:grid;grid-template-columns:1fr auto;gap:10px;align-items:end;margin-top:8px;">'
                . '<label class="mnc-field"><span>Verwendungszweck / Hinweis</span><input type="text" name="sp_text" maxlength="255" placeholder="Laufende Kosten"></label>'
                . '<label class="mnc-check" style="padding-bottom:6px;"><input type="checkbox" name="sp_anonymous" value="1"> Anonym anzeigen</label>'
                . '</div>'
                . '<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:10px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Spende speichern</button>'
                . ($app->auth()->can('plugin.donation_bar') ? '<a class="mnc-btn mnc-btn-sm" href="admin/index.php?route=donation-bar" target="_blank">Vollständige ACP-Verwaltung</a>' : '')
                . '</div></form></details>';
        }

        // Monatliche Fixkosten-Tabelle (1:1 hellgrüner Kopf + weiße Pill)
        $costsHtml = '';
        if ($ov['costs'] !== []) {
            $cRows = '';
            foreach ($ov['costs'] as $c) {
                $cRows .= '<tr><td>' . $e($c['title']) . '</td>'
                    . '<td style="text-align:right;font-weight:700;white-space:nowrap;">' . $e(DonationService::formatCents((int)$c['amount_cents'])) . '</td></tr>';
            }
            $costsHtml = '<section class="mnc-don-panel">'
                . '<div class="mnc-don-phead"><span>Monatliche Fixkosten</span>'
                . '<span class="mnc-don-pbadge is-light">' . $e(DonationService::formatCents($ov['costs_cents'])) . ' / Monat</span></div>'
                . '<table class="mnc-don-tbl"><thead><tr><th>Position</th><th style="text-align:right;">Betrag / Monat</th></tr></thead>'
                . '<tbody>' . $cRows . '</tbody>'
                . '<tfoot><tr><td>Gesamtkosten pro Monat</td><td style="text-align:right;white-space:nowrap;">' . $e(DonationService::formatCents($ov['costs_cents'])) . '</td></tr></tfoot>'
                . '</table></section>';
        }

        // Spendenübersicht (Jahres-Pills direkt rechts im hellgrünen Kopf!)
        $year = max(0, $request->getInt('year', 0));
        $sort = $request->getString('sort', 'date') === 'amount' ? 'amount' : 'date';
        $dir  = strtolower($request->getString('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $page = max(1, $request->getInt('page', 1));
        $perPage = max(5, min(100, (int)($cfg['per_page'] ?? 20)));

        $yearPills = '<div class="mnc-don-pills-inline">'
            . '<a class="mnc-don-pill' . ($year === 0 ? ' is-active' : '') . '" href="index.php?route=donations&amp;sort=' . $sort . '&amp;dir=' . $dir . '">Alle</a>';
        foreach ($ov['years'] as $y) {
            $yearPills .= '<a class="mnc-don-pill' . ($year === $y ? ' is-active' : '') . '" href="index.php?route=donations&amp;year=' . $y . '&amp;sort=' . $sort . '&amp;dir=' . $dir . '">' . $y . '</a>';
        }
        $yearPills .= '</div>';

        $canSeeList = DonationService::hasMinRole($app, (string)($cfg['spendlist_min_role'] ?? 'user'));
        $listSectionBody = '';
        $historyHtml = '';

        if (!$canSeeList) {
            $listSectionBody = '<div class="mnc-don-notice">Die detaillierte Spenderliste ist nur für berechtigte Mitglieder sichtbar.</div>';
        } else {
            $dTbl = $db->table('plug_donations');
            $uTbl = $db->table('users');
            $where = '';
            $params = [];
            if ($year > 0) {
                $where = 'WHERE d.donated_at BETWEEN ? AND ?';
                $params = [
                    mktime(0, 0, 0, 1, 1, $year) ?: 0,
                    mktime(23, 59, 59, 12, 31, $year) ?: PHP_INT_MAX,
                ];
            }
            $totalFiltered = (int)($db->fetchValue("SELECT COUNT(*) FROM {$dTbl} d {$where}", $params) ?? 0);
            $pages = max(1, (int)ceil($totalFiltered / $perPage));
            if ($page > $pages) {
                $page = $pages;
            }
            $offset = ($page - 1) * $perPage;
            $orderSql = $sort === 'amount'
                ? 'd.amount_cents ' . ($dir === 'asc' ? 'ASC' : 'DESC') . ', d.donated_at DESC, d.id DESC'
                : 'd.donated_at ' . ($dir === 'asc' ? 'ASC' : 'DESC') . ', d.id ' . ($dir === 'asc' ? 'ASC' : 'DESC');

            $rows = $db->fetchAll(
                "SELECT d.*, u.username, u.role_slug, u.is_main_admin
                 FROM {$dTbl} d
                 LEFT JOIN {$uTbl} u ON u.id = d.user_id
                 {$where}
                 ORDER BY {$orderSql}
                 LIMIT {$perPage} OFFSET {$offset}",
                $params
            );

            $baseSortUrl = 'index.php?route=donations' . ($year > 0 ? '&amp;year=' . $year : '');
            $nextDateDir = ($sort === 'date' && $dir === 'desc') ? 'asc' : 'desc';
            $nextAmtDir  = ($sort === 'amount' && $dir === 'desc') ? 'asc' : 'desc';
            $dateArrow   = $sort === 'date' ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
            $amtArrow    = $sort === 'amount' ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';

            $pageSum = 0;
            $trHtml = '';
            foreach ($rows as $r) {
                $amtCents = (int)$r['amount_cents'];
                $pageSum += $amtCents;
                $isAnon = !empty($r['is_anonymous']);
                if ($isAnon) {
                    $whoHtml = '<span class="mnc-muted">Anonym</span>';
                } elseif ((int)$r['user_id'] > 0 && !empty($r['username'])) {
                    $whoHtml = $sc->renderUsername(
                        (string)$r['username'],
                        (string)$r['role_slug'],
                        'body',
                        'index.php?route=profile&id=' . (int)$r['user_id'],
                        !empty($r['is_main_admin'])
                    );
                } else {
                    $whoHtml = '<strong>' . $e((string)($r['donor_name'] ?: 'Anonym')) . '</strong>';
                }

                // 1:1 Betrags-Farbstufung: >= 20 € grün, >= 10 € gold-orange, < 10 € dunkel
                $amtCls = $amtCents >= 2000 ? 'mnc-don-amt-hi' : ($amtCents >= 1000 ? 'mnc-don-amt-mid' : 'mnc-don-amt-lo');

                $actCol = '';
                if ($canManage) {
                    $id = (int)$r['id'];
                    $actCol = '<td style="text-align:center;white-space:nowrap;">'
                        . ($app->auth()->can('plugin.donation_bar')
                            ? '<a class="mnc-don-ic-btn" href="admin/index.php?route=donation-bar&amp;tab=donations&amp;edit_id=' . $id . '" target="_blank" title="Spende #' . $id . ' bearbeiten">' . DonationService::editIconSvg() . '</a> '
                            : '')
                        . '<form method="post" action="index.php?route=donations" class="mnc-nav-inline-form" onsubmit="return confirm(\'Spende #' . $id . ' wirklich löschen?\');">'
                        . '<input type="hidden" name="spend_action" value="quick_del">'
                        . '<input type="hidden" name="sp_id" value="' . $id . '">'
                        . '<button type="submit" class="mnc-don-ic-btn" title="Spende #' . $id . ' löschen">' . DonationService::deleteIconSvg() . '</button></form></td>';
                }

                $trHtml .= '<tr>'
                    . '<td>' . $whoHtml . '</td>'
                    . '<td>' . $e((string)$r['note']) . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">' . date('d.m.Y', (int)$r['donated_at']) . '</td>'
                    . '<td style="text-align:right;white-space:nowrap;" class="' . $amtCls . '">' . $e(DonationService::formatCents($amtCents)) . '</td>'
                    . $actCol . '</tr>';
            }

            if ($trHtml === '') {
                $colspan = $canManage ? 5 : 4;
                $trHtml = '<tr><td colspan="' . $colspan . '" class="mnc-don-notice">Noch keine Spenden in diesem Zeitraum erfasst.</td></tr>';
            }

            // Klassische zentrierte Pagination 1:1
            $pagerHtml = '';
            if ($totalFiltered > 0) {
                $pBase = $baseSortUrl . '&amp;sort=' . $sort . '&amp;dir=' . $dir;
                $parts = ['<strong>Seiten (' . $pages . '):</strong>'];
                if ($page > 1) {
                    $parts[] = '<a href="' . $pBase . '&amp;page=' . ($page - 1) . '">&lt; zurück</a>';
                }
                for ($i = max(1, $page - 4); $i <= min($pages, max(8, $page + 4)); $i++) {
                    $parts[] = $i === $page
                        ? '<span class="is-cur">(' . $i . ')</span>'
                        : '<a href="' . $pBase . '&amp;page=' . $i . '">' . $i . '</a>';
                }
                if ($page < $pages) {
                    $parts[] = '<a href="' . $pBase . '&amp;page=' . ($page + 1) . '">weiter &gt;</a>';
                }
                $pagerHtml = '<div class="mnc-don-pager-wrap"><div class="mnc-don-pager">' . implode(' ', $parts) . '</div></div>';
            }

            $tfootRow = '<tfoot><tr><td colspan="2"></td>'
                . '<td style="text-align:right;">Seitensumme:</td>'
                . '<td style="text-align:right;white-space:nowrap;">' . $e(DonationService::formatCents($pageSum)) . '</td>'
                . ($canManage ? '<td></td>' : '') . '</tr></tfoot>';

            $listSectionBody = '<div style="overflow-x:auto;"><table class="mnc-don-tbl"><thead><tr>'
                . '<th>Spender</th>'
                . '<th>Verwendungszweck</th>'
                . '<th style="text-align:center;"><a href="' . $baseSortUrl . '&amp;sort=date&amp;dir=' . $nextDateDir . '">Datum' . $dateArrow . '</a></th>'
                . '<th style="text-align:right;"><a href="' . $baseSortUrl . '&amp;sort=amount&amp;dir=' . $nextAmtDir . '">Betrag' . $amtArrow . '</a></th>'
                . ($canManage ? '<th style="text-align:center;">Aktion</th>' : '')
                . '</tr></thead><tbody>' . $trHtml . '</tbody>'
                . ($rows !== [] ? $tfootRow : '') . '</table></div>'
                . $pagerHtml;

            // Jahres- & Monatsverlauf (klappbar – 1:1 kompakte Karte ganz unten)
            if ($ov['yearly_history'] !== []) {
                $cards = '';
                foreach ($ov['yearly_history'] as $y => $yh) {
                    $mRows = '';
                    foreach ($yh['months'] as $mNum => $mCents) {
                        $mRows .= '<div class="mnc-don-hist-row"><span>' . $e(DonationService::monthNameDe($mNum)) . '</span>'
                            . '<strong>' . $e(DonationService::formatCents($mCents)) . '</strong></div>';
                    }
                    $cards .= '<div class="mnc-don-hist-card">'
                        . '<div class="mnc-don-hist-head"><span>' . $y . '</span>'
                        . '<span style="color:#15803d;">' . $e(DonationService::formatCents($yh['total_cents'])) . ' <small class="mnc-muted">(' . $yh['count'] . ')</small></span></div>'
                        . $mRows . '</div>';
                }
                $yCnt = count($ov['yearly_history']);
                $historyHtml = '<details class="mnc-don-details">'
                    . '<summary>Jahres- &amp; Monatsverlauf anzeigen (' . $yCnt . ($yCnt === 1 ? ' Jahr' : ' Jahre') . ')</summary>'
                    . '<div class="mnc-don-hist-grid">' . $cards . '</div></details>';
            }
        }

        $listCard = '<section class="mnc-don-panel">'
            . '<div class="mnc-don-phead"><span>Spendenübersicht (' . $ov['total_count'] . ')</span>'
            . $yearPills . '</div>'
            . $listSectionBody
            . '</section>';

        $html = DonationService::sharedCss()
            . '<div class="mnc-don-wrap">'
            . '<div class="mnc-don-hero">'
            . '<div><div class="mnc-don-kicker">CLAN &middot; UNTERSTÜTZUNG &amp; FINANZEN</div>'
            . '<h1>' . $e($title) . '</h1></div>'
            . '<div class="mnc-don-hero-act">' . $heroActions . '</div></div>'
            . $kpiHtml
            . $introHtml
            . $topGrid
            . $quickAddHtml
            . $costsHtml
            . $listCard
            . $historyHtml
            . '</div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => $title,
            'content'   => $html,
        ]));
    }

    /**
     * Eigenständige Clankasse-Ansicht, wenn `clan-wars-treasury` nicht aktiv ist.
     */
    public static function renderTreasuryFallback(Request $request, App $app): Response
    {
        $db = $app->db();
        DonationService::ensureSchema($db);
        $cfg = DonationService::getConfig($app->config());
        if (empty($cfg['warcash_active'])) {
            return $app->renderError(403, 'Clankasse deaktiviert', 'Das Clankasse-Modul ist derzeit deaktiviert.');
        }
        if (!DonationService::hasMinRole($app, (string)($cfg['warcash_min_role'] ?? 'user'))) {
            return $app->renderError(403, 'Zugriff verweigert', 'Die Clankasse ist nur für berechtigte Mitglieder einsehbar.');
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $year = max(0, $request->getInt('year', $request->getInt('bilanz', $request->getInt('billanz', 0))));
        $sum = DonationService::computeTreasurySummary($db, $year);
        $tTbl = $db->table('plug_treasury');
        $uTbl = $db->table('users');

        $where = 'WHERE t.is_active = 1';
        $params = [];
        if ($year > 0) {
            $where .= ' AND t.booked_at BETWEEN ? AND ?';
            $params = [mktime(0, 0, 0, 1, 1, $year) ?: 0, mktime(23, 59, 59, 12, 31, $year) ?: PHP_INT_MAX];
        }
        $per = max(5, min(100, (int)($cfg['warcash_per_page'] ?? 25)));
        $inRows = $db->fetchAll(
            "SELECT t.*, u.username, u.role_slug, u.is_main_admin FROM {$tTbl} t LEFT JOIN {$uTbl} u ON u.id = t.user_id {$where} AND t.entry_type = 'income' ORDER BY t.booked_at DESC, t.id DESC LIMIT {$per}",
            $params
        );
        $outRows = $db->fetchAll(
            "SELECT t.*, u.username, u.role_slug, u.is_main_admin FROM {$tTbl} t LEFT JOIN {$uTbl} u ON u.id = t.user_id {$where} AND t.entry_type = 'expense' ORDER BY t.booked_at DESC, t.id DESC LIMIT {$per}",
            $params
        );

        $renderList = static function (array $rows, bool $isInc) use ($e, $sc): string {
            if ($rows === []) {
                return '<tr><td colspan="4" class="mnc-don-notice">Keine Buchungen vorhanden.</td></tr>';
            }
            $out = '';
            foreach ($rows as $r) {
                $who = !empty($r['username'])
                    ? $sc->renderUsername((string)$r['username'], (string)$r['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$r['user_id'], !empty($r['is_main_admin']))
                    : $e((string)($r['user_nick'] ?: 'Clan'));
                $col = $isInc ? 'color:#15803d;' : 'color:#dc2626;';
                $out .= '<tr><td>' . $who . '</td><td>' . $e((string)($r['description'] ?: $r['category'])) . '</td>'
                    . '<td style="white-space:nowrap;">' . date('d.m.Y', (int)$r['booked_at']) . '</td>'
                    . '<td style="text-align:right;font-weight:700;white-space:nowrap;' . $col . '">' . ($isInc ? '+' : '-') . $e(DonationService::formatCents((int)$r['amount_cents'])) . '</td></tr>';
            }
            return $out;
        };

        $payBox = self::renderPaymentBoxHtml($app, $cfg);
        $acpBtn = $app->auth()->can('plugin.donation_bar')
            ? '<a class="mnc-don-hbtn" href="admin/index.php?route=donation-bar&amp;tab=warcash" target="_blank">ACP-Verwaltung</a>'
            : '';

        $curY = (int)date('Y');
        $yOpts = '<option value="0"' . ($year === 0 ? ' selected' : '') . '>Gesamt</option>';
        for ($y = $curY; $y >= 2008; $y--) {
            $yOpts .= '<option value="' . $y . '"' . ($year === $y ? ' selected' : '') . '>' . $y . '</option>';
        }

        $html = DonationService::sharedCss()
            . '<div class="mnc-don-wrap">'
            . '<div class="mnc-don-hero">'
            . '<div><div class="mnc-don-kicker">CLAN &middot; FINANZEN &amp; CLANKASSE</div>'
            . '<h1>Clankasse</h1></div>'
            . '<div class="mnc-don-hero-act">'
            . '<span class="mnc-don-cov-pill">Saldo: ' . $e(DonationService::formatCents($sum['balance_cents'])) . '</span>'
            . '<a class="mnc-don-hbtn" href="index.php?route=donations">Spendenliste</a>'
            . '<a class="mnc-don-hbtn is-active" href="index.php?route=donations&amp;view=treasury">Clankasse</a>'
            . $acpBtn . '</div></div>'
            . '<section class="mnc-don-panel" id="bilanz">'
            . '<div class="mnc-don-phead"><span>Kassen-Bilanz' . ($year > 0 ? ' ' . $year : '') . '</span>'
            . '<form method="get" action="index.php" style="display:flex;gap:6px;margin:0;"><input type="hidden" name="route" value="donations"><input type="hidden" name="view" value="treasury">'
            . '<select name="year" style="height:26px;padding:2px 8px;border-radius:6px;border:1px solid #cbd5e1;font-size:12px;">' . $yOpts . '</select>'
            . '<button type="submit" class="mnc-don-pill is-active" style="cursor:pointer;">Go</button></form></div>'
            . '<div class="mnc-don-pbody"><div class="mnc-don-kpis">'
            . '<div class="mnc-don-kpi is-neutral"><div class="mnc-don-kpi-v">' . $sum['total_count'] . '</div><div class="mnc-don-kpi-l">Buchungen</div></div>'
            . '<div class="mnc-don-kpi is-pos"><div class="mnc-don-kpi-v">+' . $e(DonationService::formatCents($sum['income_cents'])) . '</div><div class="mnc-don-kpi-l">Einnahmen (' . $sum['income_count'] . ')</div></div>'
            . '<div class="mnc-don-kpi is-neg"><div class="mnc-don-kpi-v">-' . $e(DonationService::formatCents($sum['expense_cents'])) . '</div><div class="mnc-don-kpi-l">Ausgaben (' . $sum['expense_count'] . ')</div></div>'
            . '<div class="mnc-don-kpi ' . ($sum['balance_cents'] >= 0 ? 'is-pos' : 'is-neg') . '"><div class="mnc-don-kpi-v">' . $e(DonationService::formatCents($sum['balance_cents'])) . '</div><div class="mnc-don-kpi-l">Restbetrag</div></div>'
            . '</div></div></section>'
            . '<section class="mnc-don-panel"><div class="mnc-don-phead"><span>Einnahmen</span></div>'
            . '<table class="mnc-don-tbl"><thead><tr><th>Mitglied</th><th>Beschreibung</th><th>Datum</th><th style="text-align:right;">Betrag</th></tr></thead><tbody>' . $renderList($inRows, true) . '</tbody></table></section>'
            . '<section class="mnc-don-panel"><div class="mnc-don-phead"><span>Ausgaben</span></div>'
            . '<table class="mnc-don-tbl"><thead><tr><th>Mitglied</th><th>Beschreibung</th><th>Datum</th><th style="text-align:right;">Betrag</th></tr></thead><tbody>' . $renderList($outRows, false) . '</tbody></table></section>'
            . $payBox
            . '</div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Clankasse',
            'content'   => $html,
        ]));
    }

    /**
     * Rendert die optionale PayPal- & Bankdaten-Zahlungsbox (z. B. unter der Clankasse).
     *
     * @param array<string, mixed> $cfg
     */
    public static function renderPaymentBoxHtml(App $app, array $cfg): string
    {
        if (empty($cfg['warcash_show_bank'])) {
            return '';
        }
        $e = static fn(mixed $v): string => Security::escape($v);
        $ppUrl = DonationService::buildPayPalUrl((string)($cfg['paypal_target'] ?? ''));
        $showBank = !empty($cfg['show_bank']) && DonationService::hasBankDetails($cfg);
        if ($ppUrl === '' && !$showBank) {
            return '';
        }

        $ppLeft = '<div class="mnc-don-pay-left">'
            . ($ppUrl !== ''
                ? '<a class="mnc-don-pp-btn" href="' . $e($ppUrl) . '" target="_blank" rel="noopener noreferrer">'
                  . DonationService::paypalSvg(15) . '<span>Jetzt via PayPal unterstützen</span></a>'
                : '')
            . '<span class="mnc-muted" style="font-size:11px;">Freiwillige Unterstützung für Server- &amp; Hostingkosten.</span>'
            . '</div>';

        $bankRight = '';
        if ($showBank) {
            if ($app->auth()->user() !== null) {
                $bankRight = self::renderBankBoxHtml($cfg, $e);
            } else {
                $bankRight = '<div class="mnc-don-bank-box" style="text-align:center;">'
                    . '<div class="mnc-don-bank-title">Bankverbindung (Überweisung)</div>'
                    . '<span class="mnc-muted" style="font-size:11.5px;">Bankverbindung für Überweisungen wird nach dem Anmelden angezeigt.</span>'
                    . '</div>';
            }
        }

        return DonationService::sharedCss()
            . '<section class="mnc-don-panel" style="margin-top:12px;">'
            . '<div class="mnc-don-phead"><span>Unterstützen &amp; Einzahlung</span></div>'
            . '<div class="mnc-don-pbody"><div class="mnc-don-pay-row' . (!$showBank ? ' is-single' : '') . '">'
            . $ppLeft . $bankRight . '</div></div></section>';
    }

    /**
     * @param array<string, mixed> $cfg
     */
    private static function renderBankBoxHtml(array $cfg, callable $e): string
    {
        $lines = '<div class="mnc-don-bank-title">Bankverbindung (Überweisung)</div>';
        if (trim((string)($cfg['bank_holder'] ?? '')) !== '') {
            $lines .= '<span class="mnc-don-bank-line">Inhaber: <strong>' . $e($cfg['bank_holder']) . '</strong></span>';
        }
        if (trim((string)($cfg['bank_name'] ?? '')) !== '') {
            $lines .= '<span class="mnc-don-bank-line">Bank: <strong>' . $e($cfg['bank_name']) . '</strong></span>';
        }
        $iban = trim((string)($cfg['bank_iban'] ?? ''));
        $bic  = trim((string)($cfg['bank_bic'] ?? ''));
        if ($iban !== '') {
            $lines .= '<span class="mnc-don-bank-line">IBAN: ' . $e($iban) . '</span>';
            if ($bic !== '') {
                $lines .= '<span class="mnc-don-bank-line">BIC: ' . $e($bic) . '</span>';
            }
        } else {
            if (trim((string)($cfg['bank_account'] ?? '')) !== '') {
                $lines .= '<span class="mnc-don-bank-line">Kto.-Nr.: ' . $e($cfg['bank_account']) . '</span>';
            }
            if (trim((string)($cfg['bank_blz'] ?? '')) !== '') {
                $lines .= '<span class="mnc-don-bank-line">BLZ: ' . $e($cfg['bank_blz']) . '</span>';
            }
        }
        return '<div class="mnc-don-bank-box">' . $lines . '</div>';
    }

    /**
     * Seitenbox-Widget „Spendenbarometer“ (rechte/linke Navbox).
     */
    public static function renderWidget(App $app): string
    {
        $db = $app->db();
        DonationService::ensureSchema($db);
        $cfg = DonationService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);
        $ov = DonationService::computeOverview($db, $cfg);

        $monthLbl = DonationService::monthNameDe((int)date('n')) . ' ' . date('Y');
        $ppUrl = DonationService::buildPayPalUrl((string)($cfg['paypal_target'] ?? ''));

        $html = DonationService::sharedCss()
            . '<div class="mnc-don-widget">'
            . '<div class="mnc-don-widget-top"><span>' . $e($monthLbl) . '</span>'
            . '<span class="mnc-don-widget-pct">' . $ov['pct'] . ' %</span></div>'
            . '<div class="mnc-don-bar-track" style="height:11px;margin:0;" role="progressbar" aria-valuenow="' . $ov['pct'] . '" aria-valuemin="0" aria-valuemax="100">'
            . '<div class="mnc-don-bar-fill" style="width:' . $ov['pct'] . '%;"></div></div>'
            . '<div style="display:flex;justify-content:space-between;font-size:11.5px;">'
            . '<strong>' . $e(DonationService::formatCents($ov['month_cents'])) . '</strong>'
            . '<span class="mnc-muted">Ziel: ' . $e(DonationService::formatCents($ov['goal_cents'])) . '</span></div>';

        if ($ppUrl !== '') {
            $html .= '<a class="mnc-don-pp-btn" style="padding:6px 10px;font-size:11.5px;width:100%;" href="' . $e($ppUrl) . '" target="_blank" rel="noopener noreferrer">'
                . DonationService::paypalSvg(13) . '<span>PayPal unterstützen</span></a>';
        }
        $html .= '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=donations" style="width:100%;justify-content:center;">Spendenliste ansehen</a>'
            . '</div>';

        return $html;
    }
}
