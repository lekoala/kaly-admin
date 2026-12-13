<?php

declare(strict_types=1);

use Demo\Auth\ResolveUser;
use Demo\Http\LoginController;
use Demo\I18n\PreferredLocale;
use Kaly\Core\Middleware\CsrfMiddleware;
use Kaly\Core\ModuleConfig;
use Kaly\Di\Definitions;
use Kaly\Router\Routes;

/**
 * Demo-only sign-in, outside the guarded admin scope (Kaly has no `except()`).
 */
return static function (ModuleConfig $module, Definitions $di): void {
    $module
        ->mount('/')
        ->withoutConventionRouting()
        ->middleware(ResolveUser::class, PreferredLocale::class, CsrfMiddleware::class)
        ->routes(static function (Routes $routes): void {
            $routes->get('/', [LoginController::class, 'form'])->name('form');
            $routes->post('/', [LoginController::class, 'submit'])->name('submit');
            $routes->post('/logout', [LoginController::class, 'logout'])->name('logout');
            $routes->post('/language', [LoginController::class, 'language'])->name('language');
        });
};
