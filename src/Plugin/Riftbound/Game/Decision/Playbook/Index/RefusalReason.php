<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Index;

/**
 * **Pourquoi la compilation a refusé un usage** — l'enum de `$defs.Refusal.reason` de `DeckIndex.schema.json`, que
 * la task E2/1.14 ferme (la 1.13 l'avait laissé en texte libre faute de liste). Le compilateur nomme chaque refus
 * (`UsageCompiler`, task 2.8 ; `DeckIndexCompiler`, task 3.4) ; un usage refusé se liste, il ne disparaît pas
 * (`docs/CARDAST.md#les-gardes-dentree`).
 *
 * Chaque motif dit s'il porte une variable et une case ({@see self::carriesVariable()}, {@see self::carriesBox()}) :
 * {@see RefusedUsage} refuse un refus dont la forme ne suit pas son motif.
 */
enum RefusalReason: string
{
    /**
     * **La case que la variable demande n'est pas cochée au niveau du siège** (guideline §5.3, règle 3 du catalogue) :
     * l'usage lirait une information cachée. Porte la variable et la case manquante. Produit par 2.8, depuis le
     * `hidden_at_level` du `PreconditionBoxChecker` (task 2.5), au niveau 1 que la 3.4 compile.
     */
    case HiddenAtLevel = 'hidden_at_level';

    /**
     * **Aucune case ne sait rendre la variable lisible** : la précondition nomme une variable du vocabulaire que la
     * compilation ne résout contre aucune case. Porte la variable, jamais de case — il n'y en a pas à nommer. Produit
     * par 2.8.
     */
    case UnknownVariable = 'unknown_variable';

    /**
     * **Le Play épinglé n'est pas servable** : la `PlayReference` du Playbook nomme un Play absent du magasin, ou
     * présent à une autre version (task 3.2). Aucun usage du Play n'est compilé. Ne porte ni variable ni case.
     * Produit par 2.8.
     */
    case PlayNotServable = 'play_not_servable';

    /**
     * **La carte n'est pas classée par l'index général** : aucun `CardFilter` ne peut la retenir pour l'étape. La
     * carte est aussi listée dans `unclassified`. Ne porte ni variable ni case. Produit par 2.8 et 3.4 (une
     * classification `null`).
     */
    case CardUnclassified = 'card_unclassified';

    /** Vrai ssi un refus de ce motif nomme la variable qui l'a fait refuser. */
    public function carriesVariable(): bool
    {
        return self::HiddenAtLevel === $this || self::UnknownVariable === $this;
    }

    /** Vrai ssi un refus de ce motif nomme la case que la variable demande. */
    public function carriesBox(): bool
    {
        return self::HiddenAtLevel === $this;
    }
}
