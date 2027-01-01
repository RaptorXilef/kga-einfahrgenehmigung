<?php

declare(strict_types=1);

namespace App\Permit\Application;

use App\Contracts\Permit\PermitTemplateOption;
use App\Contracts\Permit\PermitTemplateOptionsProviderInterface;
use App\Permit\Domain\PermitTemplateCatalog;

final readonly class PermitTemplateOptionsProvider implements PermitTemplateOptionsProviderInterface
{
    public function __construct(
        private PermitTemplateCatalog $templateCatalog,
    ) {
    }

    /**
     * @return list<PermitTemplateOption>
     */
    public function allOptions(): array
    {
        $options = [];
        foreach ($this->templateCatalog->all() as $template) {
            $options[] = new PermitTemplateOption(
                key: $template->key,
                label: $template->label,
                isPublic: $template->isPublic,
            );
        }

        return $options;
    }

    public function hasKey(string $key): bool
    {
        return $this->templateCatalog->has($key);
    }
}
