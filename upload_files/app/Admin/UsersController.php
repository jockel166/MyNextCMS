<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Models\User;

/**
 * Vollständiger ACP-Controller für Benutzerverwaltung (alle Filter, 5 Edit-Sektionen,
 * Plugin-Hook acp.user_edit_extra, Signatur-Bilder, Rollen/Statusfarben, Gruppen & Mitglieder,
 * Profilfelder & Bereinigung).
 */
final class UsersController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    /**
     * Benutzerübersicht inkl. vollständiger Filter-/Suchleiste (ID, Name/E-Mail, Online-Tage,
     * Gesperrt/Status, Gruppe, Rolle, Land & Bundesland) und Schnellaktionen.
     */
    public function index(Request $request): Response
    {
        $app = $this->admin->app();
        $db = $app->db();

        if ($request->isPost() && $app->auth()->can('users.manage')) {
            $action = $request->postString('user_action');
            $targetId = $request->postInt('user_id', 0);
            $target = $app->users()->findById($targetId);

            if ($target !== null) {
                $isProtected = !empty($target['is_main_admin']);
                if ($action === 'activate' && !$isProtected) {
                    $db->update('users', ['status' => User::STATUS_ACTIVE, 'activation_token' => ''], ['id' => $targetId]);
                    $app->auth()->audit($app->auth()->id(), 'acp.user_activated', ['target_id' => $targetId], $request->clientIp());
                    Session::flash('success', 'Benutzer "' . $target['username'] . '" wurde aktiviert.');
                } elseif ($action === 'ban' && !$isProtected && $targetId !== $app->auth()->id()) {
                    $db->update('users', ['status' => User::STATUS_BANNED], ['id' => $targetId]);
                    $app->auth()->audit($app->auth()->id(), 'acp.user_banned', ['target_id' => $targetId], $request->clientIp());
                    Session::flash('warning', 'Benutzer "' . $target['username'] . '" wurde gesperrt.');
                } elseif ($action === 'delete' && !$isProtected && $targetId !== $app->auth()->id()) {
                    $this->purgeUserAccount($targetId);
                    $app->auth()->audit($app->auth()->id(), 'acp.user_deleted', ['target_id' => $targetId, 'username' => $target['username']], $request->clientIp());
                    Session::flash('success', 'Benutzer "' . $target['username'] . '" wurde dauerhaft gelöscht.');
                } elseif ($isProtected) {
                    Session::flash('danger', 'Der Hauptadministrator ist geschützt und kann nicht gesperrt oder gelöscht werden.');
                }
            }

            return Response::redirect('index.php?route=users');
        }

        $uidFilter = max(0, $request->getInt('uid', 0));
        $search = $request->getString('q');
        $roleFilter = $request->getString('role');
        $groupFilter = max(0, $request->getInt('group_id', 0));
        $statusFilter = $request->getString('status', 'all');
        $onlineDays = $request->getString('online_days', 'all');
        $countryFilter = strtoupper($request->getString('country'));
        $regionFilter = $request->getString('region');

        $where = ['1 = 1'];
        $params = [];

        if ($uidFilter > 0) {
            $where[] = 'id = ?';
            $params[] = $uidFilter;
        }
        if ($search !== '') {
            $where[] = '(LOWER(username) LIKE LOWER(?) OR LOWER(nickname) LIKE LOWER(?) OR LOWER(email) LIKE LOWER(?))';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($roleFilter !== '' && preg_match('/^[a-z0-9_\-]{2,32}$/i', $roleFilter)) {
            $where[] = 'role_slug = ?';
            $params[] = $roleFilter;
        }
        if ($groupFilter > 0) {
            $where[] = 'group_id = ?';
            $params[] = $groupFilter;
        }
        if (in_array($statusFilter, ['0', '1', '2'], true)) {
            $where[] = 'status = ?';
            $params[] = (int)$statusFilter;
        }
        if ($onlineDays === 'never') {
            $where[] = 'last_activity_at = 0';
        } elseif (ctype_digit($onlineDays) && (int)$onlineDays > 0) {
            $cutoff = time() - ((int)$onlineDays * 86400);
            $where[] = 'last_activity_at >= ?';
            $params[] = $cutoff;
        }
        if ($countryFilter !== '' && preg_match('/^[A-Z]{2,3}$/', $countryFilter)) {
            $where[] = 'UPPER(country_code) = ?';
            $params[] = $countryFilter;
        }
        if ($regionFilter !== '') {
            $where[] = 'LOWER(region) LIKE LOWER(?)';
            $params[] = '%' . $regionFilter . '%';
        }

        $users = $db->fetchAll(
            'SELECT id, username, nickname, email, role_slug, group_id, status, is_main_admin,
                    country_code, region, last_login_at, last_activity_at, created_at,
                    profile_edit_locked, is_ghost
             FROM ' . $db->table('users') . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY is_main_admin DESC, id DESC LIMIT 250',
            $params
        );

        return $this->admin->render('users/index', [
            'pageTitle' => $app->translator()->get('acp.users_title'),
            'users' => $users,
            'roles' => $app->roles()->all(),
            'groups' => $app->groups()->all(),
            'countries' => User::COUNTRIES,
            'regions' => User::REGIONS,
            'uidFilter' => $uidFilter,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'groupFilter' => $groupFilter,
            'statusFilter' => $statusFilter,
            'onlineDays' => $onlineDays,
            'countryFilter' => $countryFilter,
            'regionFilter' => $regionFilter,
            'canManage' => $app->auth()->can('users.manage'),
        ]);
    }

    /**
     * Benutzer neu anlegen oder vollständig bearbeiten (alle 5 Sektionen, Medien, Sperren,
     * Forenbeiträge +/- Offset, benutzerdefinierte Profilfelder, Plugin-Hook acp.user_edit_extra,
     * E-Mail-Benachrichtigung & Löschen).
     */
    public function edit(Request $request): Response
    {
        $app = $this->admin->app();
        $db = $app->db();
        $id = $request->isPost() ? $request->postInt('id', 0) : $request->getInt('id', 0);
        $existing = $id > 0 ? $app->users()->findById($id) : null;
        $error = '';

        // Direktes Löschen aus der Edit-Ansicht (Button oder Checkbox user_delete)
        if ($request->isPost() && $existing !== null && ($request->postString('edit_action') === 'delete_user' || $request->postBool('user_delete'))) {
            $targetId = (int)$existing['id'];
            if (!empty($existing['is_main_admin']) || $targetId === $app->auth()->id()) {
                Session::flash('danger', 'Dieses Benutzerkonto ist geschützt und kann nicht gelöscht werden.');
                return Response::redirect('index.php?route=user-edit&id=' . $targetId);
            }
            $this->purgeUserAccount($targetId);
            $app->auth()->audit($app->auth()->id(), 'acp.user_deleted', ['target_id' => $targetId, 'username' => $existing['username']], $request->clientIp());
            Session::flash('success', 'Benutzer "' . (string)$existing['username'] . '" wurde dauerhaft gelöscht.');
            return Response::redirect('index.php?route=users');
        }

        if ($request->isPost()) {
            $username = $request->postString('username');
            $nickname = mb_substr($request->postString('nickname'), 0, 64);
            $email = strtolower($request->postString('email'));
            $roleSlug = $request->postString('role_slug', 'user');
            $groupId = max(0, $request->postInt('group_id', 0));
            if ($request->post('edit_activate_present') !== null && $request->post('status') === null) {
                $status = $request->postBool('edit_activate') ? User::STATUS_ACTIVE : User::STATUS_BANNED;
            } else {
                $status = max(0, min(2, $request->postInt('status', User::STATUS_ACTIVE)));
            }
            if ($request->postBool('activate_now')) {
                $status = User::STATUS_ACTIVE;
            }
            $password = (string)$request->post('password', '');

            if (mb_strlen($username) < 2 || mb_strlen($username) > 80 || preg_match('/[\x00-\x1F\x7F<>"\'\\\\]/u', $username) === 1) {
                $error = 'Login-Benutzername muss 2–80 Zeichen lang sein und darf keine Steuer- oder HTML-Zeichen (<, >, ", \') enthalten.';
            } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $error = 'Bitte eine gültige E-Mail-Adresse eingeben.';
            } elseif ($app->roles()->findBySlug($roleSlug) === null) {
                $error = 'Ungültige Rolle ausgewählt.';
            } elseif ($existing === null && mb_strlen($password) < 8) {
                $error = 'Für neue Benutzer ist ein Passwort mit mindestens 8 Zeichen erforderlich.';
            } elseif ($existing !== null && $password !== '' && mb_strlen($password) < 8) {
                $error = 'Ein neues Passwort muss mindestens 8 Zeichen lang sein.';
            } else {
                $conflictMail = $app->users()->findByEmail($email);
                $conflictUser = $app->users()->findByUsername($username);
                if ($conflictMail !== null && ($existing === null || (int)$conflictMail['id'] !== (int)$existing['id'])) {
                    $error = 'Diese E-Mail-Adresse wird bereits verwendet.';
                } elseif ($conflictUser !== null && ($existing === null || (int)$conflictUser['id'] !== (int)$existing['id'])) {
                    $error = 'Dieser Benutzername wird bereits verwendet.';
                }
            }

            if ($error === '') {
                $gender = $request->postString('gender');
                if (!in_array($gender, ['', 'm', 'w', 'd'], true)) {
                    $gender = '';
                }
                $birthday = trim($request->postString('birthday'));
                if ($birthday === '' && $request->post('user_bd_year') !== null) {
                    $bdY = $request->postInt('user_bd_year', 0);
                    $bdM = $request->postInt('user_bd_month', 0);
                    $bdD = $request->postInt('user_bd_day', 0);
                    if ($bdY >= 1900 && $bdY <= (int)date('Y') && $bdM >= 1 && $bdM <= 12 && $bdD >= 1 && $bdD <= 31 && checkdate($bdM, $bdD, $bdY)) {
                        $birthday = sprintf('%04d-%02d-%02d', $bdY, $bdM, $bdD);
                    }
                }
                if ($birthday !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday)) {
                    $birthday = '';
                }
                $originSelect = trim($request->postString('origin_select'));
                if ($originSelect !== '' && $request->post('country_code') === null) {
                    $oParts = explode(':', $originSelect, 2);
                    $country = strtoupper((string)preg_replace('/[^A-Za-z]/', '', $oParts[0]));
                    $region = mb_substr(trim($oParts[1] ?? ''), 0, 64);
                } elseif ($request->post('origin_select') !== null && $originSelect === '' && $request->post('country_code') === null) {
                    $country = '';
                    $region = '';
                } else {
                    $country = strtoupper((string)preg_replace('/[^A-Za-z]/', '', $request->postString('country_code')));
                    $region = mb_substr(trim($request->postString('region')), 0, 64);
                }
                $country = substr($country, 0, 3);
                $city = $request->post('city') !== null
                    ? mb_substr(trim($request->postString('city')), 0, 80)
                    : (string)($existing['city'] ?? '');

                $photoVis = $request->postString('photo_visibility', 'users');
                if (!in_array($photoVis, User::PHOTO_VISIBILITIES, true)) {
                    $photoVis = 'users';
                }
                $pmAllow = $request->postString('pm_allow', 'all');
                if (!in_array($pmAllow, ['all', 'friends', 'none'], true)) {
                    $pmAllow = 'all';
                }
                $tz = trim($request->postString('timezone', 'Europe/Berlin'));
                if ($tz === '' || !in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
                    $tz = 'Europe/Berlin';
                }
                $maxSig = max(50, min(2000, $app->config()->getInt('forum_max_sig_len', 600)));

                $isMain = $existing !== null && !empty($existing['is_main_admin']);
                $commonData = [
                    'username' => $username,
                    'nickname' => $nickname,
                    'email' => $email,
                    'role_slug' => $isMain ? 'mainadmin' : ($roleSlug === 'mainadmin' ? 'admin' : $roleSlug),
                    'group_id' => $groupId,
                    'status' => $isMain ? User::STATUS_ACTIVE : $status,
                    'gender' => $gender,
                    'birthday' => $birthday !== '' ? $birthday : null,
                    'country_code' => $country,
                    'region' => $region,
                    'city' => $city,
                    'homepage' => Security::sanitizeUrl($request->postString('homepage'), false),
                    'discord' => mb_substr($request->postString('discord'), 0, 64),
                    'messenger' => mb_substr($request->postString('messenger'), 0, 100),
                    'whatsapp' => mb_substr($request->postString('whatsapp'), 0, 32),
                    'steam_id' => mb_substr($request->postString('steam_id'), 0, 80),
                    'battlenet_id' => mb_substr($request->postString('battlenet_id'), 0, 80),
                    'xbox_id' => mb_substr($request->postString('xbox_id'), 0, 80),
                    'psn_id' => mb_substr($request->postString('psn_id'), 0, 80),
                    'ea_id' => mb_substr($request->postString('ea_id'), 0, 80),
                    'signature' => mb_substr(trim((string)$request->post('signature', '')), 0, $maxSig),
                    'quote' => mb_substr($request->postString('quote'), 0, 255),
                    'bio' => mb_substr(trim((string)$request->post('bio', '')), 0, 2000),
                    'hobbies' => mb_substr(trim((string)$request->post('hobbies', '')), 0, 2000),
                    'photo_visibility' => $photoVis,
                    'pm_allow' => $pmAllow,
                    'pm_locked' => $request->postBool('pm_locked') ? 1 : 0,
                    'is_ghost' => $request->postBool('is_ghost') ? 1 : 0,
                    'ghost_locked' => $request->postBool('ghost_locked') ? 1 : 0,
                    'email_visible' => $request->postBool('email_visible') ? 1 : 0,
                    'newsletter_optin' => $request->postBool('newsletter_optin') ? 1 : 0,
                    'pm_notify_email' => $request->postBool('pm_notify_email') ? 1 : 0,
                    'forum_notify_email' => $request->postBool('forum_notify_email') ? 1 : 0,
                    'pn_sound' => max(0, min(5, $request->postInt('pn_sound', 1))),
                    'show_signatures' => $request->postBool('show_signatures') ? 1 : 0,
                    'show_avatars' => $request->postBool('show_avatars') ? 1 : 0,
                    'profile_gb_enabled' => $request->postBool('profile_gb_enabled') ? 1 : 0,
                    'profile_edit_locked' => $isMain ? 0 : ($request->postBool('profile_edit_locked') ? 1 : 0),
                    'timezone' => $tz,
                    'posts_per_page_pref' => max(0, min(100, $request->postInt('posts_per_page_pref', 0))),
                    'forum_posts_offset' => max(-100000, min(100000, $request->postInt('forum_posts_offset', 0))),
                ];

                if ($existing === null) {
                    $commonData['password_hash'] = Security::hashPassword($password);
                    $targetId = $app->users()->create($commonData);
                    $db->update('users', $commonData, ['id' => $targetId]);
                    $app->auth()->audit($app->auth()->id(), 'acp.user_created', ['target_id' => $targetId, 'username' => $username], $request->clientIp());
                    $savedMsg = 'Benutzer "' . $username . '" wurde erfolgreich angelegt.';
                } else {
                    $targetId = (int)$existing['id'];
                    if ($password !== '') {
                        $commonData['password_hash'] = Security::hashPassword($password);
                    }
                    if ($status === User::STATUS_ACTIVE) {
                        $commonData['activation_token'] = '';
                    }
                    $db->update('users', $commonData, ['id' => $targetId]);
                    $app->auth()->audit($app->auth()->id(), 'acp.user_updated', ['target_id' => $targetId], $request->clientIp());
                    $savedMsg = 'Benutzer "' . $username . '" wurde vollständig aktualisiert.';
                }

                // Medien-Aktionen (Avatar, Profilfoto, Signatur-Bild)
                $fresh = $app->users()->findById($targetId);
                if ($fresh !== null) {
                    $this->handleUserMediaUploads($request, $fresh);
                }

                // Benutzerdefinierte Profilfelder speichern
                try {
                    $rawCustom = $request->post('custom_fields', []);
                    if (is_array($rawCustom)) {
                        $app->profileExtras()->saveValuesForUser($targetId, $rawCustom);
                    }
                } catch (\Throwable $ex) {
                    Session::flash('warning', 'Profilfelder-Hinweis: ' . $ex->getMessage());
                }

                // Plugin-Hook beim Speichern auslösen (0 Core-Patches für Plugins!)
                $app->events()->dispatch('acp.user_edit_saved', $targetId, $request);

                // Optionale E-Mail-Benachrichtigung an den Benutzer
                if ($request->postBool('notify_user_email')) {
                    $siteName = $app->config()->getString('site_name', 'MyNextCMS');
                    $customNote = trim($request->postString('notify_message'));
                    $mailBody = "Hallo {$username},\n\n"
                        . "dein Benutzerkonto bei {$siteName} wurde durch die Administration aktualisiert.\n";
                    if ($customNote !== '') {
                        $mailBody .= "\nHinweis der Administration:\n{$customNote}\n";
                    }
                    $mailBody .= "\nViele Grüße\nDein {$siteName}-Team";
                    if ($app->mailer()->send($email, "Hinweis zu deinem Konto – {$siteName}", $mailBody, false)) {
                        $savedMsg .= ' Benachrichtigungs-E-Mail wurde versendet.';
                    } else {
                        Session::flash('warning', 'E-Mail-Benachrichtigung konnte nicht gesendet werden: ' . $app->mailer()->lastError());
                    }
                }

                Session::flash('success', $savedMsg);
                return Response::redirect('index.php?route=user-edit&id=' . $targetId);
            }
        }

        $customFields = $existing !== null
            ? $app->profileExtras()->getValuesForUser((int)$existing['id'], false)
            : $app->profileExtras()->listFields(false);

        // Plugin-Hook acp.user_edit_extra: Plugins können zusätzliche Formularfelder anhängen
        $pluginExtraHtml = (string)$app->events()->filter('acp.user_edit_extra', '', $existing);

        $rawForumPosts = $existing !== null ? $app->forum()->countRawUserPosts((int)$existing['id']) : 0;
        $effectiveForumPosts = $existing !== null ? $app->forum()->countUserPosts((int)$existing['id']) : 0;

        return $this->admin->render('users/edit', [
            'pageTitle' => $existing !== null ? 'Benutzer bearbeiten: ' . (string)$existing['username'] : 'Neuen Benutzer anlegen',
            'editUser' => $existing,
            'roles' => $app->roles()->all(),
            'groups' => $app->groups()->all(),
            'countries' => User::COUNTRIES,
            'regions' => User::REGIONS,
            'galleryAvatars' => User::galleryAvatars(),
            'customFields' => $customFields,
            'pluginExtraHtml' => $pluginExtraHtml,
            'rawForumPosts' => $rawForumPosts,
            'effectiveForumPosts' => $effectiveForumPosts,
            'canDeleteSelf' => $existing !== null && empty($existing['is_main_admin']) && (int)$existing['id'] !== $app->auth()->id(),
            'error' => $error,
        ]);
    }

    /**
     * Benutzeravatare verwalten (route=user-avatars).
     */
    public function avatars(Request $request): Response
    {
        return $this->manageUserMedia($request, 'avatar');
    }

    /**
     * Benutzerfotos verwalten (route=user-photos).
     */
    public function photos(Request $request): Response
    {
        return $this->manageUserMedia($request, 'photo');
    }

    private function manageUserMedia(Request $request, string $kind): Response
    {
        $app = $this->admin->app();
        $db = $app->db();
        $isAvatar = $kind === 'avatar';
        $route = $isAvatar ? 'user-avatars' : 'user-photos';

        $loadGalleryMeta = static function () use ($app): array {
            $raw = $app->config()->get('avatar_gallery_meta', []);
            if (is_string($raw) && $raw !== '') {
                $dec = json_decode($raw, true);
                $raw = is_array($dec) ? $dec : [];
            }
            if (!is_array($raw)) {
                return [];
            }
            $out = [];
            foreach ($raw as $entry) {
                if (is_array($entry) && !empty($entry['path'])) {
                    $out[] = [
                        'path' => (string)$entry['path'],
                        'min_role' => (string)($entry['min_role'] ?? 'user'),
                        'label' => (string)($entry['label'] ?? basename((string)$entry['path'])),
                    ];
                }
            }
            return $out;
        };

        if ($request->isPost()) {
            $action = $request->postString('media_action');
            $returnView = $request->postString('return_view', 'all');
            $redir = 'index.php?route=' . $route . ($isAvatar && $returnView !== '' && $returnView !== 'all' ? '&view=' . urlencode($returnView) : '');

            if ($action === 'bulk_delete') {
                $delUsers = $request->post('del_users', []);
                $delGallery = $request->post('del_gallery', []);
                $removedCount = 0;
                $col = $isAvatar ? 'avatar_path' : 'photo_path';

                if (is_array($delUsers)) {
                    foreach ($delUsers as $rawUid) {
                        $uid = (int)$rawUid;
                        $target = $uid > 0 ? $app->users()->findById($uid) : null;
                        if ($target !== null && (string)$target[$col] !== '') {
                            if (str_starts_with((string)$target[$col], 'uploads/')) {
                                $app->uploader()->deleteRelative((string)$target[$col]);
                            }
                            $app->users()->updateMedia($uid, $isAvatar ? '' : null, $isAvatar ? null : '', null);
                            $app->auth()->audit($app->auth()->id(), 'acp.user_' . $kind . '_removed', ['target_id' => $uid], $request->clientIp());
                            $removedCount++;
                        }
                    }
                }

                if ($isAvatar && is_array($delGallery) && $delGallery !== []) {
                    $toRemove = array_fill_keys(array_map('strval', $delGallery), true);
                    $meta = $loadGalleryMeta();
                    $kept = [];
                    foreach ($meta as $entry) {
                        $p = (string)$entry['path'];
                        if (isset($toRemove[$p])) {
                            if (str_starts_with($p, 'uploads/')) {
                                $app->uploader()->deleteRelative($p);
                            }
                            $removedCount++;
                        } else {
                            $kept[] = $entry;
                        }
                    }
                    $app->config()->save($db, 'avatar_gallery_meta', $kept, 'avatars');
                }

                if ($removedCount > 0) {
                    $singular = $isAvatar ? '1 Avatar wurde entfernt.' : '1 Benutzerfoto wurde entfernt.';
                    $plural = $isAvatar ? "{$removedCount} Avatare wurden entfernt." : "{$removedCount} Benutzerfotos wurden entfernt.";
                    Session::flash('success', $removedCount === 1 ? $singular : $plural);
                } else {
                    Session::flash('warning', $isAvatar
                        ? 'Bitte markieren Sie mindestens ein Avatar zum Löschen (System-Vorlagen in assets/avatars/ bleiben geschützt).'
                        : 'Bitte markieren Sie mindestens ein Benutzerfoto zum Löschen.');
                }
                return Response::redirect($redir);
            }

            $uid = $request->postInt('user_id', 0);
            $target = $uid > 0 ? $app->users()->findById($uid) : null;

            if ($action === 'upload') {
                $file = $request->file('media_file');
                if ($file !== null && (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $maxKb = $isAvatar
                        ? max(64, min(4096, $app->config()->getInt('avatar_max_kb', 512)))
                        : max(128, min(8192, $app->config()->getInt('photo_max_kb', 2048)));
                    $maxPx = $isAvatar
                        ? max(64, min(1024, $app->config()->getInt('avatar_max_px', 256)))
                        : max(200, min(2400, $app->config()->getInt('photo_max_px', 1200)));

                    if ($target !== null) {
                        $col = $isAvatar ? 'avatar_path' : 'photo_path';
                        $res = $app->uploader()->uploadImage($file, $isAvatar ? 'avatars' : 'photos', $maxKb * 1024, $maxPx, $maxPx, ($isAvatar ? 'av_' : 'ph_') . $uid);
                        if (!empty($res['ok']) && !empty($res['relative_path'])) {
                            if ((string)$target[$col] !== '' && str_starts_with((string)$target[$col], 'uploads/')) {
                                $app->uploader()->deleteRelative((string)$target[$col]);
                            }
                            $app->users()->updateMedia($uid, $isAvatar ? (string)$res['relative_path'] : null, $isAvatar ? null : (string)$res['relative_path'], null);
                            Session::flash('success', ($isAvatar ? 'Avatar' : 'Benutzerfoto') . ' für "' . (string)$target['username'] . '" wurde gespeichert.');
                        } else {
                            Session::flash('danger', (string)($res['error'] ?? 'Upload fehlgeschlagen.'));
                        }
                    } elseif ($isAvatar) {
                        $minRole = $request->postString('min_role', 'user');
                        if (!in_array($minRole, ['user', 'junior', 'member', 'vip', 'mod', 'supermod', 'admin'], true)) {
                            $minRole = 'user';
                        }
                        $res = $app->uploader()->uploadImage($file, 'avatars', $maxKb * 1024, $maxPx, $maxPx, 'gal_' . $minRole);
                        if (!empty($res['ok']) && !empty($res['relative_path'])) {
                            $meta = $loadGalleryMeta();
                            $meta[] = [
                                'path' => (string)$res['relative_path'],
                                'min_role' => $minRole,
                                'label' => basename((string)($file['name'] ?? 'Avatar')),
                            ];
                            $app->config()->save($db, 'avatar_gallery_meta', $meta, 'avatars');
                            Session::flash('success', 'Neues Galerie-Avatar wurde hochgeladen.');
                            return Response::redirect('index.php?route=user-avatars&view=role_' . $minRole);
                        } else {
                            Session::flash('danger', (string)($res['error'] ?? 'Upload fehlgeschlagen.'));
                        }
                    }
                } else {
                    Session::flash('danger', 'Bitte eine gültige Bilddatei auswählen.');
                }
            } elseif ($action === 'remove' && $target !== null) {
                $col = $isAvatar ? 'avatar_path' : 'photo_path';
                if ((string)$target[$col] !== '' && str_starts_with((string)$target[$col], 'uploads/')) {
                    $app->uploader()->deleteRelative((string)$target[$col]);
                }
                $app->users()->updateMedia($uid, $isAvatar ? '' : null, $isAvatar ? null : '', null);
                $app->auth()->audit($app->auth()->id(), 'acp.user_' . $kind . '_removed', ['target_id' => $uid], $request->clientIp());
                Session::flash('success', ($isAvatar ? 'Avatar' : 'Benutzerfoto') . ' von "' . (string)$target['username'] . '" wurde entfernt.');
            }
            return Response::redirect($redir);
        }

        $col = $isAvatar ? 'avatar_path' : 'photo_path';
        $u = $db->table('users');
        $items = $db->fetchAll(
            "SELECT id, username, role_slug, is_main_admin, avatar_path, photo_path, photo_visibility
             FROM {$u} WHERE {$col} != '' ORDER BY username ASC LIMIT 200"
        );
        $allUsers = $db->fetchAll("SELECT id, username FROM {$u} ORDER BY username ASC LIMIT 300");

        $avatarView = $request->getString('view', 'all');
        $validViews = ['all', 'custom', 'role_user', 'role_junior', 'role_member', 'role_vip', 'role_mod', 'role_supermod', 'role_admin', 'upload'];
        if (!in_array($avatarView, $validViews, true)) {
            $avatarView = 'all';
        }

        return $this->admin->render('users/media_list', [
            'pageTitle' => $isAvatar ? 'Benutzer: Benutzeravatare' : 'Benutzer: Benutzerfotos',
            'kind' => $kind,
            'route' => $route,
            'avatarView' => $avatarView,
            'items' => $items,
            'allUsers' => $allUsers,
            'galleryAvatars' => $isAvatar ? User::galleryAvatars() : [],
            'customGalleryAvatars' => $isAvatar ? $loadGalleryMeta() : [],
            'roles' => $app->roles()->all(),
        ]);
    }

    /**
     * Signatur-Bilder & Benutzersignaturen verwalten (route=user-signatures).
     */
    public function signatures(Request $request): Response
    {
        $app = $this->admin->app();
        $db = $app->db();

        if ($request->isPost()) {
            $action = $request->postString('sig_action');
            $uid = $request->postInt('user_id', 0);
            $target = $app->users()->findById($uid);

            if ($target !== null) {
                if ($action === 'upload_sig_image') {
                    $file = $request->file('sig_image');
                    if ($file !== null && (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                        $res = $app->uploader()->uploadImage($file, 'signatures', 1024 * 1024, 600, 180, 'sig_' . $uid);
                        if (!empty($res['ok']) && !empty($res['relative_path'])) {
                            if ((string)($target['sig_image_path'] ?? '') !== '' && str_starts_with((string)$target['sig_image_path'], 'uploads/')) {
                                $app->uploader()->deleteRelative((string)$target['sig_image_path']);
                            }
                            $app->users()->updateMedia($uid, null, null, (string)$res['relative_path']);
                            $app->auth()->audit($app->auth()->id(), 'acp.user_sig_image_uploaded', ['target_id' => $uid], $request->clientIp());
                            Session::flash('success', 'Signatur-Bild für "' . (string)$target['username'] . '" wurde gespeichert.');
                        } else {
                            Session::flash('danger', 'Upload fehlgeschlagen: ' . (string)($res['error'] ?? 'Ungültiges Bild.'));
                        }
                    } else {
                        Session::flash('danger', 'Bitte eine gültige Bilddatei (JPG/PNG/WebP/GIF) auswählen.');
                    }
                } elseif ($action === 'remove_sig_image') {
                    if ((string)($target['sig_image_path'] ?? '') !== '' && str_starts_with((string)$target['sig_image_path'], 'uploads/')) {
                        $app->uploader()->deleteRelative((string)$target['sig_image_path']);
                    }
                    $app->users()->updateMedia($uid, null, null, '');
                    $app->auth()->audit($app->auth()->id(), 'acp.user_sig_image_removed', ['target_id' => $uid], $request->clientIp());
                    Session::flash('success', 'Signatur-Bild von "' . (string)$target['username'] . '" wurde entfernt.');
                } elseif ($action === 'clear_sig_text') {
                    $db->update('users', ['signature' => ''], ['id' => $uid]);
                    $app->auth()->audit($app->auth()->id(), 'acp.user_sig_cleared', ['target_id' => $uid], $request->clientIp());
                    Session::flash('success', 'Signatur-Text von "' . (string)$target['username'] . '" wurde geleert.');
                }
            }
            return Response::redirect('index.php?route=user-signatures');
        }

        $u = $db->table('users');
        $withSigImages = $db->fetchAll(
            "SELECT id, username, nickname, role_slug, is_main_admin, signature, sig_image_path
             FROM {$u}
             WHERE sig_image_path != ''
             ORDER BY username ASC LIMIT 200"
        );
        foreach ($withSigImages as &$row) {
            $rel = ltrim(str_replace('\\', '/', (string)($row['sig_image_path'] ?? '')), '/');
            $abs = MNC_ROOT . '/' . $rel;
            $bytes = ($rel !== '' && !str_contains($rel, '..') && is_file($abs)) ? (int)@filesize($abs) : 0;
            $row['file_size_kb'] = $bytes > 0 ? round($bytes / 1024, 1) : 0.0;
        }
        unset($row);

        return $this->admin->render('users/signatures', [
            'pageTitle' => 'Benutzer Signatur-Bilder',
            'items' => $withSigImages,
        ]);
    }

    /**
     * Rollen & dynamische Statusfarben verwalten.
     */
    public function roles(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('role_action');

            try {
                if ($action === 'update_all') {
                    $labels = $request->post('labels', []);
                    $colors = $request->post('colors', []);
                    if (is_array($labels) && is_array($colors)) {
                        foreach ($app->roles()->all() as $slug => $role) {
                            $newLabel = isset($labels[$slug]) ? trim((string)$labels[$slug]) : $role['label'];
                            $newColor = isset($colors[$slug]) ? (string)$colors[$slug] : $role['color_hex'];
                            if ($newLabel !== '') {
                                $app->roles()->updateRole($slug, $newLabel, $newColor);
                            }
                        }
                    }
                    $app->auth()->audit($app->auth()->id(), 'acp.roles_updated', [], $request->clientIp());
                    Session::flash('success', 'Rollenbezeichnungen und Statusfarben wurden aktualisiert.');
                } elseif ($action === 'create_custom') {
                    $app->roles()->createCustomRole(
                        $request->postString('slug'),
                        $request->postString('label'),
                        $request->postInt('level', 35),
                        $request->postString('color_hex', '147a42')
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.role_created', ['slug' => $request->postString('slug')], $request->clientIp());
                    Session::flash('success', 'Benutzerdefinierte Rolle wurde erstellt.');
                } elseif ($action === 'delete_custom') {
                    $slug = $request->postString('slug');
                    if ($app->roles()->deleteCustomRole($slug)) {
                        $app->auth()->audit($app->auth()->id(), 'acp.role_deleted', ['slug' => $slug], $request->clientIp());
                        Session::flash('success', 'Rolle "' . $slug . '" wurde entfernt.');
                    } else {
                        Session::flash('danger', 'Systemrollen können nicht gelöscht werden.');
                    }
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }

            return Response::redirect('index.php?route=roles');
        }

        return $this->admin->render('users/roles', [
            'pageTitle' => $app->translator()->get('acp.roles_title'),
            'roles' => $app->roles()->all(),
        ]);
    }

    /**
     * Benutzergruppen, RBAC-Rechtematrix & Gruppen-Mitgliederverwaltung.
     */
    public function groups(Request $request): Response
    {
        $app = $this->admin->app();
        $db = $app->db();
        $editId = $request->getInt('edit', 0);
        $tab = $request->getString('tab');
        $membersGroupId = $request->getInt('members', 0);

        if ($request->isPost()) {
            $action = $request->postString('group_action');

            try {
                if ($action === 'save_group') {
                    $gid = $request->postInt('group_id', 0);
                    if ($gid > 0 && $request->postBool('delete_confirm')) {
                        if ($app->groups()->delete($gid)) {
                            $app->auth()->audit($app->auth()->id(), 'acp.group_deleted', ['group_id' => $gid], $request->clientIp());
                            Session::flash('success', 'Benutzergruppe wurde entfernt.');
                        } else {
                            Session::flash('danger', 'Systemgruppen können nicht gelöscht werden.');
                        }
                        return Response::redirect('index.php?route=groups');
                    }
                    $name = $request->postString('name');
                    $desc = $request->postString('description');
                    $rawPerms = $request->post('permissions', []);
                    $perms = is_array($rawPerms) ? array_values(array_map('strval', $rawPerms)) : [];

                    if ($gid > 0) {
                        $app->groups()->update($gid, $name, $desc, $perms);
                        $app->auth()->audit($app->auth()->id(), 'acp.group_updated', ['group_id' => $gid], $request->clientIp());
                        Session::flash('success', 'Benutzergruppe "' . $name . '" wurde aktualisiert.');
                    } else {
                        $newId = $app->groups()->create($name, $desc, $perms, false);
                        $app->auth()->audit($app->auth()->id(), 'acp.group_created', ['group_id' => $newId], $request->clientIp());
                        Session::flash('success', 'Benutzergruppe "' . $name . '" wurde erstellt.');
                    }
                } elseif ($action === 'delete_group') {
                    $gid = $request->postInt('group_id', 0);
                    if ($app->groups()->delete($gid)) {
                        $app->auth()->audit($app->auth()->id(), 'acp.group_deleted', ['group_id' => $gid], $request->clientIp());
                        Session::flash('success', 'Benutzergruppe wurde entfernt.');
                    } else {
                        Session::flash('danger', 'Systemgruppen können nicht gelöscht werden.');
                    }
                } elseif ($action === 'add_member') {
                    $gid = $request->postInt('group_id', 0);
                    $uid = $request->postInt('user_id', 0);
                    if ($app->groups()->findById($gid) !== null && $app->users()->findById($uid) !== null) {
                        $db->update('users', ['group_id' => $gid], ['id' => $uid]);
                        $app->auth()->audit($app->auth()->id(), 'acp.group_member_added', ['group_id' => $gid, 'user_id' => $uid], $request->clientIp());
                        Session::flash('success', 'Benutzer wurde der Gruppe zugewiesen.');
                    }
                    return Response::redirect($request->postString('return_to') === 'members' ? ('index.php?route=groups&members=' . $gid) : 'index.php?route=groups');
                } elseif ($action === 'remove_member') {
                    $gid = $request->postInt('group_id', 0);
                    $rawIds = $request->post('user_ids', []);
                    $ids = is_array($rawIds) ? array_values(array_filter(array_map('intval', $rawIds), static fn(int $v): bool => $v > 0)) : [];
                    $singleUid = $request->postInt('user_id', 0);
                    if ($singleUid > 0 && !in_array($singleUid, $ids, true)) {
                        $ids[] = $singleUid;
                    }
                    if ($ids === []) {
                        Session::flash('warning', 'Bitte wählen Sie mindestens einen Benutzer aus der Liste aus.');
                    } else {
                        foreach ($ids as $uid) {
                            $db->update('users', ['group_id' => 0], ['id' => $uid, 'group_id' => $gid]);
                            $app->auth()->audit($app->auth()->id(), 'acp.group_member_removed', ['group_id' => $gid, 'user_id' => $uid], $request->clientIp());
                        }
                        Session::flash('success', count($ids) === 1 ? 'Benutzer wurde aus der Gruppe entfernt.' : (count($ids) . ' Benutzer wurden aus der Gruppe entfernt.'));
                    }
                    return Response::redirect($request->postString('return_to') === 'members' ? ('index.php?route=groups&members=' . $gid) : 'index.php?route=groups');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }

            return Response::redirect('index.php?route=groups');
        }

        $allGroups = $app->groups()->all();
        $allUsers = $db->fetchAll('SELECT id, username, group_id FROM ' . $db->table('users') . ' ORDER BY username ASC LIMIT 500');
        $membersByGroup = [];
        foreach ($allUsers as $u) {
            $ugid = (int)($u['group_id'] ?? 0);
            if ($ugid > 0) {
                $membersByGroup[$ugid][] = $u;
            }
        }

        $editGroup = $editId > 0 ? $app->groups()->findById($editId) : null;
        $mode = ($editGroup !== null || $tab === 'new') ? 'form' : 'list';
        $membersGroup = $membersGroupId > 0 ? $app->groups()->findById($membersGroupId) : null;
        $groupMembers = $membersGroup !== null ? $app->groups()->members($membersGroupId) : [];
        $assignableUsers = $membersGroup !== null
            ? array_values(array_filter($allUsers, static fn(array $u): bool => (int)$u['group_id'] !== $membersGroupId))
            : [];

        return $this->admin->render('users/groups', [
            'pageTitle' => $app->translator()->get('acp.groups_title'),
            'mode' => $mode,
            'groups' => $allGroups,
            'memberCounts' => $app->groups()->memberCounts(),
            'membersByGroup' => $membersByGroup,
            'allUsers' => $allUsers,
            'editGroup' => $editGroup,
            'membersGroup' => $membersGroup,
            'groupMembers' => $groupMembers,
            'assignableUsers' => $assignableUsers,
            'permissionCatalog' => $app->permissions()->catalog(),
        ]);
    }

    /**
     * Benutzerdefinierte Profilfelder verwalten (Text, URL, Textbereich, Auswahl, Checkbox).
     */
    public function profileFields(Request $request): Response
    {
        $app = $this->admin->app();
        $editId = $request->getInt('edit', 0);

        if ($request->isPost()) {
            $action = $request->postString('pf_action');
            try {
                if ($action === 'save_field') {
                    $id = $request->postInt('field_id', 0);
                    $label = $request->postString('label');
                    $type = $request->postString('field_type', 'text');
                    $optsRaw = $request->postString('options_text');
                    $opts = array_values(array_filter(
                        array_map('trim', preg_split('/\R+/', $optsRaw) ?: []),
                        static fn(string $v): bool => $v !== ''
                    ));
                    $required = $request->postBool('is_required');
                    $public = $request->postBool('is_public');
                    $sorting = $request->postInt('sorting', 0);

                    if ($id > 0) {
                        $app->profileExtras()->updateField($id, $label, $type, $opts, $required, $public, $sorting);
                        $app->auth()->audit($app->auth()->id(), 'acp.profile_field_updated', ['id' => $id], $request->clientIp());
                        Session::flash('success', 'Profilfeld "' . $label . '" wurde aktualisiert.');
                    } else {
                        $newId = $app->profileExtras()->createField($label, $type, $opts, $required, $public, $sorting, $request->postString('field_key'));
                        $app->auth()->audit($app->auth()->id(), 'acp.profile_field_created', ['id' => $newId], $request->clientIp());
                        Session::flash('success', 'Profilfeld "' . $label . '" wurde angelegt.');
                    }
                } elseif ($action === 'delete_field') {
                    $id = $request->postInt('field_id', 0);
                    if ($app->profileExtras()->deleteField($id)) {
                        $app->auth()->audit($app->auth()->id(), 'acp.profile_field_deleted', ['id' => $id], $request->clientIp());
                        Session::flash('success', 'Profilfeld wurde gelöscht.');
                    }
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }

            return Response::redirect('index.php?route=profile-fields');
        }

        return $this->admin->render('users/profile_fields', [
            'pageTitle' => 'Benutzerdefinierte Profilfelder',
            'fields' => $app->profileExtras()->listFields(false),
            'editField' => $editId > 0 ? $app->profileExtras()->findField($editId) : null,
        ]);
    }

    /**
     * 1:1 ACP Benutzer DB Säubern (users-cleanup):
     * 3x3 Schnellauswahl-Kacheln, 2x2 Filterleiste, E-Mail-Listen-Löschung,
     * Userabgleich (verwaiste Tabellen-IDs prüfen & bereinigen) sowie paginierte
     * User-Tabelle mit Hauptadmin-/Selbstschutz.
     */
    public function cleanup(Request $request): Response
    {
        $app = $this->admin->app();
        $db = $app->db();
        $selfId = $app->auth()->id();

        $allowedModes = [
            'all',
            'never_login',
            'pending',
            'banned',
            'inactive',
            'zero_posts',
            'email_list',
            'mail_config',
            'last_active_before',
            'reg_before',
            'search',
            'role',
        ];
        $mode = $request->isPost()
            ? $request->postString('mode', $request->getString('mode', 'all'))
            : $request->getString('mode', 'all');
        if (!in_array($mode, $allowedModes, true)) {
            $mode = 'all';
        }

        $rawDays = $request->isPost()
            ? $request->postString('days', $request->getString('days', ''))
            : $request->getString('days', '');
        $hasExplicitDays = $rawDays !== '' && is_numeric($rawDays);
        $days = max(1, min(3650, $hasExplicitDays ? (int)$rawDays : 90));

        $dateFilter = trim($request->isPost()
            ? $request->postString('date', $request->getString('date', ''))
            : $request->getString('date', ''));
        if ($dateFilter !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
            $dateFilter = '';
        }

        $searchQ = trim($request->isPost()
            ? $request->postString('q', $request->getString('q', ''))
            : $request->getString('q', ''));
        $roleFilter = trim($request->isPost()
            ? $request->postString('role_filter', $request->getString('role_filter', ''))
            : $request->getString('role_filter', ''));
        $sort = $request->isPost()
            ? $request->postString('sort', $request->getString('sort', 'id'))
            : $request->getString('sort', 'id');
        if (!in_array($sort, ['id', 'nickname', 'created_at', 'last_login_at', 'last_activity_at', 'posts'], true)) {
            $sort = 'id';
        }
        $dir = strtolower($request->isPost()
            ? $request->postString('dir', $request->getString('dir', 'asc'))
            : $request->getString('dir', 'asc'));
        $dir = $dir === 'desc' ? 'desc' : 'asc';
        $page = max(1, $request->getInt('page', 1));
        $perPage = 30;

        $defaultMailBody = "Hallo {USERNAME},\n\ndein Benutzeraccount war längere Zeit nicht mehr aktiv.\nBitte logge dich zeitnah ein, falls du deinen Account behalten möchtest.";
        $mailSender = $app->config()->getString('cleanup_mail_sender', $app->config()->getString('site_name', 'MyNextCMS'));
        $mailSubject = $app->config()->getString('cleanup_mail_subject', 'Inaktiver Benutzeraccount');
        $mailBody = $app->config()->getString('cleanup_mail_body', $defaultMailBody);

        /** @var list<array{table: string, column: string, label: string}> $orphanPresets */
        $orphanPresets = [
            ['table' => 'user_field_values', 'column' => 'user_id', 'label' => 'User Profilfelder'],
            ['table' => 'forum_thanks', 'column' => 'user_id', 'label' => 'Bedankomat Danke Einträge'],
            ['table' => 'forum_favorites', 'column' => 'user_id', 'label' => 'Forum Favoriten / Abos'],
            ['table' => 'forum_reads', 'column' => 'user_id', 'label' => 'Forum Gelesen-Markierungen'],
            ['table' => 'user_friends', 'column' => 'user_id', 'label' => 'Freundschafts-Einträge'],
            ['table' => 'profile_guestbook', 'column' => 'profile_user_id', 'label' => 'Profil-Gästebuch Einträge'],
        ];

        $orphanResult = null;
        $customTableInput = '';
        $customFieldInput = '';

        if ($request->isPost()) {
            $action = $request->postString('cleanup_action');

            // 1a. Info-Mail Konfiguration speichern
            if ($action === 'save_mail_config') {
                $newSender = mb_substr(trim($request->postString('mail_sender')), 0, 120);
                $newSubject = mb_substr(trim($request->postString('mail_subject')), 0, 200);
                $newBody = trim($request->postString('mail_body'));

                if ($newSender === '') {
                    $newSender = $app->config()->getString('site_name', 'MyNextCMS');
                }
                if ($newSubject === '') {
                    $newSubject = 'Inaktiver Benutzeraccount';
                }
                if ($newBody === '') {
                    $newBody = $defaultMailBody;
                }

                $app->config()->save($db, 'cleanup_mail_sender', $newSender, 'users');
                $app->config()->save($db, 'cleanup_mail_subject', $newSubject, 'users');
                $app->config()->save($db, 'cleanup_mail_body', $newBody, 'users');
                $app->auth()->audit($selfId, 'acp.users_cleanup_mail_config', ['sender' => $newSender, 'subject' => $newSubject], $request->clientIp());
                Session::flash('success', 'Info-Mail Konfiguration wurde gespeichert.');
                return Response::redirect('index.php?route=users-cleanup&mode=mail_config');
            }

            // 1b. Info-Mail an ausgewählte Benutzer senden
            if ($action === 'send_info_mail') {
                $rawIds = $request->post('user_ids', []);
                $ids = is_array($rawIds) ? array_values(array_unique(array_filter(array_map('intval', $rawIds), static fn(int $v): bool => $v > 0))) : [];
                $sent = 0;
                $failed = 0;

                foreach ($ids as $uid) {
                    $target = $app->users()->findById($uid);
                    if ($target === null) {
                        continue;
                    }
                    $email = trim((string)($target['email'] ?? ''));
                    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                        $failed++;
                        continue;
                    }
                    $uName = trim((string)($target['nickname'] ?? '')) !== ''
                        ? (string)$target['nickname']
                        : (string)$target['username'];
                    $personalSubject = str_replace('{USERNAME}', $uName, $mailSubject);
                    $personalBody = str_replace('{USERNAME}', $uName, $mailBody);
                    if ($app->mailer()->send($email, $personalSubject, $personalBody, false, null, $mailSender)) {
                        $sent++;
                    } else {
                        $failed++;
                    }
                }

                $app->auth()->audit($selfId, 'acp.users_cleanup_mail_sent', ['sent' => $sent, 'failed' => $failed], $request->clientIp());
                $msg = sprintf('Info-Mail wurde an %d Benutzer gesendet.', $sent);
                if ($failed > 0) {
                    $msg .= sprintf(' (%d fehlgeschlagen)', $failed);
                }
                Session::flash($sent > 0 ? 'success' : 'warning', $msg);
                return Response::redirect($this->buildCleanupUrl($mode, $hasExplicitDays ? $days : null, $dateFilter, $searchQ, $roleFilter, $sort, $dir));
            }

            // 1c. Ausgewählte Konten aus der Tabelle dauerhaft löschen
            if ($action === 'delete_selected') {
                $rawIds = $request->post('user_ids', []);
                $ids = is_array($rawIds) ? array_values(array_unique(array_filter(array_map('intval', $rawIds), static fn(int $v): bool => $v > 0))) : [];
                $deleted = 0;

                foreach ($ids as $uid) {
                    if ($uid === $selfId) {
                        continue;
                    }
                    $target = $app->users()->findById($uid);
                    if ($target === null || !empty($target['is_main_admin']) || (string)$target['role_slug'] === 'mainadmin') {
                        continue;
                    }
                    $this->purgeUserAccount($uid);
                    $deleted++;
                }

                $app->auth()->audit($selfId, 'acp.users_cleanup', ['mode' => $mode, 'days' => $days, 'deleted' => $deleted], $request->clientIp());
                Session::flash('success', sprintf('%d Benutzerkonto(en) wurden dauerhaft bereinigt.', $deleted));
                return Response::redirect($this->buildCleanupUrl($mode, $hasExplicitDays ? $days : null, $dateFilter, $searchQ, $roleFilter));
            }

            // 2. Benutzer anhand einer E-Mail-Liste löschen
            if ($action === 'delete_by_emails') {
                $rawEmails = $request->postString('email_list');
                $parts = preg_split('/[\r\n,;]+/', $rawEmails) ?: [];
                $emails = [];
                foreach ($parts as $p) {
                    $addr = strtolower(trim($p));
                    if ($addr !== '' && filter_var($addr, FILTER_VALIDATE_EMAIL) !== false) {
                        $emails[$addr] = $addr;
                    }
                }

                $deleted = 0;
                $protected = 0;
                $notFound = 0;
                $uTbl = $db->table('users');

                foreach ($emails as $addr) {
                    $target = $db->fetchOne("SELECT id, is_main_admin, role_slug FROM {$uTbl} WHERE LOWER(email) = ? LIMIT 1", [$addr]);
                    if ($target === null) {
                        $notFound++;
                        continue;
                    }
                    $uid = (int)$target['id'];
                    if ($uid === $selfId || !empty($target['is_main_admin']) || (string)$target['role_slug'] === 'mainadmin') {
                        $protected++;
                        continue;
                    }
                    $this->purgeUserAccount($uid);
                    $deleted++;
                }

                $app->auth()->audit($selfId, 'acp.users_cleanup_emails', ['deleted' => $deleted, 'protected' => $protected, 'not_found' => $notFound], $request->clientIp());
                $msg = sprintf('%d Benutzerkonto(en) anhand der E-Mail-Liste dauerhaft gelöscht.', $deleted);
                if ($protected > 0) {
                    $msg .= sprintf(' (%d geschützte Konten übersprungen)', $protected);
                }
                if ($notFound > 0) {
                    $msg .= sprintf(' (%d Adressen nicht gefunden)', $notFound);
                }
                Session::flash($deleted > 0 ? 'success' : 'warning', $msg);
                return Response::redirect('index.php?route=users-cleanup&mode=email_list');
            }

            // 3. Userabgleich: Verwaiste User-IDs in einer Tabelle prüfen oder bereinigen
            if ($action === 'check_orphan' || $action === 'purge_orphan') {
                $tblName = trim($request->postString('orphan_table'));
                $colName = trim($request->postString('orphan_column'));
                $customTableInput = $tblName;
                $customFieldInput = $colName;

                if ($tblName !== '' && str_starts_with($tblName, $db->prefix())) {
                    $tblName = substr($tblName, strlen($db->prefix()));
                }

                try {
                    $cleanTable = Database::validateIdentifier($tblName, false);
                    $cleanCol = Database::validateIdentifier($colName, false);
                    if ($cleanTable === 'users') {
                        throw new \InvalidArgumentException('Die Benutzertabelle selbst kann nicht gegen sich selbst abgeglichen werden.');
                    }
                    if (!$this->orphanTableHasColumn($cleanTable, $cleanCol)) {
                        $orphanResult = [
                            'ok' => false,
                            'table' => $cleanTable,
                            'column' => $cleanCol,
                            'count' => 0,
                            'purged' => 0,
                            'error' => sprintf('Tabelle „%s%s“ oder Spalte „%s“ existiert in der Datenbank nicht.', $db->prefix(), $cleanTable, $cleanCol),
                        ];
                    } elseif ($action === 'purge_orphan') {
                        $purged = $this->purgeOrphanRows($cleanTable, $cleanCol);
                        $app->auth()->audit($selfId, 'acp.users_cleanup_orphan', ['table' => $cleanTable, 'column' => $cleanCol, 'purged' => $purged], $request->clientIp());
                        Session::flash('success', sprintf('Userabgleich: %d verwaiste(r) Eintrag/Einträge aus „%s%s.%s“ bereinigt.', $purged, $db->prefix(), $cleanTable, $cleanCol));
                        return Response::redirect($this->buildCleanupUrl($mode, $hasExplicitDays ? $days : null, $dateFilter, $searchQ, $roleFilter));
                    } else {
                        $count = $this->countOrphanRows($cleanTable, $cleanCol);
                        $orphanResult = [
                            'ok' => true,
                            'table' => $cleanTable,
                            'column' => $cleanCol,
                            'count' => $count,
                            'purged' => 0,
                            'error' => '',
                        ];
                    }
                } catch (\Throwable $ex) {
                    $orphanResult = [
                        'ok' => false,
                        'table' => $tblName,
                        'column' => $colName,
                        'count' => 0,
                        'purged' => 0,
                        'error' => $ex->getMessage(),
                    ];
                }
            }
        }

        // Filter-Abfrage für die Benutzer-Tabelle aufbauen
        $u = $db->table('users');
        $fp = $db->table('forum_posts');
        $where = [];
        $params = [];
        $modeLabel = 'Alle Benutzer';

        if ($mode === 'never_login') {
            $where[] = 'u.last_login_at = 0';
            $modeLabel = 'Noch nie eingeloggt';
        } elseif ($mode === 'pending') {
            $where[] = 'u.status = 0';
            if ($hasExplicitDays) {
                $where[] = 'u.created_at <= ?';
                $params[] = time() - ($days * 86400);
                $modeLabel = sprintf('Nicht aktivierte Benutzer (älter als %d Tage)', $days);
            } else {
                $modeLabel = 'Nicht aktivierte Benutzer';
            }
        } elseif ($mode === 'banned') {
            $where[] = 'u.status = 2';
            $modeLabel = 'Gesperrte / zum Löschen markierte Benutzer';
        } elseif ($mode === 'inactive') {
            $cutoff = time() - ($days * 86400);
            $where[] = 'u.status = 1';
            $where[] = '((u.last_activity_at > 0 AND u.last_activity_at <= ?) OR (u.last_activity_at = 0 AND u.created_at <= ?))';
            $params[] = $cutoff;
            $params[] = $cutoff;
            $modeLabel = sprintf('Seit %d Tagen inaktive Benutzer', $days);
        } elseif ($mode === 'zero_posts') {
            $where[] = "(COALESCE((SELECT COUNT(*) FROM {$fp} p WHERE p.author_id = u.id), 0) + u.forum_posts_offset) <= 0";
            $modeLabel = 'Nullposter (0 Forenbeiträge)';
        } elseif ($mode === 'last_active_before' && $dateFilter !== '') {
            $ts = strtotime($dateFilter . ' 00:00:00');
            if ($ts !== false) {
                $where[] = '((u.last_activity_at > 0 AND u.last_activity_at < ?) OR (u.last_activity_at = 0 AND u.created_at < ?))';
                $params[] = $ts;
                $params[] = $ts;
                $modeLabel = 'Letzte Aktivität vor ' . date('d.m.Y', $ts);
            }
        } elseif ($mode === 'reg_before' && $dateFilter !== '') {
            $ts = strtotime($dateFilter . ' 00:00:00');
            if ($ts !== false) {
                $where[] = 'u.created_at < ?';
                $params[] = $ts;
                $modeLabel = 'Vor dem ' . date('d.m.Y', $ts) . ' registriert';
            }
        } elseif ($mode === 'search' && $searchQ !== '') {
            if (ctype_digit($searchQ)) {
                $where[] = '(u.id = ? OR u.username LIKE ? OR u.nickname LIKE ? OR u.email LIKE ?)';
                $params[] = (int)$searchQ;
                $like = '%' . $searchQ . '%';
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            } else {
                $where[] = '(u.username LIKE ? OR u.nickname LIKE ? OR u.email LIKE ?)';
                $like = '%' . $searchQ . '%';
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
            $modeLabel = 'Suche: ' . $searchQ;
        } elseif ($mode === 'role' && $roleFilter !== '') {
            $where[] = 'u.role_slug = ?';
            $params[] = $roleFilter;
            $modeLabel = 'Status / Rolle: ' . $roleFilter;
        } elseif ($mode === 'email_list') {
            $modeLabel = 'Löschen nach E-Mail-Liste (alle Benutzer als Übersicht)';
        } elseif ($mode === 'mail_config') {
            $modeLabel = 'Info-Mail Konfiguration';
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int)$db->fetchValue("SELECT COUNT(*) FROM {$u} u{$whereSql}", $params);
        $totalPages = max(1, (int)ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $dirSql = $dir === 'desc' ? 'DESC' : 'ASC';
        $orderExpr = match ($sort) {
            'nickname' => "LOWER(CASE WHEN u.nickname != '' THEN u.nickname ELSE u.username END) {$dirSql}, u.id ASC",
            'created_at' => "u.created_at {$dirSql}, u.id ASC",
            'last_login_at' => "u.last_login_at {$dirSql}, u.id ASC",
            'last_activity_at' => "u.last_activity_at {$dirSql}, u.id ASC",
            'posts' => "(COALESCE((SELECT COUNT(*) FROM {$fp} p WHERE p.author_id = u.id), 0) + u.forum_posts_offset) {$dirSql}, u.id ASC",
            default => "u.id {$dirSql}",
        };

        $candidates = $db->fetchAll(
            "SELECT u.id, u.username, u.nickname, u.email, u.role_slug, u.status, u.is_main_admin,
                    u.created_at, u.last_login_at, u.last_activity_at, u.forum_posts_offset
             FROM {$u} u{$whereSql}
             ORDER BY {$orderExpr}
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        // Forenpost-Zähler für angezeigte Seite laden
        $postCounts = [];
        if ($candidates !== []) {
            $uids = array_map(static fn(array $r): int => (int)$r['id'], $candidates);
            $ph = Database::placeholders(count($uids));
            $rows = $db->fetchAll(
                "SELECT author_id, COUNT(*) AS cnt FROM {$fp} WHERE author_id IN ({$ph}) GROUP BY author_id",
                $uids
            );
            foreach ($rows as $r) {
                $postCounts[(int)$r['author_id']] = (int)$r['cnt'];
            }
        }
        foreach ($candidates as &$cand) {
            $uid = (int)$cand['id'];
            $cand['forum_posts_total'] = max(0, ($postCounts[$uid] ?? 0) + (int)($cand['forum_posts_offset'] ?? 0));
            $cand['is_protected'] = ($uid === $selfId || !empty($cand['is_main_admin']) || (string)$cand['role_slug'] === 'mainadmin');
        }
        unset($cand);

        $rolesMap = [];
        foreach ($app->roles()->all() as $roleRow) {
            $rolesMap[(string)$roleRow['slug']] = $roleRow;
        }

        // Existenzstatus für die vordefinierten Userabgleich-Tabellen prüfen
        $presetsWithState = [];
        foreach ($orphanPresets as $preset) {
            $preset['exists'] = $this->orphanTableHasColumn($preset['table'], $preset['column']);
            $presetsWithState[] = $preset;
        }

        return $this->admin->render('users/cleanup', [
            'pageTitle' => 'Benutzer DB Säubern',
            'mode' => $mode,
            'modeLabel' => $modeLabel,
            'days' => $days,
            'hasExplicitDays' => $hasExplicitDays,
            'dateFilter' => $dateFilter,
            'searchQ' => $searchQ,
            'roleFilter' => $roleFilter,
            'sort' => $sort,
            'dir' => $dir,
            'mailSender' => $mailSender,
            'mailSubject' => $mailSubject,
            'mailBody' => $mailBody,
            'rolesMap' => $rolesMap,
            'candidates' => $candidates,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'orphanPresets' => $presetsWithState,
            'orphanResult' => $orphanResult,
            'customTableInput' => $customTableInput,
            'customFieldInput' => $customFieldInput,
            'dbPrefix' => $db->prefix(),
            'selfId' => $selfId,
            'onlineTimeoutSec' => max(60, $app->config()->getInt('member_online_timeout_min', 15) * 60),
        ]);
    }

    private function buildCleanupUrl(string $mode, ?int $days, string $date, string $q, string $role, string $sort = 'id', string $dir = 'asc'): string
    {
        $url = 'index.php?route=users-cleanup&mode=' . rawurlencode($mode);
        if ($days !== null) {
            $url .= '&days=' . $days;
        }
        if ($date !== '') {
            $url .= '&date=' . rawurlencode($date);
        }
        if ($q !== '') {
            $url .= '&q=' . rawurlencode($q);
        }
        if ($role !== '') {
            $url .= '&role_filter=' . rawurlencode($role);
        }
        if ($sort !== 'id') {
            $url .= '&sort=' . rawurlencode($sort);
        }
        if ($dir === 'desc') {
            $url .= '&dir=desc';
        }
        return $url;
    }

    private function orphanTableHasColumn(string $baseTable, string $column): bool
    {
        $db = $this->admin->app()->db();
        $pdo = $db->pdo();
        $driver = strtolower((string)$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME));
        $fullTable = $db->rawTable($baseTable);

        if ($driver === 'sqlite') {
            $exists = $db->fetchValue("SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?", [$fullTable]);
            if ($exists === null) {
                return false;
            }
            $cols = $db->fetchAll('PRAGMA table_info(`' . $fullTable . '`)');
            foreach ($cols as $c) {
                if ((string)($c['name'] ?? '') === $column) {
                    return true;
                }
            }
            return false;
        }

        $found = $db->fetchValue(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
            [$fullTable, $column]
        );
        return $found !== null;
    }

    private function countOrphanRows(string $baseTable, string $column): int
    {
        $db = $this->admin->app()->db();
        $tbl = $db->table($baseTable);
        $col = '`' . Database::validateIdentifier($column, false) . '`';
        $u = $db->table('users');
        return (int)$db->fetchValue(
            "SELECT COUNT(*) FROM {$tbl} WHERE {$col} > 0 AND {$col} NOT IN (SELECT id FROM {$u})"
        );
    }

    private function purgeOrphanRows(string $baseTable, string $column): int
    {
        $db = $this->admin->app()->db();
        $tbl = $db->table($baseTable);
        $col = '`' . Database::validateIdentifier($column, false) . '`';
        $u = $db->table('users');
        return $db->execute(
            "DELETE FROM {$tbl} WHERE {$col} > 0 AND {$col} NOT IN (SELECT id FROM {$u})"
        );
    }

    /**
     * Verarbeitet Avatar-, Profilfoto- und Signatur-Bild-Uploads/Entfernungen beim ACP-Benutzer-Edit.
     *
     * @param array<string, mixed> $user
     */
    private function handleUserMediaUploads(Request $request, array $user): void
    {
        $app = $this->admin->app();
        $uid = (int)$user['id'];

        // Avatar
        if ($request->postBool('remove_avatar')) {
            if ((string)$user['avatar_path'] !== '' && str_starts_with((string)$user['avatar_path'], 'uploads/')) {
                $app->uploader()->deleteRelative((string)$user['avatar_path']);
            }
            $app->users()->updateMedia($uid, '', null, null);
        } else {
            $avFile = $request->file('avatar_file');
            $galChoice = basename($request->postString('gallery_avatar'));
            if ($avFile !== null && (int)($avFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $maxKb = max(64, min(4096, $app->config()->getInt('avatar_max_kb', 512)));
                $maxPx = max(64, min(1024, $app->config()->getInt('avatar_max_px', 256)));
                $res = $app->uploader()->uploadImage($avFile, 'avatars', $maxKb * 1024, $maxPx, $maxPx, 'av_' . $uid);
                if (!empty($res['ok']) && !empty($res['relative_path'])) {
                    if ((string)$user['avatar_path'] !== '' && str_starts_with((string)$user['avatar_path'], 'uploads/')) {
                        $app->uploader()->deleteRelative((string)$user['avatar_path']);
                    }
                    $app->users()->updateMedia($uid, (string)$res['relative_path'], null, null);
                } else {
                    Session::flash('warning', 'Avatar-Upload: ' . (string)($res['error'] ?? 'Fehler'));
                }
            } elseif ($galChoice !== '') {
                $allowed = array_column(User::galleryAvatars(), 'file');
                if (in_array($galChoice, $allowed, true)) {
                    $app->users()->updateMedia($uid, 'assets/avatars/' . $galChoice, null, null);
                }
            }
        }

        // Profilfoto
        if ($request->postBool('remove_photo')) {
            if ((string)$user['photo_path'] !== '' && str_starts_with((string)$user['photo_path'], 'uploads/')) {
                $app->uploader()->deleteRelative((string)$user['photo_path']);
            }
            $app->users()->updateMedia($uid, null, '', null);
        } else {
            $phFile = $request->file('photo_file');
            if ($phFile !== null && (int)($phFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $maxKb = max(128, min(8192, $app->config()->getInt('photo_max_kb', 2048)));
                $maxPx = max(200, min(2400, $app->config()->getInt('photo_max_px', 1200)));
                $res = $app->uploader()->uploadImage($phFile, 'photos', $maxKb * 1024, $maxPx, $maxPx, 'ph_' . $uid);
                if (!empty($res['ok']) && !empty($res['relative_path'])) {
                    if ((string)$user['photo_path'] !== '' && str_starts_with((string)$user['photo_path'], 'uploads/')) {
                        $app->uploader()->deleteRelative((string)$user['photo_path']);
                    }
                    $app->users()->updateMedia($uid, null, (string)$res['relative_path'], null);
                } else {
                    Session::flash('warning', 'Foto-Upload: ' . (string)($res['error'] ?? 'Fehler'));
                }
            }
        }

        // Signatur-Bild
        if ($request->postBool('remove_sig_image')) {
            if ((string)($user['sig_image_path'] ?? '') !== '' && str_starts_with((string)$user['sig_image_path'], 'uploads/')) {
                $app->uploader()->deleteRelative((string)$user['sig_image_path']);
            }
            $app->users()->updateMedia($uid, null, null, '');
        } else {
            $sigFile = $request->file('sig_image_file');
            if ($sigFile !== null && (int)($sigFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $res = $app->uploader()->uploadImage($sigFile, 'signatures', 1024 * 1024, 600, 180, 'sig_' . $uid);
                if (!empty($res['ok']) && !empty($res['relative_path'])) {
                    if ((string)($user['sig_image_path'] ?? '') !== '' && str_starts_with((string)$user['sig_image_path'], 'uploads/')) {
                        $app->uploader()->deleteRelative((string)$user['sig_image_path']);
                    }
                    $app->users()->updateMedia($uid, null, null, (string)$res['relative_path']);
                } else {
                    Session::flash('warning', 'Signatur-Bild-Upload: ' . (string)($res['error'] ?? 'Fehler'));
                }
            }
        }
    }

    private function purgeUserAccount(int $uid): void
    {
        $db = $this->admin->app()->db();
        $db->delete('user_friends', ['user_id' => $uid]);
        $db->delete('user_friends', ['friend_id' => $uid]);
        $db->delete('user_ignores', ['user_id' => $uid]);
        $db->delete('user_ignores', ['ignored_user_id' => $uid]);
        $db->delete('user_field_values', ['user_id' => $uid]);
        $db->delete('profile_guestbook', ['profile_user_id' => $uid]);
        $db->delete('forum_favorites', ['user_id' => $uid]);
        $db->delete('forum_reads', ['user_id' => $uid]);
        $db->delete('users', ['id' => $uid]);
    }
}
