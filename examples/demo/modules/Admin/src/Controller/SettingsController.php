<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\Permission;
use Demo\Http\DemoAdminController;
use Demo\I18n\Feedback;
use Demo\Settings\SettingsForm;
use Demo\Settings\SettingsInput;
use Demo\Settings\SettingsRepository;
use Kaly\Admin\AdminServices;
use Kaly\Admin\Form\FormContext;
use Kaly\Core\Feedback\Message;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * A custom settings page. It uses the shared shell and kaly-forms, with no
 * Resource subclass or admin-specific settings abstraction.
 */
final class SettingsController extends DemoAdminController
{
    public function __construct(
        ServerRequestInterface $request,
        AdminServices $admin,
        private readonly SettingsRepository $settings,
        private readonly SettingsForm $form,
    ) {
        parent::__construct($request, $admin);
    }

    public function index(): View
    {
        $this->requirePermission(Permission::SettingsUpdate);

        return $this->page($this->formContext([self::class, 'indexPost']));
    }

    public function indexPost(): View
    {
        $this->requirePermission(Permission::SettingsUpdate);
        $result = $this->input(SettingsInput::class);

        if (!$result->isValid()) {
            return $this->page($this->formContext([self::class, 'indexPost'])->withSubmission($result));
        }

        $input = $result->require();
        $this->settings->set('siteName', $input->siteName);
        $this->settings->set('supportEmail', $input->supportEmail);
        $this->settings->set('itemsPerPage', (string) $input->itemsPerPage);

        $this->flash(Message::success(Feedback::SettingsSaved));
        $this->redirectFor([self::class, 'index']);
    }

    private function page(FormContext $context): View
    {
        return $this->view(
            '@app-admin/settings',
            ['form' => $this->form->create($context, $this->settings->all()), 'messages' => $this->messages()],
            $context->status,
        );
    }
}
