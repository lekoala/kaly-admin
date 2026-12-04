<?php

declare(strict_types=1);

namespace Demo\Http;

use Admin\Controller\IndexController;
use Demo\Auth\DemoUsers;
use Demo\I18n\PreferredLocale;
use Kaly\Auth\SessionAuthentication;
use Kaly\Core\AbstractController;
use Kaly\Http\Exception\RedirectException;
use Kaly\I18n\TranslatorInterface;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Demo-only sign-in: pick a fixture principal. No passwords, never reusable.
 */
final class LoginController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly DemoUsers $users,
        private readonly SessionAuthentication $sessionAuth,
        private readonly TranslatorInterface $translator,
    ) {
        parent::__construct($request);
    }

    public function form(): View
    {
        return View::of('login', ['users' => $this->users->all()]);
    }

    public function submit(): View
    {
        $body = $this->request->getParsedBody();
        $id = is_array($body) && is_string($body['user'] ?? null) ? $body['user'] : '';
        $user = $this->users->find($id);

        if ($user === null) {
            return View::of(
                'login',
                [
                    'users' => $this->users->all(),
                    'error' => $this->translator->translate('login.unknown_user', locale: $this->ctx()->locale()),
                ],
                status: 422,
            );
        }

        $ctx = $this->ctx();
        $this->sessionAuth->login($ctx->session(), $ctx->auth(), $user->id, $user, $user->permissions);

        throw new RedirectException(
            $this->ctx()->urlFor([IndexController::class, 'index']),
            RedirectException::OTHER_REDIRECT,
        );
    }

    /**
     * Store the interface language for this session. Unknown values are
     * ignored, so the browser's preference keeps applying.
     */
    public function language(): never
    {
        $body = $this->request->getParsedBody();
        $locale = is_array($body) && is_string($body['locale'] ?? null) ? $body['locale'] : '';
        if (in_array($locale, PreferredLocale::LOCALES, true)) {
            $this->ctx()->session()->set(PreferredLocale::SESSION_KEY, $locale);
        }

        $this->redirectToRoute('login:form');
    }

    public function logout(): never
    {
        $ctx = $this->ctx();
        $this->sessionAuth->logout($ctx->session(), $ctx->auth());

        $this->redirectToRoute('login:form');
    }
}
