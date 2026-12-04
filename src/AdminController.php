<?php

declare(strict_types=1);

namespace Kaly\Admin;

use BackedEnum;
use Kaly\Admin\Form\FormContext;
use Kaly\Core\AbstractController;
use Kaly\Core\Feedback\Message;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\Exception\RedirectException;
use Kaly\Http\Input\InputResult;
use Kaly\Http\Input\RequestInput;
use Kaly\I18n\LocalizedTranslator;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Optional base for admin controllers: the HTTP plumbing of an admin page as
 * protected helpers over Kaly's own primitives. It holds no business rule;
 * permissions, lookups and operations stay in the application.
 *
 * Every helper is protected on purpose: public methods are routable actions.
 */
abstract class AdminController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        protected readonly AdminServices $admin,
    ) {
        parent::__construct($request);
    }

    /**
     * The translator in the locale of this request.
     */
    protected function i18n(): LocalizedTranslator
    {
        return new LocalizedTranslator($this->admin->translator, $this->ctx()->locale());
    }

    /**
     * Deny unless the principal has the permission. Call it in every handler
     * that needs it, not only where its link is shown.
     */
    protected function requirePermission(string|BackedEnum $permission): void
    {
        if (!$this->ctx()->auth()->allows($permission)) {
            throw new ForbiddenException();
        }
    }

    /**
     * Map the request onto an input DTO without throwing.
     *
     * @template T of RequestInput
     * @param class-string<T> $class
     * @return InputResult<T>
     */
    protected function input(string $class): InputResult
    {
        return $this->admin->inputs->mapResult($this->request, $class);
    }

    /**
     * A form context posting to a controller action of this request.
     *
     * @param string|array<mixed> $action [Controller::class, 'action']
     * @param array<array-key,mixed> $params Action arguments, in order
     */
    protected function formContext(string|array $action, array $params = []): FormContext
    {
        return $this->admin->forms->context($this->ctx(), $action, $params);
    }

    /**
     * A page in the admin shell. Feedback messages are not added: pass
     * messages() explicitly where a page shows them.
     *
     * @param array<string,mixed> $data
     */
    protected function view(string $template, array $data = [], int $status = 200): View
    {
        return View::of($template, ['shell' => $this->admin->shell, ...$data], $status);
    }

    /**
     * Consume the feedback messages stored for this session.
     *
     * @return list<Message>
     */
    protected function messages(): array
    {
        return $this->admin->flash->consume($this->ctx()->session());
    }

    /**
     * Keep messages for the next page this session renders.
     */
    protected function flash(Message ...$messages): void
    {
        $this->admin->flash->add($this->ctx()->session(), ...$messages);
    }

    /**
     * 303 to a controller action, the usual end of a successful POST.
     *
     * @param string|array<mixed> $handler [Controller::class, 'action']
     * @param array<array-key,mixed> $params Action arguments, in order
     */
    protected function redirectFor(string|array $handler, array $params = []): never
    {
        throw new RedirectException($this->ctx()->urlFor($handler, $params), RedirectException::OTHER_REDIRECT);
    }
}
