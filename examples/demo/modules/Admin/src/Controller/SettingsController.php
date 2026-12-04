<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\Permission;
use Demo\Forms\FormErrors;
use Demo\I18n\Feedback;
use Demo\Settings\SettingsForm;
use Demo\Settings\SettingsInput;
use Demo\Settings\SettingsRepository;
use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\Core\Feedback\Flash;
use Kaly\Core\Feedback\Message;
use Kaly\Forms\FormState;
use Kaly\Http\Csrf\Csrf;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\Exception\RedirectException;
use Kaly\Http\Input\InputMapperInterface;
use Kaly\Http\Input\InputResult;
use Kaly\I18n\LocalizedTranslator;
use Kaly\I18n\TranslatorInterface;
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
        private readonly Flash $flash,
        private readonly TranslatorInterface $translator,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        $this->requireUpdate();

        return $this->renderForm($this->settings->all(), null, 200);
    }

    public function indexPost(): View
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

        $input = $result->require();

        $this->settings->set('siteName', $input->siteName);
        $this->settings->set('supportEmail', $input->supportEmail);
        $this->settings->set('itemsPerPage', (string) $input->itemsPerPage);

        $this->flash->add($this->ctx()->session(), Message::success(Feedback::SettingsSaved));
        throw new RedirectException($this->ctx()->urlFor([self::class, 'index']), RedirectException::OTHER_REDIRECT);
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
                'form' => $this->form->create(
                    $this->i18n(),
                    $this->ctx()->urlFor([self::class, 'indexPost']),
                    $token,
                    $values,
                    $state,
                ),
                'messages' => $this->flash->consume($this->ctx()->session()),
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
        if (!$this->ctx()->auth()->allows(Permission::SettingsUpdate)) {
            throw new ForbiddenException();
        }
    }

    private function csrfToken(): string
    {
        return $this->csrf->token($this->ctx()->session());
    }

    private function i18n(): LocalizedTranslator
    {
        return new LocalizedTranslator($this->translator, $this->ctx()->locale());
    }
}
