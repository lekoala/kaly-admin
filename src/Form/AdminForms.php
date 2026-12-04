<?php

declare(strict_types=1);

namespace Kaly\Admin\Form;

use InvalidArgumentException;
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
 *
 * @psalm-type FieldValue = string|int|float|bool|null|array<array-key,string|int|float|bool>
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
     * After a refused submission, the form shows what was submitted:
     *
     * - only the fields named in $values: anything else submitted is dropped;
     * - a submitted value as it was sent (an empty string, "0", false, null or
     *   a list of choices), unless it is nested deeper than one list, which
     *   falls back to the initial value;
     * - a field the browser does not send (an unchecked checkbox, an empty
     *   multiple select) takes its $absent value, otherwise its initial value;
     * - the CSRF token of the context, never the submitted one.
     *
     * @param list<FormNode> $children
     * @param array<string,FieldValue> $values Initial values, by field name
     * @param array<string,FieldValue> $absent Values of fields a browser omits when empty, eg: ['enabled' => false, 'roles' => []]
     * @param string|null $submit Submit label; the catalog's "Save" by default
     */
    public function post(
        FormContext $context,
        string $name,
        array $children,
        array $values,
        array $absent = [],
        ?string $submit = null,
    ): Form {
        $unknown = array_diff_key($absent, $values);
        if ($unknown !== []) {
            throw new InvalidArgumentException(sprintf(
                'Form "%s": absent values for fields it does not show: %s',
                $name,
                implode(', ', array_keys($unknown)),
            ));
        }

        return $this->forms->create(
            name: $name,
            action: $context->action,
            children: [...$children, $this->fields->hidden(Csrf::FIELD)],
            actions: [new SubmitAction('save', $submit ?? $context->i18n->translate('form.save', domain: 'admin'))],
        )->withState($this->state($context, $values, $absent));
    }

    /**
     * @param array<string,FieldValue> $values
     * @param array<string,FieldValue> $absent
     */
    private function state(FormContext $context, array $values, array $absent): FormState
    {
        $submitted = $context->submitted;
        if ($submitted !== null) {
            foreach ($values as $field => $initial) {
                $values[$field] = match (true) {
                    !array_key_exists($field, $submitted) => array_key_exists($field, $absent)
                        ? $absent[$field]
                        : $initial,
                    self::isFieldValue($submitted[$field]) => $submitted[$field],
                    default => $initial,
                };
            }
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

    /**
     * @psalm-assert-if-true FieldValue $value
     */
    private static function isFieldValue(mixed $value): bool
    {
        if ($value === null || is_scalar($value)) {
            return true;
        }

        return is_array($value) && count(array_filter($value, is_scalar(...))) === count($value);
    }
}
