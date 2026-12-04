<?php

declare(strict_types=1);

namespace Kaly\Admin\Form;

use Kaly\Forms\FormError;
use Kaly\Http\Input\InputResult;
use Kaly\Http\Input\RequestInput;
use Kaly\I18n\LocalizedTranslator;
use Kaly\Validation\Violation;

/**
 * What one request contributes to a form: the translator in the request
 * locale, the submission URL, the CSRF token of the current session and, after
 * a refused POST, the submission and any extra errors.
 *
 * It is a request-local value. Build it per request (AdminForms::context() or
 * AdminController::formContext()) and pass it to a shared form definition;
 * never keep it in a service.
 */
final readonly class FormContext
{
    /**
     * @param array<string,mixed>|null $submitted Raw submitted values; null until a submission is refused
     * @param list<Violation> $violations
     * @param list<FormError> $errors Errors the input DTO cannot know, such as a duplicate key
     */
    public function __construct(
        public LocalizedTranslator $i18n,
        public string $action,
        #[\SensitiveParameter]
        public string $csrfToken,
        public ?array $submitted = null,
        public array $violations = [],
        public array $errors = [],
        public int $status = 200,
    ) {}

    /**
     * The same context, re-rendering a refused submission. The status is
     * Kaly's: 400 when the input could not be mapped, 422 when it was refused,
     * and 422 for extra errors on an otherwise valid input.
     *
     * @template T of RequestInput
     * @param InputResult<T> $result
     */
    public function withSubmission(InputResult $result, FormError ...$errors): self
    {
        return new self(
            $this->i18n,
            $this->action,
            $this->csrfToken,
            $result->values(),
            $result->validation()->violations(),
            array_values($errors),
            $result->status() ?? ($errors === [] ? 200 : 422),
        );
    }
}
