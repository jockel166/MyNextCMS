<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\DonationBar;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;

/**
 * 1:1 4-Tab-ACP für AddOn #17 „Spenden & Clankasse 2.0“
 * (1. Spendenliste | 2. Fixkosten | 3. Clankasse | 4. Einstellungen)
 * inkl. 100 % Abwärtskompatibilität zu v1.0-POST-Aktionen.
 */
final class DonationAdminRenderer
{
    public static function handle(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $config = $app->config();
        DonationService::ensureSchema($db);
        $cfg = DonationService::getConfig($config);

        $tab = $request->getString('tab', 'donations');
        if (!in_array($tab, ['donations', 'costs', 'warcash', 'settings'], true)) {
            $tab = 'donations';
        }

        if ($request->isPost()) {
            return self::handlePost($request, $admin, $cfg, $tab);
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $ov = DonationService::computeOverview($db, $cfg);
        $tr = $ov['treasury'];

        $header = '<div class="mnc-da-headcard">'
            . '<div class="mnc-da-top">'
            . '<h1>Spendenliste &amp; Clankasse 2.0 &ndash; Administration</h1>'
            . '<div class="mnc-da-top-meta">'
            . '<span>Monat: <strong>' . $e(DonationService::formatCents($ov['month_cents'])) . ' / ' . $e(DonationService::formatCents($ov['goal_cents'])) . '</strong></span>'
            . '<span>|</span>'
            . '<span>Kassen-Saldo: <strong>' . $e(DonationService::formatCents($tr['balance_cents'])) . '</strong></span>'
            . '<span>|</span>'
            . '<a href="../index.php?route=donations" target="_blank">Spendenliste</a>'
            . '<span>&middot;</span>'
            . '<a href="../index.php?route=treasury" target="_blank">Clankasse</a>'
            . '</div></div>'
            . '<div class="mnc-da-tabstrip">'
            . '<a class="' . ($tab === 'donations' ? 'is-active' : '') . '" href="index.php?route=donation-bar&amp;tab=donations">1. Spendenliste</a>'
            . '<span class="mnc-da-tabsep">|</span>'
            . '<a class="' . ($tab === 'costs' ? 'is-active' : '') . '" href="index.php?route=donation-bar&amp;tab=costs">2. Fixkosten</a>'
            . '<span class="mnc-da-tabsep">|</span>'
            . '<a class="' . ($tab === 'warcash' ? 'is-active' : '') . '" href="index.php?route=donation-bar&amp;tab=warcash">3. Clankasse</a>'
            . '<span class="mnc-da-tabsep">|</span>'
            . '<a class="' . ($tab === 'settings' ? 'is-active' : '') . '" href="index.php?route=donation-bar&amp;tab=settings">4. Einstellungen</a>'
            . '</div></div>';

        $body = match ($tab) {
            'costs'    => self::renderTabCosts($request, $admin, $ov),
            'warcash'  => self::renderTabWarcash($request, $admin, $tr),
            'settings' => self::renderTabSettings($admin, $cfg),
            default    => self::renderTabDonations($request, $admin, $ov),
        };

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Spenden & Clankasse',
            'content'   => DonationService::acpCss() . $header . $body,
        ]));
    }

    /**
     * @param array<string, mixed> $cfg
     */
    private static function handlePost(Request $request, AdminApp $admin, array $cfg, string $fallbackTab): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $config = $app->config();
        $action = $request->postString('don_action');
        if ($action === '') {
            $action = $request->postString('act');
        }

        // --- Legacy v1.0 & Tab 1: Spendenliste ---
        if ($action === 'save_goal') {
            $goalCents = max(100, DonationService::parseEuroToCents($request->postString('goal_eur', '100,00')));
            $title = mb_substr(trim($request->postString('title', 'Spendenbarometer')) ?: 'Spendenbarometer', 0, 120);
            $url = trim($request->postString('donate_url'));
            if ($url !== '' && preg_match('#^https?://#i', $url) !== 1 && DonationService::buildPayPalUrl($url) === '') {
                Session::flash('danger', 'Spenden-Link muss mit http:// oder https:// beginnen.');
            } else {
                $cfg['title'] = $title;
                $cfg['goal_cents_fallback'] = $goalCents;
                $cfg['paypal_target'] = mb_substr($url, 0, 255);
                DonationService::saveConfig($db, $config, $cfg);
                Session::flash('success', 'Kampagnen-Ziel wurde gespeichert.');
            }
            return Response::redirect('index.php?route=donation-bar&tab=donations');
        }

        if ($action === 'add' || $action === 'save_spend') {
            $editId = max(0, $request->postInt('sp_id', 0));
            $rawAmt = $request->postString('amount_eur') !== '' ? $request->postString('amount_eur') : $request->postString('sp_payment');
            $cents = DonationService::parseEuroToCents($rawAmt);
            if ($cents <= 0) {
                Session::flash('danger', 'Bitte einen gültigen Betrag größer 0 angeben.');
                return Response::redirect('index.php?route=donation-bar&tab=donations' . ($editId > 0 ? '&edit_id=' . $editId : ''));
            }

            $uid = max(0, $request->postInt('sp_userid', 0));
            $anon = $request->postInt('is_anonymous', 0) === 1 ? 1 : 0;
            $customName = trim($request->postString('donor_name'));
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
            $note = mb_substr(trim($request->postString('note') !== '' ? $request->postString('note') : $request->postString('sp_text')), 0, 255);

            $payload = [
                'user_id'      => $uid,
                'donor_name'   => $donorName,
                'amount_cents' => $cents,
                'note'         => $note,
                'is_anonymous' => $anon,
                'donated_at'   => $ts,
            ];

            if ($editId > 0) {
                $db->update('plug_donations', $payload, ['id' => $editId]);
                Session::flash('success', 'Spende #' . $editId . ' wurde aktualisiert.');
            } else {
                $db->insert('plug_donations', $payload);
                Session::flash('success', 'Spende über ' . DonationService::formatCents($cents) . ' wurde verbucht.');
            }
            return Response::redirect('index.php?route=donation-bar&tab=donations');
        }

        if ($action === 'delete' || $action === 'del_spend') {
            $id = max($request->postInt('id', 0), $request->postInt('sp_id', 0));
            if ($id > 0) {
                $db->delete('plug_donations', ['id' => $id]);
                Session::flash('success', 'Eintrag wurde entfernt.');
            }
            return Response::redirect('index.php?route=donation-bar&tab=donations');
        }

        // --- Tab 2: Fixkosten ---
        if ($action === 'save_cost') {
            $costId = max(0, $request->postInt('cost_id', 0));
            $title = mb_substr(trim($request->postString('cost_title')), 0, 120);
            $cents = DonationService::parseEuroToCents($request->postString('cost_amount'));
            if ($title === '' || $cents <= 0) {
                Session::flash('danger', 'Bitte Bezeichnung und gültigen Monatsbetrag größer 0 angeben.');
                return Response::redirect('index.php?route=donation-bar&tab=costs' . ($costId > 0 ? '&edit_cost=' . $costId : ''));
            }
            $payload = [
                'title'        => $title,
                'amount_cents' => $cents,
                'sorting'      => $request->postInt('cost_sorting', 0),
                'is_active'    => $request->postInt('cost_active', 1) === 1 ? 1 : 0,
            ];
            if ($costId > 0) {
                $db->update('plug_donation_costs', $payload, ['id' => $costId]);
                Session::flash('success', 'Fixkosten-Position „' . $title . '“ wurde aktualisiert.');
            } else {
                $payload['created_at'] = time();
                $db->insert('plug_donation_costs', $payload);
                Session::flash('success', 'Fixkosten-Position „' . $title . '“ wurde angelegt.');
            }
            return Response::redirect('index.php?route=donation-bar&tab=costs');
        }

        if ($action === 'toggle_cost') {
            $costId = $request->postInt('cost_id', 0);
            $row = $db->fetchOne('SELECT is_active FROM ' . $db->table('plug_donation_costs') . ' WHERE id = ? LIMIT 1', [$costId]);
            if (is_array($row)) {
                $db->update('plug_donation_costs', ['is_active' => empty($row['is_active']) ? 1 : 0], ['id' => $costId]);
                Session::flash('success', 'Status der Fixkosten-Position wurde geändert.');
            }
            return Response::redirect('index.php?route=donation-bar&tab=costs');
        }

        if ($action === 'del_cost') {
            $costId = $request->postInt('cost_id', 0);
            if ($costId > 0) {
                $db->delete('plug_donation_costs', ['id' => $costId]);
                Session::flash('success', 'Fixkosten-Position wurde entfernt.');
            }
            return Response::redirect('index.php?route=donation-bar&tab=costs');
        }

        // --- Tab 3: Clankasse (gemeinsame Tabelle mnc_plug_treasury) ---
        if ($action === 'save_warcash') {
            $cashId = max(0, $request->postInt('cash_id', 0));
            $cents = DonationService::parseEuroToCents($request->postString('cash_amount'));
            if ($cents <= 0) {
                Session::flash('danger', 'Bitte einen gültigen Buchungsbetrag größer 0 angeben.');
                return Response::redirect('index.php?route=donation-bar&tab=warcash' . ($cashId > 0 ? '&edit_cash=' . $cashId : ''));
            }
            $type = $request->postString('cash_type', 'income') === 'expense' ? 'expense' : 'income';
            $uid = max(0, $request->postInt('cash_userid', 0));
            $customNick = trim($request->postString('cash_nick'));
            if ($customNick !== '') {
                $uNick = mb_substr($customNick, 0, 80);
            } elseif ($uid > 0) {
                $uNick = (string)($db->fetchValue('SELECT username FROM ' . $db->table('users') . ' WHERE id = ? LIMIT 1', [$uid]) ?? 'Anonym');
            } else {
                $uNick = 'Anonym';
            }
            $dateRaw = trim($request->postString('cash_date'));
            $bookedAt = $dateRaw !== '' ? (strtotime($dateRaw . ' 12:00:00') ?: time()) : time();
            $isActive = $request->postInt('cash_active', 1) === 1 ? 1 : 0;
            $desc = mb_substr(trim($request->postString('cash_desc')), 0, 255);

            $payload = [
                'entry_type'   => $type,
                'amount_cents' => $cents,
                'category'     => $type === 'income' ? 'Einzahlung' : 'Ausgabe',
                'description'  => $desc,
                'user_id'      => $uid,
                'user_nick'    => $uNick,
                'is_active'    => $isActive,
                'booked_at'    => $bookedAt,
                'updated_at'   => time(),
            ];
            if ($cashId > 0) {
                $db->update('plug_treasury', $payload, ['id' => $cashId]);
                Session::flash('success', 'Clankasse-Buchung #' . $cashId . ' wurde aktualisiert.');
            } else {
                $payload['is_voluntary'] = 0;
                $payload['created_at'] = time();
                $db->insert('plug_treasury', $payload);
                Session::flash('success', 'Clankasse-Buchung wurde gespeichert.');
            }
            return Response::redirect('index.php?route=donation-bar&tab=warcash');
        }

        if ($action === 'toggle_warcash') {
            $id = $request->postInt('id', 0);
            $row = $db->fetchOne('SELECT is_active FROM ' . $db->table('plug_treasury') . ' WHERE id = ? LIMIT 1', [$id]);
            if (is_array($row)) {
                $db->update('plug_treasury', ['is_active' => empty($row['is_active']) ? 1 : 0, 'updated_at' => time()], ['id' => $id]);
                Session::flash('success', 'Status der Buchung #' . $id . ' wurde umgeschaltet.');
            }
            return Response::redirect('index.php?route=donation-bar&tab=warcash');
        }

        if ($action === 'del_warcash') {
            $id = $request->postInt('id', 0);
            if ($id > 0) {
                $db->delete('plug_treasury', ['id' => $id]);
                Session::flash('success', 'Clankasse-Buchung #' . $id . ' wurde gelöscht.');
            }
            return Response::redirect('index.php?route=donation-bar&tab=warcash');
        }

        // --- Tab 4: Einstellungen ---
        if ($action === 'save_settings') {
            $ppTarget = trim($request->postString('spend_paypal_id'));
            if ($ppTarget !== '' && DonationService::buildPayPalUrl($ppTarget) === '') {
                Session::flash('danger', 'Ungültiges PayPal-Ziel (erlaubt: Hosted-Button-ID, PayPal.me-Link, HTTPS-URL oder E-Mail).');
                return Response::redirect('index.php?route=donation-bar&tab=settings');
            }
            $roles = array_keys(DonationService::roleOptions());
            $spRole = in_array($request->postString('spend_spendlist_rights', 'user'), $roles, true)
                ? $request->postString('spend_spendlist_rights', 'user') : 'user';
            $wcRole = in_array($request->postString('warcash_rights', 'user'), $roles, true)
                ? $request->postString('warcash_rights', 'user') : 'user';

            $goalFallback = max(100, DonationService::parseEuroToCents($request->postString('goal_eur_fallback', '100,00')));

            $newCfg = [
                'title'               => mb_substr(trim($request->postString('spend_title', 'Spendenliste & Spendenbarometer')) ?: 'Spendenliste & Spendenbarometer', 0, 120),
                'paypal_target'       => mb_substr($ppTarget, 0, 255),
                'goal_cents_fallback' => $goalFallback,
                'spendlist_min_role'  => $spRole,
                'allow_group_id'      => max(0, $request->postInt('spend_allowuseredit', 0)),
                'intro_text'          => mb_substr(trim($request->postString('spend_text')), 0, 3000),
                'per_page'            => max(5, min(100, $request->postInt('spend_per_page', 20))),
                'show_bank'           => $request->postInt('spend_showbank', 0) === 1,
                'bank_holder'         => mb_substr(trim($request->postString('spend_ktowner')), 0, 120),
                'bank_name'           => mb_substr(trim($request->postString('spend_bankname')), 0, 120),
                'bank_iban'           => mb_substr(trim($request->postString('spend_iban')), 0, 64),
                'bank_bic'            => mb_substr(trim($request->postString('spend_bic')), 0, 32),
                'bank_account'        => mb_substr(trim($request->postString('spend_ktnr')), 0, 40),
                'bank_blz'            => mb_substr(trim($request->postString('spend_blz')), 0, 32),
                'warcash_active'      => $request->postInt('warcash_active', 0) === 1,
                'warcash_min_role'    => $wcRole,
                'warcash_per_page'    => max(5, min(100, $request->postInt('warcash_perpage', 25))),
                'warcash_show_bank'   => $request->postInt('warcash_showbank', 0) === 1,
            ];
            DonationService::saveConfig($db, $config, $newCfg);
            Session::flash('success', 'Einstellungen für Spendenliste & Clankasse wurden gespeichert.');
            return Response::redirect('index.php?route=donation-bar&tab=settings');
        }

        return Response::redirect('index.php?route=donation-bar&tab=' . $fallbackTab);
    }

    /**
     * Tab 1: Spendenliste verwalten (Anlegen, Bearbeiten, Löschen).
     *
     * @param array<string, mixed> $ov
     */
    private static function renderTabDonations(Request $request, AdminApp $admin, array $ov): string
    {
        $app = $admin->app();
        $db = $app->db();
        $sc = $app->statusColors();
        $e = static fn(mixed $v): string => Security::escape($v);

        $editId = max(0, $request->getInt('edit_id', 0));
        $editRow = $editId > 0
            ? $db->fetchOne('SELECT * FROM ' . $db->table('plug_donations') . ' WHERE id = ? LIMIT 1', [$editId])
            : null;
        $isEdit = is_array($editRow);

        $users = $db->fetchAll('SELECT id, username FROM ' . $db->table('users') . ' WHERE status = 1 ORDER BY username ASC LIMIT 300');
        $selUid = $isEdit ? (int)$editRow['user_id'] : 0;
        $uOpts = '<option value="0">-- Anonym / Freitext --</option>';
        foreach ($users as $u) {
            $uid = (int)$u['id'];
            $uOpts .= '<option value="' . $uid . '"' . ($uid === $selUid ? ' selected' : '') . '>' . $e($u['username']) . ' (#' . $uid . ')</option>';
        }

        $valAmt  = $isEdit ? number_format(((int)$editRow['amount_cents']) / 100, 2, ',', '') : '';
        $valDate = $isEdit && (int)$editRow['donated_at'] > 0 ? date('Y-m-d', (int)$editRow['donated_at']) : date('Y-m-d');
        $valNote = $isEdit ? (string)$editRow['note'] : '';
        $valName = $isEdit && $selUid === 0 && empty($editRow['is_anonymous']) ? (string)$editRow['donor_name'] : '';
        $valAnon = $isEdit && !empty($editRow['is_anonymous']);

        $form = '<div class="mnc-da-panel">'
            . '<div class="mnc-da-head"><span>' . ($isEdit ? 'Spende #' . $editId . ' bearbeiten' : 'Neue Spende eintragen') . '</span>'
            . ($isEdit ? '<a class="mnc-da-cancel" href="index.php?route=donation-bar&amp;tab=donations">Abbrechen</a>' : '') . '</div>'
            . '<form method="post" action="index.php?route=donation-bar&amp;tab=donations">'
            . '<input type="hidden" name="don_action" value="save_spend">'
            . '<input type="hidden" name="sp_id" value="' . ($isEdit ? $editId : 0) . '">'
            . '<table class="mnc-da-ftbl"><tbody>'
            . '<tr><th>Spender (Benutzer)</th><td><div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">'
            . '<select name="sp_userid" style="min-width:190px;">' . $uOpts . '</select>'
            . '<input type="text" name="donor_name" value="' . $e($valName) . '" maxlength="80" placeholder="Freitext (optional)" style="width:165px;">'
            . '<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;font-size:12px;color:#475569;">'
            . '<input type="checkbox" name="is_anonymous" value="1"' . ($valAnon ? ' checked' : '') . '> Anonym</label>'
            . '</div></td></tr>'
            . '<tr><th>Betrag (€)</th><td><input type="text" name="sp_payment" value="' . $e($valAmt) . '" required placeholder="z.B. 10,00" style="width:115px;"></td></tr>'
            . '<tr><th>Datum</th><td><input type="date" name="sp_date" value="' . $e($valDate) . '" style="width:150px;"></td></tr>'
            . '<tr><th>Verwendungszweck / Hinweis</th><td><input type="text" name="sp_text" value="' . $e($valNote) . '" maxlength="255" placeholder="z.B. Laufende Kosten" style="width:360px;max-width:100%;"></td></tr>'
            . '</tbody></table>'
            . '<div class="mnc-da-bar"><button type="submit" class="mnc-da-submit">'
            . ($isEdit ? 'Änderungen speichern' : 'Spende eintragen') . '</button></div>'
            . '</form></div>';

        $dTbl = $db->table('plug_donations');
        $uTbl = $db->table('users');
        $donations = $db->fetchAll(
            "SELECT d.*, u.username, u.role_slug, u.is_main_admin
             FROM {$dTbl} d LEFT JOIN {$uTbl} u ON u.id = d.user_id
             ORDER BY d.donated_at DESC, d.id DESC LIMIT 200"
        );

        $rows = '';
        foreach ($donations as $d) {
            $id = (int)$d['id'];
            if ((int)$d['user_id'] > 0 && !empty($d['username'])) {
                $who = '<strong>' . $sc->renderUsername((string)$d['username'], (string)$d['role_slug'], 'body', '../index.php?route=profile&id=' . (int)$d['user_id'], !empty($d['is_main_admin']))
                    . ' (#' . (int)$d['user_id'] . ')</strong>';
            } else {
                $who = '<strong>' . $e((string)$d['donor_name']) . '</strong>';
            }
            if (!empty($d['is_anonymous'])) {
                $who .= ' <span class="mnc-da-badge-pend">anonym</span>';
            }
            $rows .= '<tr>'
                . '<td style="white-space:nowrap;">#' . $id . '</td>'
                . '<td>' . $who . '</td>'
                . '<td>' . $e((string)$d['note']) . '</td>'
                . '<td style="text-align:center;white-space:nowrap;">' . date('d.m.Y', (int)$d['donated_at']) . '</td>'
                . '<td style="text-align:right;font-weight:800;white-space:nowrap;">' . $e(DonationService::formatCents((int)$d['amount_cents'])) . '</td>'
                . '<td style="text-align:right;white-space:nowrap;">'
                . '<a class="mnc-da-ic" href="index.php?route=donation-bar&amp;tab=donations&amp;edit_id=' . $id . '" title="Spende #' . $id . ' bearbeiten">' . DonationService::editIconSvg() . '</a> '
                . '<form method="post" action="index.php?route=donation-bar&amp;tab=donations" class="mnc-nav-inline-form" onsubmit="return confirm(\'Spende #' . $id . ' wirklich löschen?\');">'
                . '<input type="hidden" name="don_action" value="del_spend"><input type="hidden" name="sp_id" value="' . $id . '">'
                . '<button type="submit" class="mnc-da-ic" title="Spende #' . $id . ' löschen">' . DonationService::deleteIconSvg() . '</button></form></td></tr>';
        }

        $table = '<div class="mnc-da-panel">'
            . '<div class="mnc-da-head"><span>Spendenliste (' . count($donations) . ' neueste Einträge &ndash; Gesamt: ' . $e(DonationService::formatCents($ov['total_cents'])) . ')</span></div>'
            . '<div style="overflow-x:auto;"><table class="mnc-da-tbl"><thead><tr>'
            . '<th>ID</th><th>Spender</th><th>Verwendungszweck</th><th style="text-align:center;">Datum</th><th style="text-align:right;">Betrag</th><th style="text-align:right;">Aktion</th>'
            . '</tr></thead><tbody>'
            . ($rows !== '' ? $rows : '<tr><td colspan="6" class="mnc-muted" style="padding:14px;">Noch keine Spenden erfasst.</td></tr>')
            . '</tbody></table></div></div>';

        return $form . $table;
    }

    /**
     * Tab 2: Monatliche Fixkosten verwalten.
     *
     * @param array<string, mixed> $ov
     */
    private static function renderTabCosts(Request $request, AdminApp $admin, array $ov): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);

        $editId = max(0, $request->getInt('edit_cost', 0));
        $editRow = $editId > 0
            ? $db->fetchOne('SELECT * FROM ' . $db->table('plug_donation_costs') . ' WHERE id = ? LIMIT 1', [$editId])
            : null;
        $isEdit = is_array($editRow);

        $form = '<div class="mnc-da-panel">'
            . '<div class="mnc-da-head"><span>' . ($isEdit ? 'Fixkosten-Position #' . $editId . ' bearbeiten' : 'Neue monatliche Fixkosten-Position anlegen') . '</span>'
            . ($isEdit ? '<a class="mnc-da-cancel" href="index.php?route=donation-bar&amp;tab=costs">Abbrechen</a>' : '') . '</div>'
            . '<form method="post" action="index.php?route=donation-bar&amp;tab=costs">'
            . '<input type="hidden" name="don_action" value="save_cost">'
            . '<input type="hidden" name="cost_id" value="' . ($isEdit ? $editId : 0) . '">'
            . '<input type="hidden" name="cost_sorting" value="' . ($isEdit ? (int)$editRow['sorting'] : 0) . '">'
            . '<input type="hidden" name="cost_active" value="1">'
            . '<table class="mnc-da-ftbl"><tbody>'
            . '<tr><th>Bezeichnung</th><td><input type="text" name="cost_title" value="' . $e($isEdit ? $editRow['title'] : '') . '" required maxlength="120" placeholder="z.B. Webspace Homepage oder TS3-Server" style="width:340px;max-width:100%;"></td></tr>'
            . '<tr><th>Monatlicher Betrag (€)</th><td><input type="text" name="cost_amount" value="' . $e($isEdit ? number_format(((int)$editRow['amount_cents']) / 100, 2, ',', '') : '') . '" required placeholder="z.B. 16,00" style="width:115px;"></td></tr>'
            . '</tbody></table>'
            . '<div class="mnc-da-bar"><button type="submit" class="mnc-da-submit">'
            . ($isEdit ? 'Änderungen speichern' : 'Fixkosten hinzufügen') . '</button></div>'
            . '</form></div>';

        $allCosts = $db->fetchAll('SELECT * FROM ' . $db->table('plug_donation_costs') . ' ORDER BY sorting ASC, id ASC');
        $rows = '';
        foreach ($allCosts as $c) {
            $cid = (int)$c['id'];
            $rows .= '<tr>'
                . '<td style="white-space:nowrap;">#' . $cid . '</td>'
                . '<td><strong>' . $e((string)$c['title']) . '</strong></td>'
                . '<td style="text-align:right;font-weight:800;white-space:nowrap;">' . $e(DonationService::formatCents((int)$c['amount_cents'])) . '</td>'
                . '<td style="text-align:right;white-space:nowrap;">'
                . '<a class="mnc-da-ic" href="index.php?route=donation-bar&amp;tab=costs&amp;edit_cost=' . $cid . '" title="Position #' . $cid . ' bearbeiten">' . DonationService::editIconSvg() . '</a> '
                . '<form method="post" action="index.php?route=donation-bar&amp;tab=costs" class="mnc-nav-inline-form" onsubmit="return confirm(\'Position wirklich löschen?\');">'
                . '<input type="hidden" name="don_action" value="del_cost"><input type="hidden" name="cost_id" value="' . $cid . '">'
                . '<button type="submit" class="mnc-da-ic" title="Position #' . $cid . ' löschen">' . DonationService::deleteIconSvg() . '</button></form></td></tr>';
        }

        $table = '<div class="mnc-da-panel">'
            . '<div class="mnc-da-head"><span>Monatliche Fixkosten (Gesamt: ' . $e(DonationService::formatCents($ov['costs_cents'])) . ')</span></div>'
            . '<table class="mnc-da-tbl"><thead><tr><th>ID</th><th>Position</th><th style="text-align:right;">Betrag / Monat</th><th style="text-align:right;">Aktion</th></tr></thead><tbody>'
            . ($rows !== '' ? $rows : '<tr><td colspan="4" class="mnc-muted" style="padding:14px;">Noch keine Fixkosten hinterlegt. Es greift das Fallback-Monatsziel aus den Einstellungen.</td></tr>')
            . '</tbody></table></div>';

        return $form . $table;
    }

    /**
     * Tab 3: Clankasse (Buchungen auf gemeinsamer Tabelle mnc_plug_treasury).
     *
     * @param array{income_cents: int, expense_cents: int, balance_cents: int, income_count: int, expense_count: int, total_count: int} $tr
     */
    private static function renderTabWarcash(Request $request, AdminApp $admin, array $tr): string
    {
        $app = $admin->app();
        $db = $app->db();
        $sc = $app->statusColors();
        $e = static fn(mixed $v): string => Security::escape($v);

        $editId = max(0, $request->getInt('edit_cash', 0));
        $editRow = $editId > 0
            ? $db->fetchOne('SELECT * FROM ' . $db->table('plug_treasury') . ' WHERE id = ? LIMIT 1', [$editId])
            : null;
        $isEdit = is_array($editRow);

        $users = $db->fetchAll('SELECT id, username FROM ' . $db->table('users') . ' WHERE status = 1 ORDER BY username ASC LIMIT 300');
        $selUid = $isEdit ? (int)$editRow['user_id'] : 0;
        $uOpts = '<option value="0">-- Anonym / Freitext --</option>';
        foreach ($users as $u) {
            $uid = (int)$u['id'];
            $uOpts .= '<option value="' . $uid . '"' . ($uid === $selUid ? ' selected' : '') . '>' . $e($u['username']) . ' (#' . $uid . ')</option>';
        }

        $typeVal = $isEdit ? (string)$editRow['entry_type'] : 'income';
        $amtVal  = $isEdit ? number_format(((int)$editRow['amount_cents']) / 100, 2, ',', '') : '';
        $dateVal = $isEdit && (int)$editRow['booked_at'] > 0 ? date('Y-m-d', (int)$editRow['booked_at']) : date('Y-m-d');
        $actVal  = $isEdit ? !empty($editRow['is_active']) : true;

        $form = '<div class="mnc-da-panel">'
            . '<div class="mnc-da-head"><span>' . ($isEdit ? 'Clankasse-Buchung #' . $editId . ' bearbeiten' : 'Neue Clankasse-Buchung erfassen') . '</span>'
            . ($isEdit ? '<a class="mnc-da-cancel" href="index.php?route=donation-bar&amp;tab=warcash">Abbrechen</a>' : '') . '</div>'
            . '<form method="post" action="index.php?route=donation-bar&amp;tab=warcash">'
            . '<input type="hidden" name="don_action" value="save_warcash">'
            . '<input type="hidden" name="cash_id" value="' . ($isEdit ? $editId : 0) . '">'
            . '<table class="mnc-da-ftbl"><tbody>'
            . '<tr><th>Buchungsart</th><td><select name="cash_type" style="min-width:190px;">'
            . '<option value="income"' . ($typeVal === 'income' ? ' selected' : '') . '>Einnahme (+)</option>'
            . '<option value="expense"' . ($typeVal === 'expense' ? ' selected' : '') . '>Ausgabe (-)</option>'
            . '</select></td></tr>'
            . '<tr><th>Mitglied (optional)</th><td><select name="cash_userid" style="min-width:190px;">' . $uOpts . '</select></td></tr>'
            . '<tr><th>Anzeigename (falls abweichend)</th><td><input type="text" name="cash_nick" value="' . $e($isEdit ? (string)$editRow['user_nick'] : '') . '" maxlength="80" style="width:240px;"></td></tr>'
            . '<tr><th>Betrag (€)</th><td><input type="text" name="cash_amount" value="' . $e($amtVal) . '" required placeholder="z.B. 10,00" style="width:115px;"></td></tr>'
            . '<tr><th>Buchungsdatum</th><td><input type="date" name="cash_date" value="' . $e($dateVal) . '" style="width:150px;"></td></tr>'
            . '<tr><th>Status</th><td><select name="cash_active" style="min-width:190px;">'
            . '<option value="1"' . ($actVal ? ' selected' : '') . '>Verbucht / Bestätigt</option>'
            . '<option value="0"' . (!$actVal ? ' selected' : '') . '>Offen / Ausstehend</option>'
            . '</select></td></tr>'
            . '<tr><th>Beschreibung / Zweck</th><td><input type="text" name="cash_desc" value="' . $e($isEdit ? (string)$editRow['description'] : '') . '" maxlength="255" placeholder="z.B. Laufende Kosten / Clanbeitrag" style="width:360px;max-width:100%;"></td></tr>'
            . '</tbody></table>'
            . '<div class="mnc-da-bar"><button type="submit" class="mnc-da-submit">'
            . ($isEdit ? 'Buchung aktualisieren' : 'Buchung speichern') . '</button></div>'
            . '</form></div>';

        $tTbl = $db->table('plug_treasury');
        $uTbl = $db->table('users');
        $entries = $db->fetchAll(
            "SELECT t.*, u.username, u.role_slug, u.is_main_admin
             FROM {$tTbl} t LEFT JOIN {$uTbl} u ON u.id = t.user_id
             ORDER BY t.booked_at DESC, t.id DESC LIMIT 200"
        );

        $rows = '';
        foreach ($entries as $en) {
            $id = (int)$en['id'];
            $isInc = (string)$en['entry_type'] !== 'expense';
            $isAct = !empty($en['is_active']);
            $who = !empty($en['username'])
                ? '<strong>' . $sc->renderUsername((string)$en['username'], (string)$en['role_slug'], 'body', '../index.php?route=profile&id=' . (int)$en['user_id'], !empty($en['is_main_admin'])) . '</strong>'
                : '<strong>' . $e((string)($en['user_nick'] ?: 'Clan')) . '</strong>';
            $amtTxt = ($isInc ? '+' : '-') . DonationService::formatCents((int)$en['amount_cents']);
            $amtStyle = $isInc ? 'color:#15803d;font-weight:800;' : 'color:#dc2626;font-weight:800;';

            $rows .= '<tr' . (!$isAct ? ' style="background:#fffbeb;"' : '') . '>'
                . '<td style="white-space:nowrap;">#' . $id . '</td>'
                . '<td>' . ($isInc ? '<span class="mnc-da-badge-in">Einnahme</span>' : '<span class="mnc-da-badge-out">Ausgabe</span>') . '</td>'
                . '<td>' . $who . '</td>'
                . '<td>' . $e((string)($en['description'] ?: $en['category'])) . '</td>'
                . '<td style="text-align:center;white-space:nowrap;">' . date('d.m.Y', (int)$en['booked_at']) . '</td>'
                . '<td style="text-align:right;white-space:nowrap;' . $amtStyle . '">' . $e($amtTxt) . '</td>'
                . '<td style="text-align:right;white-space:nowrap;">'
                . '<a class="mnc-da-ic" href="index.php?route=donation-bar&amp;tab=warcash&amp;edit_cash=' . $id . '" title="Buchung #' . $id . ' bearbeiten">' . DonationService::editIconSvg() . '</a> '
                . '<form method="post" action="index.php?route=donation-bar&amp;tab=warcash" class="mnc-nav-inline-form">'
                . '<input type="hidden" name="don_action" value="toggle_warcash"><input type="hidden" name="id" value="' . $id . '">'
                . '<button type="submit" class="mnc-da-ic" title="' . ($isAct ? 'Auf Offen setzen' : 'Verbuchen / Bestätigen') . '">' . DonationService::statusIconSvg($isAct) . '</button></form> '
                . '<form method="post" action="index.php?route=donation-bar&amp;tab=warcash" class="mnc-nav-inline-form" onsubmit="return confirm(\'Buchung #' . $id . ' wirklich löschen?\');">'
                . '<input type="hidden" name="don_action" value="del_warcash"><input type="hidden" name="id" value="' . $id . '">'
                . '<button type="submit" class="mnc-da-ic" title="Buchung #' . $id . ' löschen">' . DonationService::deleteIconSvg() . '</button></form></td></tr>';
        }

        $table = '<div class="mnc-da-panel">'
            . '<div class="mnc-da-head"><span>Clankasse-Buchungen (Saldo: ' . $e(DonationService::formatCents($tr['balance_cents']))
            . ' | +' . $e(DonationService::formatCents($tr['income_cents'])) . ' / -' . $e(DonationService::formatCents($tr['expense_cents'])) . ')</span></div>'
            . '<div style="overflow-x:auto;"><table class="mnc-da-tbl"><thead><tr>'
            . '<th>ID</th><th>Art</th><th>Mitglied</th><th>Beschreibung</th><th style="text-align:center;">Datum</th><th style="text-align:right;">Betrag</th><th style="text-align:right;">Status / Aktion</th>'
            . '</tr></thead><tbody>'
            . ($rows !== '' ? $rows : '<tr><td colspan="7" class="mnc-muted" style="padding:14px;">Noch keine Clankasse-Buchungen vorhanden.</td></tr>')
            . '</tbody></table></div></div>';

        return $form . $table;
    }

    /**
     * Tab 4: Einstellungen (PayPal, Rechte, Bankverbindung, Clankasse).
     *
     * @param array<string, mixed> $cfg
     */
    private static function renderTabSettings(AdminApp $admin, array $cfg): string
    {
        $app = $admin->app();
        $e = static fn(mixed $v): string => Security::escape($v);

        $roleOpts = static function (string $selected) use ($e): string {
            $out = '';
            foreach (DonationService::roleOptions() as $slug => $lbl) {
                $out .= '<option value="' . $e($slug) . '"' . ($slug === $selected ? ' selected' : '') . '>' . $e($lbl) . '</option>';
            }
            return $out;
        };

        $groups = $app->groups()->all();
        $selGrp = (int)($cfg['allow_group_id'] ?? 0);
        $grpOpts = '<option value="0">-- Nur Administratoren --</option>';
        foreach ($groups as $gid => $g) {
            $grpOpts .= '<option value="' . (int)$gid . '"' . ((int)$gid === $selGrp ? ' selected' : '') . '>' . $e($g['name']) . '</option>';
        }

        $fallbackEur = number_format(max(100, (int)($cfg['goal_cents_fallback'] ?? 10000)) / 100, 2, ',', '');

        return '<form method="post" action="index.php?route=donation-bar&amp;tab=settings">'
            . '<input type="hidden" name="don_action" value="save_settings">'
            . '<input type="hidden" name="spend_title" value="' . $e((string)($cfg['title'] ?? 'Spendenliste & Spendenbarometer')) . '">'
            . '<input type="hidden" name="goal_eur_fallback" value="' . $e($fallbackEur) . '">'
            . '<input type="hidden" name="spend_per_page" value="' . max(5, min(100, (int)($cfg['per_page'] ?? 20))) . '">'
            . '<div class="mnc-da-panel">'
            . '<div class="mnc-da-head"><span>Spendenliste &amp; PayPal-Einstellungen</span></div>'
            . '<table class="mnc-da-ftbl"><tbody>'
            . '<tr><th>PayPal-Ziel (Hosted-Button-ID, PayPal.me-Link oder E-Mail)</th>'
            . '<td><input type="text" name="spend_paypal_id" value="' . $e((string)($cfg['paypal_target'] ?? '')) . '" maxlength="255" placeholder="z.B. THR6MXBKUJEUA oder https://paypal.me/..." style="width:320px;max-width:100%;">'
            . '<span class="mnc-da-help">Leer lassen, um den PayPal-Button auszublenden.</span></td></tr>'
            . '<tr><th>Sichtbarkeit der Spenderliste (Mindeststatus)</th><td><select name="spend_spendlist_rights" style="min-width:180px;">' . $roleOpts((string)($cfg['spendlist_min_role'] ?? 'user')) . '</select></td></tr>'
            . '<tr><th>Zusätzlich berechtigte Benutzergruppe (Frontend-Verwaltung)</th><td><select name="spend_allowuseredit" style="min-width:180px;">' . $grpOpts . '</select></td></tr>'
            . '<tr><th>Infotext über dem Barometer (BBCode erlaubt)</th><td><textarea name="spend_text" rows="3" maxlength="3000">' . $e((string)($cfg['intro_text'] ?? '')) . '</textarea></td></tr>'

            . '<tr><td colspan="2" class="mnc-da-subhead">Bankverbindung (wird aus Datenschutzgründen nur angemeldeten Benutzern gezeigt)</td></tr>'
            . '<tr><th>Bankverbindung anzeigen</th><td><input type="hidden" name="spend_showbank" value="0">'
            . '<label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">'
            . '<input type="checkbox" name="spend_showbank" value="1"' . (!empty($cfg['show_bank']) ? ' checked' : '') . '> Bankdaten auf der Spenden- &amp; Kassen-Seite einblenden</label></td></tr>'
            . '<tr><th>Kontoinhaber</th><td><input type="text" name="spend_ktowner" value="' . $e((string)($cfg['bank_holder'] ?? '')) . '" maxlength="120" style="width:320px;max-width:100%;"></td></tr>'
            . '<tr><th>Bankname</th><td><input type="text" name="spend_bankname" value="' . $e((string)($cfg['bank_name'] ?? '')) . '" maxlength="120" style="width:320px;max-width:100%;"></td></tr>'
            . '<tr><th>IBAN (empfohlen)</th><td><input type="text" name="spend_iban" value="' . $e((string)($cfg['bank_iban'] ?? '')) . '" maxlength="64" placeholder="DE..." style="width:320px;max-width:100%;"></td></tr>'
            . '<tr><th>BIC</th><td><input type="text" name="spend_bic" value="' . $e((string)($cfg['bank_bic'] ?? '')) . '" maxlength="32" style="width:180px;"></td></tr>'
            . '<tr><th>Legacy Kontonummer / BLZ (nur Fallback falls IBAN leer)</th>'
            . '<td><div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">'
            . '<span>Kto:</span><input type="text" name="spend_ktnr" value="' . $e((string)($cfg['bank_account'] ?? '')) . '" maxlength="40" style="width:130px;">'
            . '<span>BLZ:</span><input type="text" name="spend_blz" value="' . $e((string)($cfg['bank_blz'] ?? '')) . '" maxlength="32" style="width:110px;">'
            . '</div></td></tr>'

            . '<tr><td colspan="2" class="mnc-da-subhead">Clankasse-Einstellungen (?route=treasury)</td></tr>'
            . '<tr><th>Clankasse aktiv</th><td><input type="hidden" name="warcash_active" value="0">'
            . '<label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">'
            . '<input type="checkbox" name="warcash_active" value="1"' . (!empty($cfg['warcash_active']) ? ' checked' : '') . '> Frontend-Modul ?route=treasury aktivieren</label></td></tr>'
            . '<tr><th>Zugriffsrecht Clankasse (Mindeststatus)</th><td><select name="warcash_rights" style="min-width:180px;">' . $roleOpts((string)($cfg['warcash_min_role'] ?? 'user')) . '</select></td></tr>'
            . '<tr><th>Buchungen pro Seite</th><td><input type="number" name="warcash_perpage" value="' . max(5, min(100, (int)($cfg['warcash_per_page'] ?? 25))) . '" min="5" max="100" style="width:74px;"></td></tr>'
            . '<tr><th>Zahlungsbox unter Clankasse anzeigen</th><td><input type="hidden" name="warcash_showbank" value="0">'
            . '<label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">'
            . '<input type="checkbox" name="warcash_showbank" value="1"' . (!empty($cfg['warcash_show_bank']) ? ' checked' : '') . '> PayPal &amp; Bankdaten auch in der Clankasse anzeigen</label></td></tr>'
            . '</tbody></table>'
            . '<div class="mnc-da-bar"><button type="submit" class="mnc-da-submit">Einstellungen speichern</button></div>'
            . '</div></form>';
    }
}
