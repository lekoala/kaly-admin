<?php

declare(strict_types=1);

namespace Kaly\Admin;

use Kaly\Admin\Form\AdminForms;
use Kaly\Core\Feedback\Flash;
use Kaly\Http\Input\InputMapperInterface;
use Kaly\I18n\TranslatorInterface;

/**
 * The shared services AdminController needs, as one constructor dependency.
 * All of them are stateless; nothing here belongs to a request.
 */
final readonly class AdminServices
{
    public function __construct(
        public Shell $shell,
        public Flash $flash,
        public AdminForms $forms,
        public InputMapperInterface $inputs,
        public TranslatorInterface $translator,
    ) {}
}
