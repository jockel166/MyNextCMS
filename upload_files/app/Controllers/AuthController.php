<?php
declare(strict_types=1);

namespace MyNextCMS\Controllers;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Auth;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Models\User;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Captcha;

/**
 * Frontend-Auth-Controller (Login, Logout, Registrierung, Double-Opt-In, Passwort-Reset).
 */
final class AuthController
{
    public function __construct(
        private readonly App $app
    ) {
    }

    public function login(Request $request): Response
    {
        if ($this->app->auth()->check()) {
            return Response::redirect('index.php?route=home');
        }

        $error = '';
        $identifier = '';
        $rememberMe = true;

        if ($request->isPost()) {
            $identifier = $request->postString('identifier');
            $password = (string)$request->post('password', '');
            $rememberMe = $request->postBool('remember_me');
            $result = $this->app->auth()->attemptLogin($identifier, $password, $request->clientIp());

            if ($result['ok']) {
                if ($rememberMe) {
                    Session::extendCookie(Session::PERSISTENT_LIFETIME, $request->isHttps());
                } else {
                    Session::clearPersistent();
                }
                $user = $result['user'];
                if ($this->app->config()->getBool('member_allow_design_switch', true)) {
                    $prefTheme = trim((string)($user['theme_override'] ?? ''));
                    if ($prefTheme !== '' && App::isValidThemeChoice($prefTheme)) {
                        $_SESSION['_mnc_theme_choice'] = $prefTheme;
                        $this->app->refreshActiveTheme();
                    }
                }
                Session::flash('success', $this->app->translator()->get('auth.login_success', [
                    'user' => (string)$user['username'],
                ]));
                return Response::redirect('index.php?route=home');
            }

            $error = (string)($result['error'] ?? 'Sie haben einen falschen Benutzernamen oder ein falsches Passwort eingegeben!');
        }

        return $this->app->renderPage('auth/login', [
            'pageTitle' => $this->app->translator()->get('auth.login_title'),
            'error' => $error,
            'identifier' => $identifier,
            'rememberMe' => $rememberMe,
            'registrationEnabled' => $this->app->config()->getBool('registration_enabled', true),
            'isDemoMode' => $this->app->isDemoMode(),
            'demoAccounts' => $this->app->demoAccounts(),
        ]);
    }

    /**
     * 1-Klick-Demo-Anmeldung für Demo-User / Demo-Admin (ausschließlich im demo_mode aktiv).
     */
    public function demoLogin(Request $request): Response
    {
        if (!$this->app->isDemoMode()) {
            return $this->app->renderError(404, 'Nicht gefunden', 'Diese Route ist nur im Demo-Modus verfügbar.');
        }

        $accountKey = strtolower($request->postString('account', 'user'));
        $goto = strtolower($request->postString('goto', ''));
        $result = $this->app->auth()->loginDemoAccount($accountKey);

        if (!$result['ok']) {
            Session::flash('danger', (string)($result['error'] ?? 'Demo-Anmeldung fehlgeschlagen.'));
            return Response::redirect('index.php?route=login');
        }

        $user = $result['user'];
        $roleHint = $this->app->auth()->can('acp.access')
            ? 'Sie können das gesamte Frontend und das Admin-CP im Nur-Lesen-Modus erkunden.'
            : 'Sie sind als Demo-Benutzer im Nur-Lesen-Modus angemeldet.';
        Session::flash('success', 'Willkommen, ' . (string)$user['username'] . '! ' . $roleHint);

        if ($goto === 'acp' && $this->app->auth()->can('acp.access')) {
            return Response::redirect('admin/index.php?route=dashboard');
        }
        return Response::redirect('index.php?route=home');
    }

    public function logout(Request $request): Response
    {
        $this->app->auth()->logout($request->clientIp());
        Session::flash('success', $this->app->translator()->get('auth.logout_success'));
        return Response::redirect('index.php?route=home');
    }

