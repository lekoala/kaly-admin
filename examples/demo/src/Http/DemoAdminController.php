<?php

declare(strict_types=1);

namespace Demo\Http;

use Demo\Auth\DemoUser;
use Kaly\Admin\AdminController;
use Kaly\Http\Exception\ForbiddenException;

/**
 * The demo's own base for admin controllers: kaly-admin's HTTP helpers plus
 * the application context they cannot know, the signed-in user and its
 * tenant. It lives outside the controller directory, so convention routing
 * never sees it.
 */
abstract class DemoAdminController extends AdminController
{
    /**
     * The guard has already authenticated; this keeps a misconfigured
     * identity from silently reading another tenant's records.
     */
    protected function user(): DemoUser
    {
        $principal = $this->ctx()->auth()->principal();
        if (!$principal instanceof DemoUser) {
            throw new ForbiddenException();
        }

        return $principal;
    }

    protected function tenant(): string
    {
        return $this->user()->tenant;
    }
}
