<?php

declare(strict_types=1);

namespace App\Twig;

use App\Core\Rule\Query\RuleLocaleResolver;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * `locale|rule_lang` — the `lang` attribute of a rule body, from the locale the page serves (one-piece E0/5.1.2).
 *
 * The rulebook is read in its game's reference locale, which is not always English, so the attribute
 * cannot be written in the template. The conversion lives in `RuleLocaleResolver::languageTag()`, the
 * service that decided the locale; this filter only hands it to the templates.
 */
final class RuleLocaleExtension extends AbstractExtension
{
    public function __construct(
        private readonly RuleLocaleResolver $localeResolver,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('rule_lang', $this->localeResolver->languageTag(...)),
        ];
    }
}