    public function register(Request $request): Response
    {
        $cfg = $this->app->config();
        $siteName = $cfg->getString('site_name', 'MyNextCMS');

        // Abschlussseite nach erfolgreicher Registrierung (PRG: ?route=register&done=1)
        if ($request->getString('done') === '1') {
            $doneMode = (string)Session::get('_mnc_reg_done', '');
            if (in_array($doneMode, ['email', 'admin', 'instant'], true)) {
                Session::remove('_mnc_reg_done');
                return $this->app->renderPage('auth/register', [
                    'pageTitle' => 'Registrierung erfolgreich',
                    'registrationEnabled' => true,
                    'registerStep' => 3,
                    'registerDoneMode' => $doneMode,
                    'error' => '',
                    'old' => [
                        'username' => '', 'email' => '', 'email_confirm' => '',
                        'gender' => '', 'birth_day' => 0, 'birth_month' => 0, 'birth_year' => 0, 'country_code' => '',
                    ],
                    'minNameLen' => 3,
                    'maxNameLen' => 50,
                    'minPwLen' => 8,
                    'allowGender' => true,
                    'allowBirthday' => true,
                    'countries' => User::COUNTRIES,
                    'captchaEnabled' => false,
                    'captchaProvider' => 'local',
                    'captchaChallenge' => null,
                    'captchaWidgetHtml' => '',
                    'siteName' => $siteName,
                    'siteEmail' => $cfg->getString('site_email', 'info@example.org'),
                    'siteUrl' => rtrim($this->app->baseUrl($request), '/'),
                    'rulesHtml' => '',
                    'privacyHtml' => '',
                ]);
            }
        }

        if ($this->app->auth()->check()) {
            return Response::redirect('index.php?route=account');
        }

        $enabled = $cfg->getBool('registration_enabled', true);
        $requireRules = $cfg->getBool('register_require_rules', true);
        $error = '';
        $step = (!$requireRules || ($request->getString('step') === '2' && Session::get('_mnc_reg_terms_accepted', false) === true)) ? 2 : 1;

        $old = [
            'username' => '',
            'email' => '',
            'email_confirm' => '',
            'gender' => '',
            'birth_day' => 0,
            'birth_month' => 0,
            'birth_year' => 0,
            'country_code' => '',
        ];

        if ($request->isPost() && $enabled) {
            $regStep = $request->postString('register_step');

            if ($regStep === 'accept_terms') {
                if ($request->postBool('accept_terms')) {
                    Session::set('_mnc_reg_terms_accepted', true);
                    return Response::redirect('index.php?route=register&step=2');
                }
                $error = 'Bitte akzeptieren Sie die Nutzungsbedingungen und bestätigen Sie die Kenntnisnahme der Datenschutzerklärung.';
                $step = 1;
            } else {
                $step = 2;

                // Einfacher Honeypot gegen Bots
                if ($request->postString('website_hp') !== '') {
                    Session::remove('_mnc_reg_terms_accepted');
                    Session::flash('success', $this->app->translator()->get('auth.register_check_mail'));
                    return Response::redirect('index.php?route=login');
                }

                $old['username'] = $request->postString('username');
                $old['email'] = $request->postString('email');
                $old['email_confirm'] = $request->post('email_confirm') !== null
                    ? $request->postString('email_confirm')
                    : $old['email'];
                $old['gender'] = $request->postString('gender');
                $old['birth_day'] = $request->postInt('birth_day', 0);
                $old['birth_month'] = $request->postInt('birth_month', 0);
                $old['birth_year'] = $request->postInt('birth_year', 0);
                $old['country_code'] = strtoupper($request->postString('country_code'));

                $password = (string)$request->post('password', '');
                $passwordConfirm = (string)$request->post('password_confirm', '');

                $birthday = '';
                if ($old['birth_day'] > 0 || $old['birth_month'] > 0 || $old['birth_year'] > 0) {
                    $maxYear = (int)date('Y');
                    if (
                        $old['birth_day'] >= 1
                        && $old['birth_month'] >= 1
                        && $old['birth_year'] >= 1900
                        && $old['birth_year'] <= $maxYear
                        && checkdate($old['birth_month'], $old['birth_day'], $old['birth_year'])
                    ) {
                        $birthday = sprintf('%04d-%02d-%02d', $old['birth_year'], $old['birth_month'], $old['birth_day']);
                    } else {
                        $error = 'Bitte geben Sie ein gültiges Geburtsdatum an oder lassen Sie alle drei Felder leer.';
                    }
                }

                if ($error === '' && $request->post('email_confirm') !== null) {
                    if (strtolower(trim($old['email'])) !== strtolower(trim($old['email_confirm']))) {
                        $error = 'Die eingegebenen E-Mail-Adressen stimmen nicht überein.';
                    }
                }

                if ($error === '' && $regStep === 'submit_form' && $this->app->captcha()->isEnabled()) {
                    if (!$this->app->captcha()->verify($request)) {
                        $error = 'Der eingegebene Sicherheitscode ist nicht korrekt. Bitte versuchen Sie es erneut.';
                    }
                }

                if ($error === '') {
                    $result = $this->app->auth()->register(
                        $old['username'],
                        $old['email'],
                        $password,
                        $passwordConfirm,
                        $request->clientIp(),
                        $this->app->baseUrl($request),
                        [
                            'gender' => $old['gender'],
                            'birthday' => $birthday,
                            'country_code' => $old['country_code'],
                        ]
                    );

                    if ($result['ok']) {
                        Session::remove('_mnc_reg_terms_accepted');
                        if (!empty($result['requires_admin_activation'])) {
                            $doneMode = 'admin';
                        } elseif (!empty($result['requires_activation'])) {
                            $doneMode = 'email';
                        } else {
                            $doneMode = 'instant';
                            $newUid = (int)($result['user_id'] ?? 0);
                            if ($newUid > 0) {
                                Session::regenerate();
                                Security::rotateCsrfToken();
                                Session::set(Auth::SESSION_USER_KEY, $newUid);
                                $this->app->users()->touchActivity($newUid, true);
                            }
                        }
                        Session::set('_mnc_reg_done', $doneMode);
                        return Response::redirect('index.php?route=register&done=1');
                    }

                    $error = (string)($result['error'] ?? 'Registrierung fehlgeschlagen.');
                }
            }
        }

        $captchaEnabled = $this->app->captcha()->isEnabled();
        $captchaProvider = $this->app->captcha()->provider();
        $captchaChallenge = ($step === 2 && $enabled && $captchaEnabled && $captchaProvider === 'local')
            ? $this->app->captcha()->generateCodeChallenge(6)
            : null;
        $captchaWidgetHtml = ($step === 2 && $enabled && $captchaEnabled && $captchaProvider !== 'local')
            ? $this->app->captcha()->renderWidget()
            : '';

        $rawRules = trim($cfg->getString('legal_rules', ''));
        $rawPrivacy = trim($cfg->getString('legal_privacy', ''));

        return $this->app->renderPage('auth/register', [
            'pageTitle' => !$enabled
                ? 'Registrierung nicht möglich'
                : ($step === 1
                    ? 'Nutzungsbedingungen & Datenschutz'
                    : $this->app->translator()->get('auth.register_title')),
            'registrationEnabled' => $enabled,
            'registerStep' => $step,
            'error' => $error,
            'old' => $old,
            'minNameLen' => max(2, min(20, $cfg->getInt('member_name_min', 3))),
            'maxNameLen' => max(3, min(64, $cfg->getInt('member_name_max', 50))),
            'minPwLen' => max(6, min(32, $cfg->getInt('register_min_password_len', 8))),
            'allowGender' => $cfg->getBool('member_allow_gender', true),
            'allowBirthday' => $cfg->getBool('member_allow_birthday', true),
            'countries' => User::COUNTRIES,
            'captchaEnabled' => $captchaEnabled,
            'captchaProvider' => $captchaProvider,
            'captchaChallenge' => $captchaChallenge,
            'captchaWidgetHtml' => $captchaWidgetHtml,
            'siteName' => $cfg->getString('site_name', 'MyNextCMS'),
            'siteEmail' => $cfg->getString('site_email', 'info@example.org'),
            'siteUrl' => rtrim($this->app->baseUrl($request), '/'),
            'rulesHtml' => $rawRules !== '' ? Bbcode::toHtml($rawRules) : '',
            'privacyHtml' => $rawPrivacy !== '' ? Bbcode::toHtml($rawPrivacy) : '',
        ]);
    }

