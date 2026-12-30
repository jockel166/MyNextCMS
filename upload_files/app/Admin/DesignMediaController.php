<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Session;
use MyNextCMS\Models\Style;

/**
 * ACP-Controller für das Style- & Design-Studio (mnc_styles) sowie den Medien-, Avatar- & Foto-Manager.
 */
final class DesignMediaController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function styles(Request $request): Response
    {
        $app = $this->admin->app();
        $tab = $request->getString('tab', '');
        $editId = $request->getInt('edit', 0);
        $copyKey = trim($request->getString('copy', ''));

        if ($request->isPost()) {
            $action = $request->postString('style_action');
            $overviewCmd = $request->postString('overview_cmd');
            $selectedKey = trim($request->postString('selected_design'));

            try {
                if ($action === 'overview_dispatch') {
                    if ($selectedKey === '') {
                        Session::flash('warning', 'Bitte zuerst ein Design in der Liste auswählen.');
                        return Response::redirect('index.php?route=styles');
                    }

                    if ($overviewCmd === 'edit') {
                        if (str_starts_with($selectedKey, 'custom:')) {
                            $cid = (int)substr($selectedKey, 7);
                            if ($cid > 0) {
                                return Response::redirect('index.php?route=styles&edit=' . $cid);
                            }
                        }
                        return Response::redirect('index.php?route=styles&copy=' . rawurlencode($selectedKey));
                    }

                    if ($overviewCmd === 'activate') {
                        $this->activateDesignByKey($selectedKey, $request->clientIp());
                        return Response::redirect('index.php?route=styles');
                    }

                    if ($overviewCmd === 'export') {
                        return $this->exportDesignByKey($selectedKey);
                    }

                    if ($overviewCmd === 'delete') {
                        if (!str_starts_with($selectedKey, 'custom:')) {
                            Session::flash('warning', 'Eingebaute Standard-Designs und Theme-Vorlagen sind schreibgeschützt und können nicht gelöscht werden.');
                            return Response::redirect('index.php?route=styles');
                        }
                        $cid = (int)substr($selectedKey, 7);
                        if ($cid > 0 && $app->styles()->delete($cid)) {
                            $app->auth()->audit($app->auth()->id(), 'acp.style_deleted', ['id' => $cid], $request->clientIp());
                            Session::flash('success', 'Eigenes Design wurde gelöscht.');
                        } else {
                            Session::flash('danger', 'Ausgewähltes Design konnte nicht gelöscht werden.');
                        }
                        return Response::redirect('index.php?route=styles');
                    }
                } elseif ($action === 'import') {
                    $extractTheme = $request->postBool('extract_theme_files');
                    $summary = $this->importDesignFromRequest($request, $extractTheme);
                    $app->auth()->audit($app->auth()->id(), 'acp.style_imported', $summary, $request->clientIp());
                    $msg = 'Design „' . (string)$summary['name'] . '“ wurde erfolgreich importiert.';
                    if (!empty($summary['theme_files'])) {
                        $msg .= ' Zusätzlich wurden ' . (int)$summary['theme_files'] . ' Theme-Dateien in themes/' . (string)$summary['theme_slug'] . '/ entpackt.';
                    }
                    Session::flash('success', $msg);
                    return Response::redirect('index.php?route=styles');
                } elseif ($action === 'save') {
                    $id = $request->postInt('id', 0);
                    $vars = [];
                    foreach (array_keys(Style::VAR_KEYS) as $vk) {
                        $val = trim($request->postString('var_' . $vk));
                        if ($request->postBool('use_' . $vk) && preg_match('/^#[0-9a-fA-F]{6}$/', $val) === 1) {
                            $vars[$vk] = $val;
                        }
                    }
                    foreach ([
                        'image_dir', 'css_file', 'align', 'bg_image', 'bg_repeat', 'font_family',
                        'border_width', 'border_radius',
                        'header_image', 'header_height', 'header_font', 'header_font_size',
                        'nav_align', 'nav_bg_image', 'nav_font', 'nav_font_size',
                        'left_width', 'left_bg_image', 'left_bg_repeat', 'left_padding', 'left_indent', 'left_title_align', 'left_font', 'left_font_size', 'left_head_image',
                        'right_width', 'right_bg_image', 'right_bg_repeat', 'right_padding', 'right_indent', 'right_title_align', 'right_font', 'right_font_size', 'right_head_image',
                        'botnav_align', 'botnav_bg_image', 'botnav_font', 'botnav_font_size',
                        'footer_font', 'footer_font_size', 'footer_bg_image', 'footer_align',
                        'link_underline',
                    ] as $ek) {
                        $ev = trim($request->postString('opt_' . $ek));
                        if ($ev !== '') {
                            $vars[$ek] = $ev;
                        }
                    }
                    $payload = [
                        'name' => $request->postString('name'),
                        'base_theme' => $request->postString('base_theme', 'default'),
                        'color_preset' => $request->postString('color_preset', 'petrol'),
                        'mng_mode' => $request->postString('mng_mode', 'dark'),
                        'portal_width' => $request->postInt('portal_width', 1120),
                        'font_size_px' => $request->postInt('font_size_px', 14),
                        'vars' => $vars,
                        'custom_css' => (string)$request->post('custom_css', ''),
                        'is_default' => $request->postBool('is_default'),
                        'allow_user_switch' => $request->postBool('allow_user_switch'),
                    ];

                    $saveAsCopy = $request->postBool('save_as_copy');
                    if ($id > 0 && !$saveAsCopy) {
                        $app->styles()->update($id, $payload);
                        $app->auth()->audit($app->auth()->id(), 'acp.style_updated', ['id' => $id], $request->clientIp());
                        Session::flash('success', 'Design wurde aktualisiert.');
                    } else {
                        if ($saveAsCopy && $id > 0 && !str_ends_with((string)$payload['name'], '(Kopie)')) {
                            $payload['name'] = mb_substr((string)$payload['name'] . ' (Kopie)', 0, 120);
                        }
                        $newId = $app->styles()->create($payload);
                        $app->auth()->audit($app->auth()->id(), 'acp.style_created', ['id' => $newId, 'copy' => $saveAsCopy], $request->clientIp());
                        Session::flash('success', $saveAsCopy ? 'Design wurde als neue Kopie angelegt.' : 'Neues Design wurde angelegt.');
                    }
                } elseif ($action === 'duplicate') {
                    $newId = $app->styles()->duplicate($request->postInt('id', 0));
                    if ($newId !== null) {
                        Session::flash('success', 'Design wurde dupliziert (#' . $newId . ').');
                    }
                } elseif ($action === 'set_default') {
                    $app->styles()->setDefault($request->postInt('id', 0));
                    Session::flash('success', 'Standard-Design wurde aktualisiert.');
                } elseif ($action === 'clear_default') {
                    $app->styles()->setDefault(0);
                    Session::flash('success', 'Standard-Design wurde auf das Theme aus der Konfiguration zurückgesetzt.');
                } elseif ($action === 'delete') {
                    $id = $request->postInt('id', 0);
                    if ($app->styles()->delete($id)) {
                        $app->auth()->audit($app->auth()->id(), 'acp.style_deleted', ['id' => $id], $request->clientIp());
                        Session::flash('success', 'Design wurde gelöscht.');
                    }
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
                if ($action === 'import') {
                    return Response::redirect('index.php?route=styles&tab=import');
                }
            }
            return Response::redirect('index.php?route=styles');
        }

        $editStyle = $editId > 0 ? $app->styles()->findById($editId) : null;
        $copyNotice = '';
        $mode = 'list';
        if ($tab === 'import') {
            $mode = 'import';
        } elseif ($tab === 'new' || $editStyle !== null || $copyKey !== '') {
            $mode = 'edit';
            if ($editStyle === null && $copyKey !== '') {
                $prefill = $this->prefillFromDesignKey($copyKey);
                if ($prefill !== null) {
                    $editStyle = $prefill;
                    $copyNotice = 'Das gewählte Standard-Design ist schreibgeschützt. Deine Anpassungen werden beim Speichern als neues eigenes Design angelegt.';
                }
            }
        }

        $pageTitle = match ($mode) {
            'import' => 'Design importieren',
            'edit' => ($editStyle !== null && (int)($editStyle['id'] ?? 0) > 0) ? 'Design bearbeiten' : 'Design erstellen',
            default => 'Designs',
        };

        return $this->admin->render('misc/styles', [
            'pageTitle' => $pageTitle,
            'mode' => $mode,
            'designRows' => $this->buildDesignCatalog(),
            'styles' => $app->styles()->listAll(),
            'availableThemes' => $app->availableThemes(),
            'editStyle' => $editStyle,
            'copyNotice' => $copyNotice,
            'varKeys' => Style::VAR_KEYS,
            'zipSupported' => class_exists(\ZipArchive::class),
        ]);
    }

    public function media(Request $request): Response
    {
        $app = $this->admin->app();
        $allowedDirs = [
            'media' => 'Start Ordner (uploads/media)',
            'catimages' => 'uploads/catimages (Kategorie-Bilder)',
            'avatars' => 'uploads/avatars (Avatare)',
            'photos' => 'uploads/photos (Benutzerfotos)',
            'signatures' => 'uploads/signatures (Signatur-Bilder)',
            'attachments' => 'uploads/attachments (Anhänge)',
        ];
        $reqDir = $request->isPost() ? $request->postString('dir', $request->getString('dir', 'media')) : $request->getString('dir', 'media');
        $activeDirKey = isset($allowedDirs[$reqDir]) ? $reqDir : 'media';

        $mediaDir = MNC_UPLOADS . '/' . $activeDirKey;
        if (!is_dir($mediaDir)) {
            @mkdir($mediaDir, 0755, true);
        }

        if ($request->isPost()) {
            $action = $request->postString('media_action');

            if ($action === 'upload_media') {
                $file = $request->file('media_file');
                $targetSub = in_array($activeDirKey, ['media', 'catimages'], true) ? $activeDirKey : 'media';
                $maxDim = $targetSub === 'catimages' ? 512 : 1920;
                $prefix = $targetSub === 'catimages' ? 'cat' : 'med';
                if ($file !== null) {
                    $res = $app->uploader()->uploadImage($file, $targetSub, 4 * 1024 * 1024, $maxDim, $maxDim, $prefix);
                    if ($res['ok']) {
                        $app->auth()->audit($app->auth()->id(), 'acp.media_uploaded', ['path' => $res['relative_path']], $request->clientIp());
                        Session::flash('success', 'Medium gespeichert: ' . (string)$res['relative_path']);
                    } else {
                        Session::flash('danger', (string)($res['error'] ?? 'Upload fehlgeschlagen.'));
                    }
                }
                return Response::redirect('index.php?route=media&dir=' . urlencode($targetSub));
            }

            if ($action === 'delete_media') {
                $name = basename($request->postString('filename'));
                if ($this->deleteSafeMediaFile($mediaDir, $name)) {
                    if ($activeDirKey === 'catimages') {
                        $app->contents()->clearCategoryImage('uploads/catimages/' . $name);
                    }
                    $app->auth()->audit($app->auth()->id(), 'acp.media_deleted', ['file' => $activeDirKey . '/' . $name], $request->clientIp());
                    Session::flash('success', 'Mediendatei "' . $name . '" wurde gelöscht.');
                } else {
                    Session::flash('danger', 'Mediendatei konnte nicht gelöscht werden.');
                }
                return Response::redirect('index.php?route=media&dir=' . urlencode($activeDirKey));
            }

            if ($action === 'delete_user_avatar' && $app->auth()->can('users.manage')) {
                $uid = $request->postInt('user_id', 0);
                $u = $app->users()->findById($uid);
                if ($u !== null && (string)$u['avatar_path'] !== '') {
                    $app->uploader()->deleteRelative((string)$u['avatar_path']);
                    $app->users()->updateMedia($uid, '', null);
                    $app->auth()->audit($app->auth()->id(), 'acp.user_avatar_removed', ['target_id' => $uid], $request->clientIp());
                    Session::flash('success', 'Avatar von "' . (string)$u['username'] . '" wurde entfernt.');
                }
                return Response::redirect('index.php?route=media&dir=' . urlencode($activeDirKey));
            }

            if ($action === 'delete_user_photo' && $app->auth()->can('users.manage')) {
                $uid = $request->postInt('user_id', 0);
                $u = $app->users()->findById($uid);
                if ($u !== null && (string)$u['photo_path'] !== '') {
                    $app->uploader()->deleteRelative((string)$u['photo_path']);
                    $app->users()->updateMedia($uid, null, '');
                    $app->auth()->audit($app->auth()->id(), 'acp.user_photo_removed', ['target_id' => $uid], $request->clientIp());
                    Session::flash('success', 'Benutzerfoto von "' . (string)$u['username'] . '" wurde entfernt.');
                }
                return Response::redirect('index.php?route=media&dir=' . urlencode($activeDirKey));
            }
        }

        $mediaFiles = [];
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
        if (is_dir($mediaDir)) {
            $entries = @scandir($mediaDir) ?: [];
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')) {
                    continue;
                }
                $full = $mediaDir . '/' . $entry;
                if (!is_file($full)) {
                    continue;
                }
                $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExt, true)) {
                    continue;
                }
                $mediaFiles[] = [
                    'filename' => $entry,
                    'rel_path' => 'uploads/' . $activeDirKey . '/' . $entry,
                    'size' => (int)@filesize($full),
                    'mtime' => (int)@filemtime($full),
                ];
            }
            usort($mediaFiles, static fn(array $a, array $b): int => strnatcasecmp($a['filename'], $b['filename']));
        }

        $totalFiles = count($mediaFiles);
        $perPage = 25;
        $totalPages = max(1, (int)ceil($totalFiles / $perPage));
        $page = max(1, min($totalPages, $request->getInt('page', 1)));
        $pagedFiles = array_slice($mediaFiles, ($page - 1) * $perPage, $perPage);

        return $this->admin->render('misc/media', [
            'pageTitle' => 'Grafikarchiv',
            'mediaFiles' => $pagedFiles,
            'allMediaFiles' => $mediaFiles,
            'totalFiles' => $totalFiles,
            'page' => $page,
            'totalPages' => $totalPages,
            'activeDirKey' => $activeDirKey,
            'allowedDirs' => $allowedDirs,
            'showUpload' => $request->getString('upload') === '1',
        ]);
    }

    /**
     * ACP Vorlagen-Manager (1:1 Übersicht, Vorlage bearbeiten/erstellen, Export/Import & Paket-Optionen – 0 eval()).
     */
    public function templates(Request $request): Response
    {
        $app = $this->admin->app();
        $availableThemes = $app->availableThemes();
        $customPacks = $this->loadCustomTemplatePacks();
        $defaultGetPack = $request->getString('slot', '') !== '' ? 'slots' : 'default';
        $reqPack = $request->isPost()
            ? trim($request->postString('pack', $request->getString('pack', 'slots')))
            : trim($request->getString('pack', $defaultGetPack));
        $isValidCustomPack = str_starts_with($reqPack, 'pack:') && isset($customPacks[substr($reqPack, 5)]);
        $isValidThemePack = in_array($reqPack, $availableThemes, true)
            || ($reqPack === 'mynextgaming:light' && in_array('mynextgaming', $availableThemes, true));
        $activePack = ($reqPack === 'slots' || $isValidCustomPack || $isValidThemePack) ? $reqPack : 'default';

        $tab = $request->getString('tab', '');
        $slot = trim($request->getString('slot', ''));
        $search = trim($request->getString('q', ''));

        if ($request->isPost()) {
            $action = $request->postString('tpl_action');
            $cmd = $request->postString('tpl_cmd');
            $postSlot = trim($request->postString('slot_key', $slot));

            try {
                if ($action === 'pack_create') {
                    $packName = trim($request->postString('pack_name'));
                    if ($packName === '' || mb_strlen($packName) > 80) {
                        throw new \InvalidArgumentException('Bitte einen gültigen Paketnamen (1–80 Zeichen) angeben.');
                    }
                    $slug = strtolower((string)preg_replace('/[^a-z0-9_\-]/i', '-', $packName));
                    $slug = trim((string)preg_replace('/-+/', '-', $slug), '-');
                    if ($slug === '' || $slug === 'slots' || in_array($slug, $availableThemes, true)) {
                        $slug = 'paket-' . time();
                    }
                    $baseSlug = $slug;
                    $n = 2;
                    while (isset($customPacks[$slug])) {
                        $slug = $baseSlug . '-' . $n++;
                    }
                    $customPacks[$slug] = [
                        'slug' => $slug,
                        'name' => $packName,
                        'created_at' => time(),
                    ];
                    $this->saveCustomTemplatePacks($customPacks);
                    if ($request->postBool('seed_defaults')) {
                        foreach (\MyNextCMS\Models\TemplateAndTeaser::SLOTS as $sKey => $sDef) {
                            $app->templateTeaser()->saveOverride(
                                'pack/' . $slug . '/' . $sKey,
                                (string)$sDef['default'],
                                true,
                                (string)$sDef['title']
                            );
                        }
                    }
                    $app->auth()->audit($app->auth()->id(), 'acp.template_pack_created', ['slug' => $slug, 'name' => $packName], $request->clientIp());
                    Session::flash('success', 'Vorlagenpaket „' . $packName . '“ wurde angelegt.');
                    return Response::redirect('index.php?route=templates&pack=' . urlencode('pack:' . $slug));
                } elseif ($action === 'pack_rename') {
                    if (!str_starts_with($activePack, 'pack:')) {
                        throw new \InvalidArgumentException('Nur eigene Vorlagenpakete können umbenannt werden.');
                    }
                    $pSlug = substr($activePack, 5);
                    $newName = trim($request->postString('pack_name'));
                    if ($newName === '' || mb_strlen($newName) > 80) {
                        throw new \InvalidArgumentException('Bitte einen gültigen Paketnamen (1–80 Zeichen) angeben.');
                    }
                    $customPacks[$pSlug]['name'] = $newName;
                    $this->saveCustomTemplatePacks($customPacks);
                    $app->auth()->audit($app->auth()->id(), 'acp.template_pack_renamed', ['slug' => $pSlug, 'name' => $newName], $request->clientIp());
                    Session::flash('success', 'Vorlagenpaket wurde umbenannt in „' . $newName . '“.');
                    return Response::redirect('index.php?route=templates&pack=' . urlencode($activePack) . '&tab=options');
                } elseif ($action === 'pack_delete') {
                    if (!str_starts_with($activePack, 'pack:')) {
                        throw new \InvalidArgumentException('Nur eigene Vorlagenpakete können gelöscht werden.');
                    }
                    $pSlug = substr($activePack, 5);
                    $delName = (string)($customPacks[$pSlug]['name'] ?? $pSlug);
                    unset($customPacks[$pSlug]);
                    $this->saveCustomTemplatePacks($customPacks);
                    $prefix = 'pack/' . $pSlug . '/';
                    foreach ($app->templateTeaser()->listOverrides() as $ovKey => $_ov) {
                        if (str_starts_with((string)$ovKey, $prefix)) {
                            $app->templateTeaser()->resetOverride((string)$ovKey);
                        }
                    }
                    $app->auth()->audit($app->auth()->id(), 'acp.template_pack_deleted', ['slug' => $pSlug], $request->clientIp());
                    Session::flash('success', 'Vorlagenpaket „' . $delName . '“ inkl. seiner Vorlagen wurde gelöscht.');
                    return Response::redirect('index.php?route=templates&pack=slots');
                } elseif ($action === 'overview_dispatch') {
                    $selectedTpl = trim($request->postString('selected_tpl'));
                    $editablePack = ($activePack === 'slots' || str_starts_with($activePack, 'pack:'));
                    if ($cmd === 'create') {
                        $targetPack = $editablePack ? $activePack : 'slots';
                        return Response::redirect('index.php?route=templates&pack=' . urlencode($targetPack) . '&tab=new');
                    }
                    if ($selectedTpl === '') {
                        Session::flash('warning', 'Bitte zuerst eine Vorlage in der Liste markieren.');
                        return Response::redirect('index.php?route=templates&pack=' . urlencode($activePack));
                    }
                    if ($cmd === 'edit') {
                        return Response::redirect('index.php?route=templates&pack=' . urlencode($activePack) . '&tab=edit&slot=' . urlencode($selectedTpl));
                    }
                    if ($cmd === 'export') {
                        return $this->exportSingleTemplate($activePack, $selectedTpl);
                    }
                    if ($cmd === 'delete') {
                        if (!$editablePack) {
                            Session::flash('warning', 'Core- & Theme-Dateivorlagen sind schreibgeschützt und können nicht gelöscht werden.');
                            return Response::redirect('index.php?route=templates&pack=' . urlencode($activePack));
                        }
                        $storageKey = $this->resolvePackStorageKey($activePack, $selectedTpl);
                        if ($app->templateTeaser()->resetOverride($storageKey)) {
                            $app->auth()->audit($app->auth()->id(), 'acp.template_reset', ['slot' => $storageKey], $request->clientIp());
                            Session::flash('success', 'Vorlage „' . $selectedTpl . '“ wurde entfernt bzw. auf den Standard zurückgesetzt.');
                        } else {
                            Session::flash('info', 'Für „' . $selectedTpl . '“ war kein benutzerdefinierter Eintrag gespeichert.');
                        }
                        return Response::redirect('index.php?route=templates&pack=' . urlencode($activePack));
                    }
                } elseif ($action === 'import') {
                    $targetPack = ($activePack === 'slots' || str_starts_with($activePack, 'pack:')) ? $activePack : 'slots';
                    $imported = $this->importTemplateUpload($request, $targetPack);
                    $app->auth()->audit($app->auth()->id(), 'acp.template_imported', ['count' => $imported, 'pack' => $targetPack], $request->clientIp());
                    Session::flash('success', $imported === 1 ? '1 Vorlage wurde erfolgreich importiert.' : $imported . ' Vorlagen wurden erfolgreich importiert.');
                    return Response::redirect('index.php?route=templates&pack=' . urlencode($targetPack));
                } elseif ($action === 'export_pack') {
                    return $this->exportTemplatePackZip($activePack);
                } elseif ($action === 'reset_all') {
                    $cnt = $app->templateTeaser()->resetAllOverrides();
                    $app->auth()->audit($app->auth()->id(), 'acp.template_reset_all', ['count' => $cnt], $request->clientIp());
                    Session::flash('success', 'Alle eigenen Vorlagen-Overrides wurden zurückgesetzt (' . $cnt . ' Einträge).');
                    return Response::redirect('index.php?route=templates&pack=slots');
                } elseif ($action === 'save') {
                    if ($activePack !== 'slots' && !str_starts_with($activePack, 'pack:')) {
                        throw new \InvalidArgumentException('Theme-Dateivorlagen sind schreibgeschützt. Zum Bearbeiten bitte in ein eigenes Vorlagenpaket wechseln.');
                    }
                    $storageKey = $this->resolvePackStorageKey($activePack, $postSlot);
                    $app->templateTeaser()->saveOverride(
                        $storageKey,
                        (string)$request->post('content_html', ''),
                        $request->postBool('is_active'),
                        $request->postString('title') !== '' ? $request->postString('title') : null
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.template_saved', ['slot' => $storageKey], $request->clientIp());
                    Session::flash('success', 'Vorlage „' . $postSlot . '“ wurde sicher gespeichert.');
                    return Response::redirect('index.php?route=templates&pack=' . urlencode($activePack) . '&tab=edit&slot=' . urlencode($postSlot));
                } elseif ($action === 'reset' || $action === 'delete') {
                    $storageKey = $this->resolvePackStorageKey($activePack, $postSlot);
                    $app->templateTeaser()->resetOverride($storageKey);
                    $app->auth()->audit($app->auth()->id(), 'acp.template_reset', ['slot' => $storageKey], $request->clientIp());
                    Session::flash('success', 'Vorlage „' . $postSlot . '“ wurde gelöscht bzw. auf den Standard zurückgesetzt.');
                    return Response::redirect('index.php?route=templates&pack=' . urlencode($activePack));
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=templates&pack=' . urlencode($activePack));
        }

        $overrides = $app->templateTeaser()->listOverrides();
        $packItems = $this->listTemplatesForPack($activePack, $overrides, $search);

        $mode = 'list';
        $editItem = null;
        if ($tab === 'options') {
            $mode = 'options';
        } elseif ($tab === 'new') {
            $mode = 'edit';
            if ($activePack !== 'slots' && !str_starts_with($activePack, 'pack:')) {
                $activePack = 'slots';
            }
            $editItem = [
                'key' => '',
                'title' => '',
                'content' => '',
                'is_active' => true,
                'readonly' => false,
                'is_new' => true,
                'has_override' => false,
                'desc' => 'Eigene wiederverwendbare HTML-Vorlage (0 eval()).',
            ];
        } elseif ($tab === 'edit' || ($slot !== '' && $tab === '')) {
            $mode = 'edit';
            $targetKey = $slot !== '' ? $slot : 'home_intro_top';
            $editItem = $this->loadTemplateForEdit($activePack, $targetKey, $overrides);
            if ($editItem === null) {
                $mode = 'list';
            }
        }

        $pageTitle = match ($mode) {
            'edit' => !empty($editItem['is_new']) ? 'Vorlage erstellen' : 'Vorlage bearbeiten',
            'options' => 'Vorlagenpaket Optionen',
            default => 'Vorlagen',
        };

        return $this->admin->render('misc/templates', [
            'pageTitle' => $pageTitle,
            'mode' => $mode,
            'activePack' => $activePack,
            'availableThemes' => $availableThemes,
            'customPacks' => $customPacks,
            'packItems' => $packItems,
            'search' => $search,
            'overrides' => $overrides,
            'editItem' => $editItem,
            'selectedSlot' => $slot !== '' ? $slot : 'home_intro_top',
            'zipSupported' => class_exists(\ZipArchive::class),
        ]);
    }

    /**
     * ACP Teaser- & Content-Slider-Verwaltung (mnc_teasers).
     */
    public function teasers(Request $request): Response
    {
        $app = $this->admin->app();
        $editId = $request->getInt('edit', 0);

        if ($request->isPost()) {
            $action = $request->postString('teaser_action');
            try {
                if ($action === 'save') {
                    $id = $request->postInt('id', 0);
                    $imgUrl = $request->postString('image_url');
                    $upFile = $request->file('image_file');
                    if ($upFile !== null && (int)($upFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                        $up = $app->uploader()->uploadImage($upFile, 'media', 4 * 1024 * 1024, 1600, 900, 'teaser');
                        if ($up['ok']) {
                            $imgUrl = (string)$up['relative_path'];
                        }
                    }
                    $payload = [
                        'title' => $request->postString('title'),
                        'subtitle' => $request->postString('subtitle'),
                        'image_url' => $imgUrl,
                        'target_url' => $request->postString('target_url'),
                        'button_label' => $request->postString('button_label', 'Mehr erfahren'),
                        'sorting' => $request->postInt('sorting', 10),
                        'is_active' => $request->postBool('is_active'),
                    ];
                    if ($id > 0) {
                        $app->templateTeaser()->updateTeaser($id, $payload);
                        Session::flash('success', 'Teaser-Slide wurde aktualisiert.');
                    } else {
                        $app->templateTeaser()->createTeaser($payload);
                        Session::flash('success', 'Neuer Teaser-Slide wurde angelegt.');
                    }
                } elseif ($action === 'delete') {
                    $app->templateTeaser()->deleteTeaser($request->postInt('id', 0));
                    Session::flash('success', 'Teaser-Slide wurde entfernt.');
                }
            } catch (InvalidArgumentException $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=teasers');
        }

        return $this->admin->render('misc/teasers', [
            'pageTitle' => 'Teaser- & News-Slider',
            'teasers' => $app->templateTeaser()->listAllTeasers(),
            'editTeaser' => $editId > 0 ? $app->templateTeaser()->findTeaser($editId) : null,
        ]);
    }

    private function deleteSafeMediaFile(string $mediaDir, string $filename): bool
    {
        if ($filename === '' || str_starts_with($filename, '.') || str_ends_with(strtolower($filename), '.php')) {
            return false;
        }
        $realBase = realpath($mediaDir);
        $realTarget = realpath($mediaDir . '/' . $filename);
        if ($realBase === false || $realTarget === false || !is_file($realTarget)) {
            return false;
        }
        $normBase = rtrim(str_replace('\\', '/', $realBase), '/') . '/';
        $normTarget = str_replace('\\', '/', $realTarget);
        if (!str_starts_with($normTarget, $normBase)) {
            return false;
        }
        return @unlink($realTarget);
    }

    /**
     * Erzeugt die kombinierte 1:1-Designliste (installierte Themes, 11 Standard-Farbdesigns & eigene Custom-Styles).
     *
     * @return list<array<string, mixed>>
     */
    private function buildDesignCatalog(): array
    {
        $app = $this->admin->app();
        $cfg = $app->config();
        $defaultCustom = $app->styles()->findDefault();
        $defaultCustomId = $defaultCustom !== null ? (int)$defaultCustom['id'] : 0;

        $activeTheme = Style::cleanBaseTheme($cfg->getString('site_theme', 'default'));
        $activePreset = Style::normalizePreset($cfg->getString('site_color_preset', 'petrol'));
        $activeMngMode = $cfg->getString('mng_theme_mode', 'light') === 'dark' ? 'dark' : 'light';
        $allowSwitchGlobal = $cfg->getBool('member_allow_design_switch', true);

        $rows = [];

        // 1. Zusätzliche installierte Themes (z. B. mynextgamingV3 + Hell oder per ZIP importierte Themes)
        foreach ($app->availableThemes() as $themeSlug) {
            if ($themeSlug === 'default') {
                continue;
            }
            if ($themeSlug === 'mynextcms') {
                $rows[] = [
                    'key' => 'theme:mynextcms:dark',
                    'name' => 'MyNextCMS Modern (Dunkel)',
                    'template_pack' => 'MyNextCMS Modern (Dunkel)',
                    'allow_user_switch' => $allowSwitchGlobal,
                    'is_active' => $defaultCustomId === 0 && $activeTheme === 'mynextcms' && $activeMngMode === 'dark',
                    'is_custom' => false,
                    'swatch' => '#0f766e',
                ];
                $rows[] = [
                    'key' => 'theme:mynextcms:light',
                    'name' => 'MyNextCMS Modern (Hell)',
                    'template_pack' => 'MyNextCMS Modern (Hell)',
                    'allow_user_switch' => $allowSwitchGlobal,
                    'is_active' => $defaultCustomId === 0 && $activeTheme === 'mynextcms' && $activeMngMode === 'light',
                    'is_custom' => false,
                    'swatch' => '#10b981',
                ];
            } elseif ($themeSlug === 'mynextgaming') {
                $rows[] = [
                    'key' => 'theme:mynextgaming:dark',
                    'name' => 'mynextgamingV3',
                    'template_pack' => 'mynextgamingV3',
                    'allow_user_switch' => $allowSwitchGlobal,
                    'is_active' => $defaultCustomId === 0 && $activeTheme === 'mynextgaming' && $activeMngMode === 'dark',
                    'is_custom' => false,
                    'swatch' => '#147a42',
                ];
                $rows[] = [
                    'key' => 'theme:mynextgaming:light',
                    'name' => 'mynextgamingV3 Hell',
                    'template_pack' => 'mynextgamingV3 Hell',
                    'allow_user_switch' => $allowSwitchGlobal,
                    'is_active' => $defaultCustomId === 0 && $activeTheme === 'mynextgaming' && $activeMngMode === 'light',
                    'is_custom' => false,
                    'swatch' => '#2ca866',
                ];
            } else {
                $rows[] = [
                    'key' => 'theme:' . $themeSlug . ':default',
                    'name' => $themeSlug,
                    'template_pack' => 'Theme-Ordner (themes/' . $themeSlug . ')',
                    'allow_user_switch' => $allowSwitchGlobal,
                    'is_active' => $defaultCustomId === 0 && $activeTheme === $themeSlug,
                    'is_custom' => false,
                    'swatch' => '#1d5e22',
                ];
            }
        }

        // 2. Die 11 eingebauten Standard-Farbdesigns (alphabetisch sortiert wie im ACP-Designmanager)
        $presetEntries = Style::PRESETS;
        asort($presetEntries, SORT_LOCALE_STRING);
        foreach ($presetEntries as $pKey => $pLabel) {
            $cleanLabel = str_replace(' (Standard)', '', $pLabel);
            $rows[] = [
                'key' => 'preset:' . $pKey,
                'name' => 'Standard-Design ' . $cleanLabel,
                'template_pack' => 'Standardvorlagen (schreibgeschützt)',
                'allow_user_switch' => $allowSwitchGlobal,
                'is_active' => $defaultCustomId === 0 && $activeTheme === 'default' && $activePreset === $pKey,
                'is_custom' => false,
                'swatch' => Style::PRESET_COLORS[$pKey] ?? '#1e5f74',
            ];
        }

        // 3. Eigene Custom-Styles aus mnc_styles
        foreach ($app->styles()->listAll() as $st) {
            $vars = is_array($st['vars'] ?? null) ? $st['vars'] : [];
            $swatch = (string)($vars['primary'] ?? (Style::PRESET_COLORS[(string)$st['color_preset']] ?? '#147a42'));
            $baseTheme = (string)$st['base_theme'];
            $packLabel = $baseTheme === 'default'
                ? 'Eigene Vorlagen (default · ' . (Style::PRESETS[(string)$st['color_preset']] ?? (string)$st['color_preset']) . ')'
                : 'Theme: ' . $baseTheme . ($baseTheme === 'mynextgaming' ? ' (' . ((string)$st['mng_mode'] === 'light' ? 'Hell' : 'Dunkel') . ')' : '');
            $rows[] = [
                'key' => 'custom:' . (int)$st['id'],
                'id' => (int)$st['id'],
                'name' => (string)$st['name'],
                'template_pack' => $packLabel,
                'allow_user_switch' => !empty($st['allow_user_switch']),
                'is_active' => (int)$st['id'] === $defaultCustomId,
                'is_custom' => true,
                'swatch' => $swatch,
            ];
        }

        return $rows;
    }

    private function activateDesignByKey(string $key, string $ip): void
    {
        $app = $this->admin->app();
        $cfg = $app->config();

        if (str_starts_with($key, 'custom:')) {
            $cid = (int)substr($key, 7);
            $st = $app->styles()->findById($cid);
            if ($st === null) {
                throw new \InvalidArgumentException('Das ausgewählte Custom-Design wurde nicht gefunden.');
            }
            $app->styles()->setDefault($cid);
            unset($_SESSION['_mnc_theme_choice']);
            $app->refreshActiveTheme();
            $app->auth()->audit($app->auth()->id(), 'acp.style_activated', ['key' => $key, 'name' => $st['name']], $ip);
            Session::flash('success', 'Design „' . (string)$st['name'] . '“ wurde als Portal-Standard aktiviert.');
            return;
        }

        if (str_starts_with($key, 'preset:')) {
            $pKey = Style::normalizePreset(substr($key, 7));
            $app->styles()->setDefault(0);
            $cfg->save($app->db(), 'site_theme', 'default', 'design');
            $cfg->save($app->db(), 'site_color_preset', $pKey, 'design');
            unset($_SESSION['_mnc_theme_choice']);
            $app->refreshActiveTheme();
            $app->auth()->audit($app->auth()->id(), 'acp.style_activated', ['key' => $key], $ip);
            $label = str_replace(' (Standard)', '', Style::PRESETS[$pKey] ?? $pKey);
            Session::flash('success', 'Standard-Design „' . $label . '“ wurde als Portal-Standard aktiviert.');
            return;
        }

        if (str_starts_with($key, 'theme:')) {
            $parts = explode(':', $key, 3);
            $slug = Style::cleanBaseTheme((string)($parts[1] ?? 'default'));
            $mode = ((string)($parts[2] ?? 'dark')) === 'light' ? 'light' : 'dark';
            if ($slug !== 'default' && !$app->hasTheme($slug)) {
                throw new \InvalidArgumentException('Theme „' . $slug . '“ ist nicht installiert.');
            }
            $app->styles()->setDefault(0);
            $cfg->save($app->db(), 'site_theme', $slug, 'design');
            if (in_array($slug, ['mynextgaming', 'mynextcms'], true)) {
                $cfg->save($app->db(), 'mng_theme_mode', $mode, 'design');
            }
            unset($_SESSION['_mnc_theme_choice']);
            $app->refreshActiveTheme();
            $app->auth()->audit($app->auth()->id(), 'acp.style_activated', ['key' => $key], $ip);
            $nice = match ($slug) {
                'mynextgaming' => $mode === 'light' ? 'mynextgamingV3 Hell' : 'mynextgamingV3',
                'mynextcms' => $mode === 'light' ? 'MyNextCMS Modern (Hell)' : 'MyNextCMS Modern (Dunkel)',
                default => $slug,
            };
            Session::flash('success', 'Design „' . $nice . '“ wurde als Portal-Standard aktiviert.');
            return;
        }

        throw new \InvalidArgumentException('Ungültige Design-Auswahl.');
    }

    /**
     * Erzeugt Vorbelegung für den Editor beim Klick auf „Editieren“ auf einem schreibgeschützten Standard-Design.
     *
     * @return array<string, mixed>|null
     */
    private function prefillFromDesignKey(string $key): ?array
    {
        if (str_starts_with($key, 'preset:')) {
            $pKey = Style::normalizePreset(substr($key, 7));
            $label = str_replace(' (Standard)', '', Style::PRESETS[$pKey] ?? $pKey);
            return [
                'id' => 0,
                'name' => 'Standard-Design ' . $label . ' (Eigen)',
                'base_theme' => 'default',
                'color_preset' => $pKey,
                'mng_mode' => 'dark',
                'portal_width' => 1120,
                'font_size_px' => 14,
                'vars' => [],
                'custom_css' => '',
                'is_default' => 0,
                'allow_user_switch' => 1,
            ];
        }

        if (str_starts_with($key, 'theme:')) {
            $parts = explode(':', $key, 3);
            $slug = Style::cleanBaseTheme((string)($parts[1] ?? 'default'));
            $mode = ((string)($parts[2] ?? 'dark')) === 'light' ? 'light' : 'dark';
            $nice = $slug === 'mynextgaming' ? ($mode === 'light' ? 'mynextgamingV3 Hell' : 'mynextgamingV3') : $slug;
            return [
                'id' => 0,
                'name' => $nice . ' (Eigen)',
                'base_theme' => $slug,
                'color_preset' => 'petrol',
                'mng_mode' => $mode,
                'portal_width' => 1120,
                'font_size_px' => 14,
                'vars' => [],
                'custom_css' => '',
                'is_default' => 0,
                'allow_user_switch' => 1,
            ];
        }

        return null;
    }

    /**
     * Exportiert das ausgewählte Design als vollständiges ZIP-Paket (design.json + kompletter Theme-Ordner & Assets)
     * bzw. als .mncstyle.json-Fallback, falls ZipArchive nicht verfügbar ist.
     */
    private function exportDesignByKey(string $key): Response
    {
        $app = $this->admin->app();
        $meta = null;

        if (str_starts_with($key, 'custom:')) {
            $st = $app->styles()->findById((int)substr($key, 7));
            if ($st === null) {
                throw new \InvalidArgumentException('Design nicht gefunden.');
            }
            $meta = [
                'format' => 'mynextcms-design',
                'export_version' => '1.0',
                'exported_at' => date('c'),
                'name' => (string)$st['name'],
                'slug' => (string)$st['slug'],
                'base_theme' => (string)$st['base_theme'],
                'color_preset' => (string)$st['color_preset'],
                'mng_mode' => (string)$st['mng_mode'],
                'portal_width' => (int)$st['portal_width'],
                'font_size_px' => (int)$st['font_size_px'],
                'vars' => is_array($st['vars'] ?? null) ? $st['vars'] : [],
                'custom_css' => (string)$st['custom_css'],
                'allow_user_switch' => !empty($st['allow_user_switch']),
            ];
        } elseif (str_starts_with($key, 'preset:')) {
            $pKey = Style::normalizePreset(substr($key, 7));
            $label = str_replace(' (Standard)', '', Style::PRESETS[$pKey] ?? $pKey);
            $meta = [
                'format' => 'mynextcms-design',
                'export_version' => '1.0',
                'exported_at' => date('c'),
                'name' => 'Standard-Design ' . $label,
                'slug' => 'standard-' . $pKey,
                'base_theme' => 'default',
                'color_preset' => $pKey,
                'mng_mode' => 'dark',
                'portal_width' => 1120,
                'font_size_px' => 14,
                'vars' => [],
                'custom_css' => '',
                'allow_user_switch' => true,
            ];
        } elseif (str_starts_with($key, 'theme:')) {
            $parts = explode(':', $key, 3);
            $slug = Style::cleanBaseTheme((string)($parts[1] ?? 'default'));
            $mode = ((string)($parts[2] ?? 'dark')) === 'light' ? 'light' : 'dark';
            $nice = $slug === 'mynextgaming' ? ($mode === 'light' ? 'mynextgamingV3 Hell' : 'mynextgamingV3') : $slug;
            $meta = [
                'format' => 'mynextcms-design',
                'export_version' => '1.0',
                'exported_at' => date('c'),
                'name' => $nice,
                'slug' => $slug . ($slug === 'mynextgaming' ? '-' . $mode : ''),
                'base_theme' => $slug,
                'color_preset' => 'petrol',
                'mng_mode' => $mode,
                'portal_width' => 1120,
                'font_size_px' => 14,
                'vars' => [],
                'custom_css' => '',
                'allow_user_switch' => true,
            ];
        }

        if ($meta === null) {
            throw new \InvalidArgumentException('Ungültige Design-Auswahl für den Export.');
        }

        $safeSlug = (string)preg_replace('/[^a-z0-9_\-]/i', '-', (string)$meta['slug']);
        $safeSlug = trim($safeSlug, '-') ?: 'design';
        $themeSlug = Style::cleanBaseTheme((string)$meta['base_theme']);
        $meta['theme_slug'] = $themeSlug;

        $jsonBody = (string)json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Vollständiges ZIP-Paket inkl. aller Theme- & Asset-Ordner
        if (class_exists(\ZipArchive::class)) {
            $tmpZip = tempnam(sys_get_temp_dir(), 'mnc_design_');
            if ($tmpZip !== false) {
                $zip = new \ZipArchive();
                if ($zip->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                    $fileCount = 0;
                    $themeDir = MNC_THEMES . '/' . $themeSlug;
                    if (is_dir($themeDir)) {
                        $fileCount += $this->addDirectoryToZip($zip, $themeDir, 'theme/' . $themeSlug);
                    }
                    $themeAssetsDir = MNC_ROOT . '/assets/themes/' . $themeSlug;
                    if (is_dir($themeAssetsDir)) {
                        $fileCount += $this->addDirectoryToZip($zip, $themeAssetsDir, 'assets/themes/' . $themeSlug);
                    }
                    $meta['includes_theme_files'] = $fileCount > 0;
                    $meta['theme_file_count'] = $fileCount;
                    $zip->addFromString(
                        'design.json',
                        (string)json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    );
                    $zip->close();

                    $zipBytes = (string)@file_get_contents($tmpZip);
                    @unlink($tmpZip);

                    if ($zipBytes !== '') {
                        return new Response($zipBytes, 200, [
                            'Content-Type' => 'application/zip',
                            'Content-Disposition' => 'attachment; filename="' . $safeSlug . '.mncdesign.zip"',
                            'Content-Length' => (string)strlen($zipBytes),
                            'Cache-Control' => 'no-store, private',
                        ]);
                    }
                }
                @unlink($tmpZip);
            }
        }

        // Fallback: reines JSON-Designprofil
        return new Response($jsonBody, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $safeSlug . '.mncstyle.json"',
            'Content-Length' => (string)strlen($jsonBody),
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function addDirectoryToZip(\ZipArchive $zip, string $sourceDir, string $zipPrefix): int
    {
        $realSrc = realpath($sourceDir);
        if ($realSrc === false || !is_dir($realSrc)) {
            return 0;
        }
        $normSrc = rtrim(str_replace('\\', '/', $realSrc), '/') . '/';
        $prefix = trim(str_replace('\\', '/', $zipPrefix), '/');
        $count = 0;

        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($realSrc, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $item) {
            /** @var \SplFileInfo $item */
            $baseName = $item->getFilename();
            if ($baseName === '' || str_starts_with($baseName, '.')) {
                continue;
            }
            $fullPath = str_replace('\\', '/', $item->getPathname());
            if (!str_starts_with($fullPath, $normSrc)) {
                continue;
            }
            $relPath = substr($fullPath, strlen($normSrc));
            $zipPath = $prefix . '/' . $relPath;
            if ($item->isDir()) {
                $zip->addEmptyDir($zipPath);
            } elseif ($item->isFile()) {
                $zip->addFile($item->getPathname(), $zipPath);
                $count++;
            }
        }
        return $count;
    }

    /**
     * Importiert eine hochgeladene oder auf dem Server liegende Design-Datei (.zip / .mncdesign.zip / .json / .mncstyle.json).
     *
     * @return array<string, mixed>
     */
    private function importDesignFromRequest(Request $request, bool $extractThemeFiles): array
    {
        $upload = $request->file('design_file');
        $serverPathInput = trim($request->postString('server_path'));

        $sourcePath = '';
        $origName = '';

        if ($upload !== null && isset($upload['tmp_name']) && (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $tmp = (string)$upload['tmp_name'];
            if ($tmp === '' || !is_file($tmp)) {
                throw new \InvalidArgumentException('Hochgeladene Design-Datei konnte nicht gelesen werden.');
            }
            if ((int)($upload['size'] ?? 0) > 15 * 1024 * 1024) {
                throw new \InvalidArgumentException('Die Design-Datei ist größer als das erlaubte Limit von 15 MB.');
            }
            $sourcePath = $tmp;
            $origName = strtolower(basename((string)($upload['name'] ?? 'design.zip')));
        } elseif ($serverPathInput !== '') {
            $cleanRel = ltrim(str_replace('\\', '/', $serverPathInput), '/');
            if ($cleanRel === '' || str_contains($cleanRel, '..') || str_contains($cleanRel, "\0")) {
                throw new \InvalidArgumentException('Ungültiger Serverpfad.');
            }
            if (!str_starts_with($cleanRel, 'storage/') && !str_starts_with($cleanRel, 'uploads/')) {
                throw new \InvalidArgumentException('Aus Sicherheitsgründen dürfen Server-Dateien nur aus storage/ oder uploads/ importiert werden.');
            }
            $candidate = realpath(MNC_ROOT . '/' . $cleanRel);
            $realStorage = realpath(MNC_STORAGE);
            $realUploads = realpath(MNC_UPLOADS);
            $allowed = false;
            if ($candidate !== false && is_file($candidate)) {
                $normCand = str_replace('\\', '/', $candidate);
                foreach ([$realStorage, $realUploads] as $base) {
                    if ($base !== false) {
                        $normBase = rtrim(str_replace('\\', '/', $base), '/') . '/';
                        if (str_starts_with($normCand, $normBase)) {
                            $allowed = true;
                            break;
                        }
                    }
                }
            }
            if (!$allowed || $candidate === false) {
                throw new \InvalidArgumentException('Die angegebene Server-Datei wurde nicht gefunden oder liegt außerhalb von storage/ bzw. uploads/.');
            }
            if ((int)@filesize($candidate) > 15 * 1024 * 1024) {
                throw new \InvalidArgumentException('Die Server-Datei ist größer als 15 MB.');
            }
            $sourcePath = $candidate;
            $origName = strtolower(basename($candidate));
        } else {
            throw new \InvalidArgumentException('Bitte wählen Sie eine Design-Datei (.zip oder .json) zum Hochladen aus oder geben Sie einen Serverpfad an.');
        }

        if (str_ends_with($origName, '.zip')) {
            return $this->importDesignZipFile($sourcePath, $extractThemeFiles);
        }
        if (str_ends_with($origName, '.json') || str_ends_with($origName, '.mncstyle')) {
            $rawJson = (string)@file_get_contents($sourcePath);
            return $this->importDesignJsonString($rawJson);
        }

        throw new \InvalidArgumentException('Nicht unterstütztes Dateiformat. Erlaubt sind .zip, .mncdesign.zip, .mncstyle.json oder .json.');
    }

    /**
     * @return array<string, mixed>
     */
    private function importDesignJsonString(string $rawJson, ?string $overrideThemeSlug = null): array
    {
        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('Die Design-JSON-Datei ist ungültig oder beschädigt.');
        }

        $name = trim((string)($decoded['name'] ?? 'Importiertes Design'));
        if ($name === '') {
            $name = 'Importiertes Design';
        }
        $baseTheme = $overrideThemeSlug !== null && $overrideThemeSlug !== ''
            ? Style::cleanBaseTheme($overrideThemeSlug)
            : Style::cleanBaseTheme((string)($decoded['base_theme'] ?? 'default'));

        $payload = [
            'name' => mb_substr($name, 0, 120),
            'base_theme' => $baseTheme,
            'color_preset' => Style::normalizePreset((string)($decoded['color_preset'] ?? 'petrol')),
            'mng_mode' => ((string)($decoded['mng_mode'] ?? 'dark')) === 'light' ? 'light' : 'dark',
            'portal_width' => max(900, min(1680, (int)($decoded['portal_width'] ?? 1120))),
            'font_size_px' => max(12, min(18, (int)($decoded['font_size_px'] ?? 14))),
            'vars' => is_array($decoded['vars'] ?? null) ? $decoded['vars'] : [],
            'custom_css' => (string)($decoded['custom_css'] ?? ''),
            'is_default' => false,
            'allow_user_switch' => array_key_exists('allow_user_switch', $decoded) ? !empty($decoded['allow_user_switch']) : true,
        ];

        $newId = $this->admin->app()->styles()->create($payload);
        return [
            'id' => $newId,
            'name' => $payload['name'],
            'theme_slug' => $baseTheme,
            'theme_files' => 0,
        ];
    }

    /**
     * Importiert ein komplettes Design-ZIP-Archiv (design.json + alle enthaltenen Theme- & Asset-Ordner).
     *
     * @return array<string, mixed>
     */
    private function importDesignZipFile(string $zipPath, bool $extractThemeFiles): array
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('Die PHP-Erweiterung ZipArchive ist auf diesem Server nicht aktiviert.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \InvalidArgumentException('Die ZIP-Datei konnte nicht geöffnet werden.');
        }

        $allowedExt = [
            'php', 'html', 'htm', 'css', 'js', 'svg',
            'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico',
            'woff', 'woff2', 'ttf', 'otf', 'json', 'txt', 'md',
        ];

        $designJsonRaw = null;
        $detectedThemeSlug = '';
        $themeEntries = [];
        $assetEntries = [];

        $numFiles = $zip->numFiles;
        if ($numFiles <= 0 || $numFiles > 500) {
            $zip->close();
            throw new \InvalidArgumentException('Ungültige ZIP-Datei (leer oder mehr als 500 Einträge).');
        }

        for ($i = 0; $i < $numFiles; $i++) {
            $entryName = str_replace('\\', '/', (string)$zip->getNameIndex($i));
            if ($entryName === '' || str_contains($entryName, "\0") || str_starts_with($entryName, '/') || str_contains($entryName, '..')) {
                $zip->close();
                throw new \InvalidArgumentException('Unsicherer Pfad im ZIP-Archiv erkannt (' . $entryName . ').');
            }
            if (str_ends_with($entryName, '/')) {
                continue;
            }
            $base = basename($entryName);
            if ($base === '' || str_starts_with($base, '.')) {
                continue;
            }
            if ($entryName === 'design.json') {
                $designJsonRaw = (string)$zip->getFromIndex($i);
                continue;
            }
            if (preg_match('#^theme/([a-z0-9][a-z0-9_\-]{0,47})/(.+)$#i', $entryName, $m) === 1) {
                $slug = strtolower($m[1]);
                $rel = $m[2];
                $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExt, true)) {
                    continue;
                }
                if ($detectedThemeSlug === '') {
                    $detectedThemeSlug = $slug;
                }
                if ($slug === $detectedThemeSlug) {
                    $themeEntries[] = ['index' => $i, 'rel' => $rel];
                }
                continue;
            }
            if (preg_match('#^assets/themes/([a-z0-9][a-z0-9_\-]{0,47})/(.+)$#i', $entryName, $m) === 1) {
                $slug = strtolower($m[1]);
                $rel = $m[2];
                $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
                if ($ext === 'php' || !in_array($ext, $allowedExt, true)) {
                    continue;
                }
                $assetEntries[] = ['index' => $i, 'slug' => $slug, 'rel' => $rel];
            }
        }

        $extractedCount = 0;
        $extractedSlug = '';

        // Core-Standardtheme 'default' niemals überschreiben; eigene/zusätzliche Themes komplett inkl. Unterordner entpacken
        if ($extractThemeFiles && $detectedThemeSlug !== '' && $detectedThemeSlug !== 'default' && $themeEntries !== []) {
            $targetBase = MNC_THEMES . '/' . $detectedThemeSlug;
            if (!is_dir($targetBase)) {
                @mkdir($targetBase, 0755, true);
            }
            foreach ($themeEntries as $te) {
                $dest = $targetBase . '/' . $te['rel'];
                $destDir = dirname($dest);
                if (!is_dir($destDir)) {
                    @mkdir($destDir, 0755, true);
                }
                $content = $zip->getFromIndex((int)$te['index']);
                if ($content !== false && @file_put_contents($dest, $content) !== false) {
                    $extractedCount++;
                }
            }
            foreach ($assetEntries as $ae) {
                if ((string)$ae['slug'] !== $detectedThemeSlug) {
                    continue;
                }
                $dest = MNC_ROOT . '/assets/themes/' . $detectedThemeSlug . '/' . $ae['rel'];
                $destDir = dirname($dest);
                if (!is_dir($destDir)) {
                    @mkdir($destDir, 0755, true);
                }
                $content = $zip->getFromIndex((int)$ae['index']);
                if ($content !== false && @file_put_contents($dest, $content) !== false) {
                    $extractedCount++;
                }
            }
            if ($extractedCount > 0) {
                $extractedSlug = $detectedThemeSlug;
            }
        }

        $zip->close();

        if ($designJsonRaw !== null && trim($designJsonRaw) !== '') {
            $res = $this->importDesignJsonString($designJsonRaw, $extractedSlug !== '' ? $extractedSlug : null);
            $res['theme_files'] = $extractedCount;
            if ($extractedSlug !== '') {
                $res['theme_slug'] = $extractedSlug;
            }
            return $res;
        }

        if ($extractedCount > 0 && $extractedSlug !== '') {
            $newId = $this->admin->app()->styles()->create([
                'name' => 'Theme ' . $extractedSlug,
                'base_theme' => $extractedSlug,
                'color_preset' => 'petrol',
                'mng_mode' => 'dark',
                'portal_width' => 1120,
                'font_size_px' => 14,
                'vars' => [],
                'custom_css' => '',
                'is_default' => false,
                'allow_user_switch' => true,
            ]);
            return [
                'id' => $newId,
                'name' => 'Theme ' . $extractedSlug,
                'theme_slug' => $extractedSlug,
                'theme_files' => $extractedCount,
            ];
        }

        throw new \InvalidArgumentException('Im ZIP-Archiv wurde weder eine design.json noch ein gültiger theme/<slug>/-Ordner gefunden.');
    }

    /**
     * @return array<string, array{slug: string, name: string, created_at: int}>
     */
    private function loadCustomTemplatePacks(): array
    {
        $raw = $this->admin->app()->config()->get('template_packs', []);
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $slug => $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $s = strtolower(trim((string)($entry['slug'] ?? $slug)));
            $n = trim((string)($entry['name'] ?? $s));
            if ($s !== '' && $n !== '' && preg_match('/^[a-z0-9][a-z0-9_\-]{0,47}$/', $s) === 1) {
                $out[$s] = ['slug' => $s, 'name' => $n, 'created_at' => (int)($entry['created_at'] ?? 0)];
            }
        }
        return $out;
    }

    /**
     * @param array<string, array{slug: string, name: string, created_at: int}> $packs
     */
    private function saveCustomTemplatePacks(array $packs): void
    {
        $app = $this->admin->app();
        $app->config()->save($app->db(), 'template_packs', $packs, 'design');
    }

    private function resolvePackStorageKey(string $pack, string $key): string
    {
        $cleanKey = ltrim(trim($key), '/');
        if (str_starts_with($pack, 'pack:')) {
            $slug = substr($pack, 5);
            $prefix = 'pack/' . $slug . '/';
            return str_starts_with($cleanKey, $prefix) ? $cleanKey : $prefix . $cleanKey;
        }
        return $cleanKey;
    }

    /**
     * Listet alle Vorlagen im gewählten Vorlagenpaket (Layout-Blöcke, eigene Vorlagenpakete oder Theme-Dateien).
     *
     * @param array<string, array<string, mixed>> $overrides
     * @return list<array{key: string, label: string, active: bool}>
     */
    private function listTemplatesForPack(string $pack, array $overrides, string $search = ''): array
    {
        $items = [];
        $q = mb_strtolower(trim($search));

        if ($pack === 'slots') {
            foreach (\MyNextCMS\Models\TemplateAndTeaser::SLOTS as $sKey => $sDef) {
                $hasOv = isset($overrides[$sKey]) && trim((string)$overrides[$sKey]['content_html']) !== '';
                $label = $sKey . ' — ' . $sDef['title'] . ($hasOv ? ' [Aktiv]' : '');
                if ($q === '' || str_contains(mb_strtolower($label), $q)) {
                    $items[] = ['key' => $sKey, 'label' => $label, 'active' => $hasOv];
                }
            }
            foreach ($overrides as $sKey => $ov) {
                $sKeyStr = (string)$sKey;
                if (isset(\MyNextCMS\Models\TemplateAndTeaser::SLOTS[$sKeyStr]) || str_starts_with($sKeyStr, 'pack/')) {
                    continue;
                }
                $title = (string)($ov['title'] ?? $sKeyStr);
                $label = $sKeyStr . ' — ' . $title . ' [Eigene Vorlage]';
                if ($q === '' || str_contains(mb_strtolower($label), $q)) {
                    $items[] = ['key' => $sKeyStr, 'label' => $label, 'active' => !empty($ov['is_active'])];
                }
            }
            return $items;
        }

        if (str_starts_with($pack, 'pack:')) {
            $prefix = 'pack/' . substr($pack, 5) . '/';
            foreach ($overrides as $sKey => $ov) {
                $sKeyStr = (string)$sKey;
                if (!str_starts_with($sKeyStr, $prefix)) {
                    continue;
                }
                $shortKey = substr($sKeyStr, strlen($prefix));
                $title = (string)($ov['title'] ?? $shortKey);
                $label = $shortKey . ($title !== '' && $title !== $shortKey ? ' — ' . $title : '');
                if ($q === '' || str_contains(mb_strtolower($label), $q)) {
                    $items[] = ['key' => $shortKey, 'label' => $label, 'active' => !empty($ov['is_active'])];
                }
            }
            usort($items, static fn(array $a, array $b): int => strnatcasecmp($a['key'], $b['key']));
            return $items;
        }

        $themeDirSlug = $pack === 'mynextgaming:light' ? 'mynextgaming' : Style::cleanBaseTheme($pack);
        $viewsDir = MNC_THEMES . '/' . $themeDirSlug . '/views';
        $realBase = realpath($viewsDir);
        if ($realBase === false || !is_dir($realBase)) {
            return [];
        }
        $normBase = rtrim(str_replace('\\', '/', $realBase), '/') . '/';
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($realBase, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $file) {
            /** @var \SplFileInfo $file */
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                continue;
            }
            $full = str_replace('\\', '/', $file->getPathname());
            if (!str_starts_with($full, $normBase)) {
                continue;
            }
            $rel = substr($full, strlen($normBase));
            $key = preg_replace('/\.php$/i', '', $rel) ?? $rel;
            if ($q === '' || str_contains(mb_strtolower($key), $q)) {
                $items[] = ['key' => $key, 'label' => $key, 'active' => true];
            }
        }
        usort($items, static fn(array $a, array $b): int => strnatcasecmp($a['key'], $b['key']));
        return $items;
    }

    /**
     * @param array<string, array<string, mixed>> $overrides
     * @return array<string, mixed>|null
     */
    private function loadTemplateForEdit(string $pack, string $key, array $overrides): ?array
    {
        if ($pack === 'slots') {
            if (!\MyNextCMS\Models\TemplateAndTeaser::isValidSlotKey($key)) {
                return null;
            }
            $slotDef = \MyNextCMS\Models\TemplateAndTeaser::SLOTS[$key] ?? null;
            $ov = $overrides[$key] ?? null;
            if ($slotDef === null && $ov === null) {
                return null;
            }
            return [
                'key' => $key,
                'title' => $ov !== null ? (string)$ov['title'] : (string)$slotDef['title'],
                'content' => $ov !== null ? (string)$ov['content_html'] : (string)($slotDef['default'] ?? ''),
                'is_active' => $ov !== null ? !empty($ov['is_active']) : true,
                'readonly' => false,
                'is_new' => false,
                'has_override' => $ov !== null,
                'desc' => $slotDef !== null ? (string)$slotDef['desc'] : 'Eigene benutzerdefinierte HTML-Vorlage (0 eval()).',
            ];
        }

        if (str_starts_with($pack, 'pack:')) {
            $storageKey = $this->resolvePackStorageKey($pack, $key);
            $ov = $overrides[$storageKey] ?? null;
            if ($ov === null) {
                return null;
            }
            return [
                'key' => $key,
                'title' => (string)($ov['title'] ?? $key),
                'content' => (string)($ov['content_html'] ?? ''),
                'is_active' => !empty($ov['is_active']),
                'readonly' => false,
                'is_new' => false,
                'has_override' => true,
                'desc' => 'Vorlage im eigenen Vorlagenpaket (' . $storageKey . ').',
            ];
        }

        $cleanKey = ltrim(str_replace('\\', '/', $key), '/');
        if ($cleanKey === '' || str_contains($cleanKey, '..') || str_contains($cleanKey, "\0")) {
            return null;
        }
        $themeDirSlug = $pack === 'mynextgaming:light' ? 'mynextgaming' : Style::cleanBaseTheme($pack);
        $viewsDir = MNC_THEMES . '/' . $themeDirSlug . '/views';
        $realBase = realpath($viewsDir);
        $realFile = realpath($viewsDir . '/' . $cleanKey . '.php');
        if ($realBase === false || $realFile === false || !is_file($realFile)) {
            return null;
        }
        $normBase = rtrim(str_replace('\\', '/', $realBase), '/') . '/';
        if (!str_starts_with(str_replace('\\', '/', $realFile), $normBase)) {
            return null;
        }
        return [
            'key' => $cleanKey,
            'title' => $themeDirSlug . '/' . $cleanKey . '.php',
            'content' => (string)@file_get_contents($realFile),
            'is_active' => true,
            'readonly' => true,
            'is_new' => false,
            'has_override' => false,
            'desc' => 'Schreibgeschützte Theme-Vorlagendatei (themes/' . $themeDirSlug . '/views/' . $cleanKey . '.php).',
        ];
    }

    private function exportSingleTemplate(string $pack, string $key): Response
    {
        $overrides = $this->admin->app()->templateTeaser()->listOverrides();
        $item = $this->loadTemplateForEdit($pack, $key, $overrides);
        if ($item === null) {
            throw new \InvalidArgumentException('Die ausgewählte Vorlage wurde nicht gefunden.');
        }

        $payload = [
            'format' => 'mynextcms-template',
            'export_version' => '1.0',
            'exported_at' => date('c'),
            'pack' => $pack,
            'slot_key' => (string)$item['key'],
            'title' => (string)$item['title'],
            'is_active' => !empty($item['is_active']),
            'content_html' => (string)$item['content'],
        ];
        $json = (string)json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $safe = (string)preg_replace('/[^a-z0-9_\-]/i', '_', (string)$item['key']);
        $safe = trim($safe, '_') ?: 'template';

        return new Response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $safe . '.mnctpl.json"',
            'Content-Length' => (string)strlen($json),
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function exportTemplatePackZip(string $pack): Response
    {
        $overrides = $this->admin->app()->templateTeaser()->listOverrides();
        $items = $this->listTemplatesForPack($pack, $overrides);
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('ZipArchive ist auf diesem Server nicht verfügbar.');
        }
        $tmpZip = tempnam(sys_get_temp_dir(), 'mnc_tpls_');
        if ($tmpZip === false) {
            throw new \RuntimeException('Temporäre Datei konnte nicht erstellt werden.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpZip);
            throw new \RuntimeException('ZIP-Archiv konnte nicht erstellt werden.');
        }
        foreach ($items as $it) {
            $loaded = $this->loadTemplateForEdit($pack, $it['key'], $overrides);
            if ($loaded === null) {
                continue;
            }
            if ($pack === 'slots' || str_starts_with($pack, 'pack:')) {
                $entry = [
                    'format' => 'mynextcms-template',
                    'export_version' => '1.0',
                    'pack' => $pack,
                    'slot_key' => (string)$loaded['key'],
                    'title' => (string)$loaded['title'],
                    'is_active' => !empty($loaded['is_active']),
                    'content_html' => (string)$loaded['content'],
                ];
                $zip->addFromString($loaded['key'] . '.mnctpl.json', (string)json_encode($entry, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            } else {
                $zip->addFromString($loaded['key'] . '.php', (string)$loaded['content']);
            }
        }
        $zip->close();
        $bytes = (string)@file_get_contents($tmpZip);
        @unlink($tmpZip);

        $safePack = (string)preg_replace('/[^a-z0-9_\-]/i', '-', $pack);
        return new Response($bytes, 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="vorlagen-' . $safePack . '.mnctemplates.zip"',
            'Content-Length' => (string)strlen($bytes),
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function importTemplateUpload(Request $request, string $targetPack = 'slots'): int
    {
        $upload = $request->file('template_file');
        if ($upload === null || (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException('Bitte wählen Sie eine Vorlagen-Datei (.mnctpl.json, .json oder .zip) aus.');
        }
        $tmp = (string)($upload['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            throw new \InvalidArgumentException('Hochgeladene Vorlagen-Datei konnte nicht gelesen werden.');
        }
        if ((int)($upload['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new \InvalidArgumentException('Vorlagen-Datei darf maximal 5 MB groß sein.');
        }
        $origName = strtolower(basename((string)($upload['name'] ?? '')));
        $tt = $this->admin->app()->templateTeaser();
        $self = $this;

        $importJsonOne = static function (string $raw) use ($tt, $self, $targetPack): bool {
            $dec = json_decode($raw, true);
            if (!is_array($dec) || empty($dec['slot_key'])) {
                return false;
            }
            $sKey = trim((string)$dec['slot_key']);
            $storageKey = $self->resolvePackStorageKey($targetPack, $sKey);
            if (!\MyNextCMS\Models\TemplateAndTeaser::isValidSlotKey($storageKey)) {
                return false;
            }
            $tt->saveOverride(
                $storageKey,
                (string)($dec['content_html'] ?? ''),
                array_key_exists('is_active', $dec) ? !empty($dec['is_active']) : true,
                isset($dec['title']) ? (string)$dec['title'] : null
            );
            return true;
        };

        if (str_ends_with($origName, '.zip')) {
            if (!class_exists(\ZipArchive::class)) {
                throw new \RuntimeException('ZipArchive ist nicht verfügbar.');
            }
            $zip = new \ZipArchive();
            if ($zip->open($tmp) !== true) {
                throw new \InvalidArgumentException('ZIP-Archiv konnte nicht geöffnet werden.');
            }
            $count = 0;
            for ($i = 0; $i < min($zip->numFiles, 200); $i++) {
                $en = (string)$zip->getNameIndex($i);
                if (!str_ends_with(strtolower($en), '.json') || str_contains($en, '..')) {
                    continue;
                }
                $raw = (string)$zip->getFromIndex($i);
                if ($importJsonOne($raw)) {
                    $count++;
                }
            }
            $zip->close();
            if ($count === 0) {
                throw new \InvalidArgumentException('Im ZIP-Archiv wurden keine gültigen .mnctpl.json-Vorlagen gefunden.');
            }
            return $count;
        }

        if (str_ends_with($origName, '.json') || str_ends_with($origName, '.mnctpl')) {
            $raw = (string)@file_get_contents($tmp);
            if (!$importJsonOne($raw)) {
                throw new \InvalidArgumentException('Ungültige Vorlagen-JSON-Datei (slot_key fehlt oder ist ungültig).');
            }
            return 1;
        }

        throw new \InvalidArgumentException('Erlaubte Formate: .mnctpl.json, .json oder .zip.');
    }
}
