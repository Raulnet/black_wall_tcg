<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Replacement;

/**
 * **371.2.a — appliquer, toujours : un AVEU nommé** (task-209, le défaut de tout profil, ADR 0065 — une politique
 * NOMMÉE, jamais la bonne ; elle viendra des simulations).
 *
 * <a id="laveu"></a>
 * Le Replacement ne coûte rien et ajoute un jeton identique à celui que la création posait de toute façon : la
 * politique l'applique dès qu'on le lui propose. Ce qu'elle ne lit PAS est nommé : aucune règle de Riftbound ne
 * borne le nombre d'unités d'un Board (un « *Board plein* » n'existe pas), et ce qu'un jeton de plus coûte à la
 * limite du tour (371.1 — appliquer à ce jeton-ci interdit d'appliquer au suivant, peut-être meilleur) n'est
 * pas pesé. `decided_by` porte ce nom, et `alternatives` la réponse qu'elle n'a pas prise.
 */
final readonly class AppliesTokenCopiesPolicy implements TokenCopiesPolicy
{
    public const NAME = 'applies_token_copies';

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(TokenCopiesView $view): string
    {
        return $view->acceptActionId;
    }
}