    /**
     * Liefert ein frisch erzeugtes lokales Zeichen-Captcha als PNG (für „Neu laden“-Button / Klick auf Grafik).
     */
    public function captchaImage(Request $request): Response
    {
        $challenge = $this->app->captcha()->generateCodeChallenge(6);
        if ($challenge['png'] === '') {
            return new Response('', 204, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
        return new Response($challenge['png'], 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function activate(Request $request): Response
    {
        $token = $request->getString('token');
        $result = $this->app->auth()->activateAccount($token, $request->clientIp());

        if ($result['ok']) {
            Session::flash('success', $this->app->translator()->get('auth.register_activated'));
            return Response::redirect('index.php?route=login');
        }

        Session::flash('danger', (string)($result['error'] ?? 'Aktivierung fehlgeschlagen.'));
        return Response::redirect('index.php?route=login');
    }

    public function forgotPassword(Request $request): Response
    {
        if ($this->app->auth()->check()) {
            return Response::redirect('index.php?route=account');
        }

        if ($request->getString('sent') === '1' && Session::get('_mnc_pw_reset_sent', false) === true) {
            Session::remove('_mnc_pw_reset_sent');
            return $this->app->renderPage('auth/forgot_password', [
                'pageTitle' => 'Passwort anfordern',
                'error' => '',
                'email' => '',
                'resetSent' => true,
                'captchaEnabled' => false,
                'captchaProvider' => 'local',
                'captchaChallenge' => null,
                'captchaWidgetHtml' => '',
            ]);
        }

        $error = '';
        $email = '';
        $captchaEnabled = $this->app->captcha()->isEnabled();

        if ($request->isPost()) {
            $email = $request->postString('email');

            if ($captchaEnabled && !$this->app->captcha()->verify($request)) {
                $error = 'Der eingegebene Sicherheitscode ist nicht korrekt. Bitte versuchen Sie es erneut.';
            } else {
                $result = $this->app->auth()->requestPasswordReset(
                    $email,
                    $request->clientIp(),
                    $this->app->baseUrl($request)
                );

                if ($result['ok']) {
                    Session::set('_mnc_pw_reset_sent', true);
                    return Response::redirect('index.php?route=forgot-password&sent=1');
                }

                $error = (string)($result['error'] ?? 'Anfrage fehlgeschlagen.');
            }
        }

        $captchaProvider = $this->app->captcha()->provider();
        $captchaChallenge = ($captchaEnabled && $captchaProvider === 'local')
            ? $this->app->captcha()->generateCodeChallenge(6)
            : null;
        $captchaWidgetHtml = ($captchaEnabled && $captchaProvider !== 'local')
            ? $this->app->captcha()->renderWidget()
            : '';

        return $this->app->renderPage('auth/forgot_password', [
            'pageTitle' => 'Passwort anfordern',
            'error' => $error,
            'email' => $email,
            'resetSent' => false,
            'captchaEnabled' => $captchaEnabled,
            'captchaProvider' => $captchaProvider,
            'captchaChallenge' => $captchaChallenge,
            'captchaWidgetHtml' => $captchaWidgetHtml,
        ]);
    }

    public function resetPassword(Request $request): Response
    {
        $token = $request->isPost() ? $request->postString('token') : $request->getString('token');
        $error = '';

        if ($request->isPost()) {
            $newPass = (string)$request->post('password', '');
            $confirm = (string)$request->post('password_confirm', '');
            $result = $this->app->auth()->resetPassword($token, $newPass, $confirm, $request->clientIp());

            if ($result['ok']) {
                Session::flash('success', $this->app->translator()->get('auth.reset_done'));
                return Response::redirect('index.php?route=login');
            }

            $error = (string)($result['error'] ?? 'Passwort konnte nicht zurückgesetzt werden.');
        }

        return $this->app->renderPage('auth/reset_password', [
            'pageTitle' => $this->app->translator()->get('auth.reset_title'),
            'token' => $token,
            'error' => $error,
        ]);
    }
}
