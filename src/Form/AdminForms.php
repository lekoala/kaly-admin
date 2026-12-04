<?php

declare(strict_types=1);

namespace Kaly\Admin\Form;

use Kaly\Core\HttpContext;
use Kaly\Core\ViolationMessageResolver;
use Kaly\Forms\Action\SubmitAction;
use Kaly\Forms\Fields;
use Kaly\Forms\Form;
use Kaly\Forms\FormError;
use Kaly\Forms\FormFactory;
use Kaly\Forms\FormState;
use Kaly\Forms\Node\FormNode;
use Kaly\Http\Csrf\Csrf;
use Kaly\I18n\LocalizedTranslator;
use Kaly\I18n\TranslatorInterface;
use Kaly\Validation\Violation;

/**
 * Builds the POST forms of an admin page from kaly-forms parts. It adds what
 * every admin form repeats: the CSRF field and token, the state after a
 * refused submission, translated violations and a default submit button.
 *
 * Stateless: everything request-specific arrives in the FormContext.
 */
final readonly class AdminForms
{
    public function __construct(
        private FormFactory $forms,
        private Fields $fields,
        private Csrf $csrf,
        private TranslatorInterface $translator,
    ) {}

    /**
     * A context for the current request, posting to a controller action.
     *
     * @param string|array<mixed> $action [Controller::class, 'action'], as HttpContext::urlFor()
     * @param array<array-key,mixed> $params Action arguments, in order
     */
    public function context(HttpContext $ctx, string|array $action, array $params = []): FormContext
    {
        return new FormContext(
            new LocalizedTranslator($this->translator, $ctx->locale()),
            $ctx->urlFor($action, $params),
            $this->csrf->token($ctx->session()),
        );
    }

    /**
     * A POST form showing $values, or the refused submission of $context.
     *
     * The keys of $values are the only submitted values shown again: pass
     * exactly the form's fields. A field the submission omits keeps its
     * initial value. The CSRF token always comes from the context, never from
     * the submission.
     *
     * @param list<FormNode> $children
     * @param array<string,string|int|float|bool|null> $values Initial values, by field name
     * @param string|null $submit Submit label; the catalog's "Save" by default
     */
    public function post(
        FormContext $context,
        string $name,
        array $children,
        array $values,
        ?string $submit = null,
    ): Form {
        return $this->forms->create(
            name: $name,
            action: $context->action,
            children: [...$children, $this->fields->hidden(Csrf::FIELD)],
            actions: [new SubmitAction('save', $submit ?? $context->i18n->translate('form.save', domain: 'admin'))],
        )->withState($this->state($context, $values));
    }

    /**
     * @param array<string,string|int|float|bool|null> $values
     */
    private function state(FormContext $context, array $values): FormState
    {
        foreach ($values as $field => $initial) {
            $values[$field] = self::scalar($context->submitted[$field] ?? null) ?? $initial;
        }

        $messages = new ViolationMessageResolver($context->i18n);
        $errors = array_map(
            static fn(Violation $violation): FormError => new FormError(
                $messages->resolve($violation),
                $violation->field,
                $violation->code,
            ),
            $context->violations,
        );

        return FormState::from(values: [...$values, Csrf::FIELD => $context->csrfToken], errors: [
            ...$errors,
            ...$context->errors,
        ]);
    }

    private static function scalar(mixed $value): string|int|float|null
    {
        return is_string($value) || is_int($value) || is_float($value) ? $value : null;
    }
}
