<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Session;
use MyNextCMS\Models\StatsAndBanners;

/**
 * ACP-Controller für DSGVO-Besucherstatistik, Referer-Bereinigung & Banner-/Werbemanager.
 */
final class StatsBannerAdminController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function stats(Request $request): Response
    {
        $app = $this->admin->app();
        $tab = $request->getString('tab', 'impressions') === 'referrers' ? 'referrers' : 'impressions';

        if ($request->isPost() && $app->auth()->can('backups.manage')) {
            $action = $request->postString('stats_action');
            if ($action === 'purge_referrers') {
                $days = $request->postInt('days', 90);
                if (!in_array($days, [0, 30, 90, 180, 365], true)) {
                    $days = 90;
                }
                $removed = $app->statsAndBanners()->purgeReferrers($days);
                $app->auth()->audit($app->auth()->id(), 'acp.referrers_purged', ['days' => $days, 'removed' => $removed], $request->clientIp());
                Session::flash('success', sprintf('%d Referer-Einträge wurden bereinigt.', $removed));
                return Response::redirect('index.php?route=stats&tab=referrers');
            }
        }

        $online = $app->statsAndBanners()->onlineSnapshot(900);
        $onlineTotal = (int)$online['users_count'] + (int)$online['guests_count'];
        $recCount = $app->config()->getInt('stats_record_online_count', 0);
        $recAt = $app->config()->getInt('stats_record_online_at', 0);
        if ($onlineTotal > $recCount) {
            $recCount = $onlineTotal;
            $recAt = time();
            try {
                $app->config()->save($app->db(), 'stats_record_online_count', $recCount, 'stats');
                $app->config()->save($app->db(), 'stats_record_online_at', $recAt, 'stats');
            } catch (\Throwable) {
                // ignore if read-only
            }
        }

        $topContents = $app->db()->fetchAll(
            'SELECT id, content_type, title, views_count, downloads_count FROM '
            . $app->db()->table('contents') . " WHERE status = 'published' ORDER BY views_count DESC LIMIT 15"
        );

        $referrers = $app->statsAndBanners()->topReferrers(50);
        $rawRefFilter = trim($app->config()->getString('referer_filter', ''));
        if ($rawRefFilter !== '' && $referrers !== []) {
            $patterns = array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $rawRefFilter) ?: [])));
            if ($patterns !== []) {
                $referrers = array_values(array_filter($referrers, static function (array $row) use ($patterns): bool {
                    $host = strtolower((string)($row['host'] ?? ''));
                    foreach ($patterns as $pat) {
                        $p = strtolower($pat);
                        if ($p === '') {
                            continue;
                        }
                        if ((str_contains($p, '*') || str_contains($p, '?')) && fnmatch($p, $host, FNM_CASEFOLD)) {
                            return false;
                        }
                        if (str_contains($host, $p)) {
                            return false;
                        }
                    }
                    return true;
                }));
            }
        }

        return $this->admin->render('misc/stats', [
            'pageTitle' => $tab === 'referrers' ? 'Referrer-Links' : 'Seitenzugriffe',
            'activeTab' => $tab,
            'summary' => $app->statsAndBanners()->extendedSummary(),
            'online' => $online,
            'recordOnlineCount' => $recCount,
            'recordOnlineAt' => $recAt,
            'history' => $app->statsAndBanners()->dailyHistory(30),
            'referrers' => $referrers,
            'totalReferrers' => $app->statsAndBanners()->countReferrers(),
            'topContents' => $topContents,
            'canPurge' => $app->auth()->can('backups.manage'),
        ]);
    }

    public function banners(Request $request): Response
    {
        $app = $this->admin->app();
        $editId = $request->getInt('edit', 0);

        if ($request->isPost()) {
            $action = $request->postString('banner_action');
            try {
                if ($action === 'save') {
                    $id = $request->postInt('id', 0);
                    $startsRaw = trim($request->postString('starts_date'));
                    $endsRaw = trim($request->postString('ends_date'));
                    $startsAt = $startsRaw !== '' ? max(0, (int)strtotime($startsRaw . ' 00:00:00')) : 0;
                    $endsAt = $endsRaw !== '' ? max(0, (int)strtotime($endsRaw . ' 23:59:59')) : 0;

                    $rawTitle = trim($request->postString('title'));
                    $htmlCode = trim((string)$request->post('html_code', ''));
                    if ($rawTitle === '') {
                        $plain = trim(preg_replace('/\s+/', ' ', strip_tags($htmlCode)) ?? '');
                        $rawTitle = $plain !== '' ? mb_substr($plain, 0, 60) : 'Banner ' . date('d.m.Y H:i');
                    }

                    $payload = [
                        'title' => $rawTitle,
                        'zone' => $request->postString('zone', 'sidebar'),
                        'image_url' => $request->postString('image_url'),
                        'target_url' => $request->postString('target_url'),
                        'html_code' => $htmlCode,
                        'weight' => $request->postInt('weight', 1),
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                        'is_active' => $request->postBool('is_active'),
                        'reset_stats' => $request->postBool('reset_stats'),
                    ];

                    if ($id > 0) {
                        $app->statsAndBanners()->updateBanner($id, $payload);
                        $app->auth()->audit($app->auth()->id(), 'acp.banner_updated', ['id' => $id], $request->clientIp());
                        Session::flash('success', 'Banner wurde aktualisiert.');
                    } else {
                        $newId = $app->statsAndBanners()->createBanner($payload);
                        $app->auth()->audit($app->auth()->id(), 'acp.banner_created', ['id' => $newId], $request->clientIp());
                        Session::flash('success', 'Banner wurde angelegt.');
                    }
                } elseif ($action === 'toggle') {
                    $app->statsAndBanners()->toggleBanner($request->postInt('id', 0));
                    Session::flash('success', 'Banner-Status wurde umgeschaltet.');
                } elseif ($action === 'delete') {
                    $id = $request->postInt('id', 0);
                    if ($app->statsAndBanners()->deleteBanner($id)) {
                        $app->auth()->audit($app->auth()->id(), 'acp.banner_deleted', ['id' => $id], $request->clientIp());
                        Session::flash('success', 'Banner wurde gelöscht.');
                    }
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=banners');
        }

        return $this->admin->render('misc/banners', [
            'pageTitle' => 'Banner- & Werbemanager',
            'banners' => $app->statsAndBanners()->listBanners(null, false),
            'editBanner' => $editId > 0 ? $app->statsAndBanners()->findBanner($editId) : null,
            'zones' => StatsAndBanners::BANNER_ZONES,
        ]);
    }
}
