<?php

declare(strict_types=1);

namespace Demo\Http;

use Demo\Auth\Permission;
use Demo\Forms\FormErrors;
use Demo\Settings\SettingsForm;
use Demo\Settings\SettingsInput;
use Demo\Settings\SettingsRepository;
use Kaly\Admin\Flash;
use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\Forms\FormState;
use Kaly\Http\Csrf\Csrf;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\Input\InputMapperInterface;
use Kaly\Http\Input\InputResult;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * A custom settings page. It uses the shared shell and kaly-forms, with no
 * Resource subclass or admin-specific settings abstraction.
 */
final class SettingsController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly Shell $shell,
        private readonly SettingsRepository $settings,
        private readonly SettingsForm $form,
        private readonly InputMapperInterface $inputs,
        private readonly FormErrors $formErrors,
        private readonly Csrf $csrf,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        $this->requireUpdate();

        return $this->renderForm($this->settings->all(), null, 200);
    }

    public function save(): View
    {
        $this->requireUpdate();
        $result = $this->inputs->mapResult($this->request, SettingsInput::class);
        $token = $this->csrfToken();

        if (!$result->isValid()) {
            $values = $this->submittedValues($result, $this->settings->all());
            $state = FormState::from(
                values: [...$values, '_csrf' => $token],
                errors: $this->formErrors->fromValidation($result->validation(), $this->ctx()->locale()),
            );

            return $this->renderForm($values, $state, 422);
        }

        /** @var SettingsInput $input */
        $input = $result->require();

        $this->settings->set('siteName', $input->siteName);
        $this->settings->set('supportEmail', $input->supportEmail);
        $this->settings->set('itemsPerPage', (string) $input->itemsPerPage);

        $this->flash()->add('success', 'Settings saved.');
        $this->redirectToRoute('admin:settings');
    }

    /**
     * @param array<string,string> $values
     */
    private function renderForm(array $values, ?FormState $state, int $status): View
    {
        $token = $this->csrfToken();

        return View::of(
            'admin/settings',
            [
                'shell' => $this->shell,
                'form' => $this->form->create($this->ctx()->url('admin:settings:save'), $token, $values, $state),
                'messages' => $this->flash()->take(),
            ],
            $status,
        );
    }

    /**
     * @param array<string,string> $stored
     * @return array<string,string>
     */
    private function submittedValues(InputResult $result, array $stored): array
    {
        $values = $result->values();
        $submitted = static fn(string $key, string $default): string => is_string($values[$key] ?? null)
            ? $values[$key]
            : $default;

        return [
            'siteName' => $submitted('siteName', $stored['siteName'] ?? ''),
            'supportEmail' => $submitted('supportEmail', $stored['supportEmail'] ?? ''),
            'itemsPerPage' => $submitted('itemsPerPage', $stored['itemsPerPage'] ?? '10'),
        ];
    }

    private function requireUpdate(): void
    {
        if (!$this->ctx()->auth()->allows(Permission::SETTINGS_UPDATE)) {
            throw new ForbiddenException();
        }
    }

    private function csrfToken(): string
    {
        return $this->csrf->token($this->ctx()->session());
    }

    private function flash(): Flash
    {
        return new Flash($this->ctx()->session());
    }
}
