<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Index;

/**
 * **Pourquoi la compilation a refusé un usage** — l'enum de `$defs.Refusal.reason` de `DeckIndex.schema.json`, que
 * la task E2/1.14 ferme (la 1.13 l'avait laissé en texte libre faute de liste). Le compilateur nomme chaque refus
 * (`UsageCompiler`, task 2.8 ; `DeckIndexCompiler`, task 3.4) ; un usage refusé se liste, il ne disparaît pas
 * (`docs/CARDAST.md#les-gardes-dentree`).
 *
 * **Deux motifs, et non quatre** : `unknown_variable` (« une variable du vocabulaire qu'aucune case ne résout »)
 * est retiré par la task 2.8 — une `Precondition` porte toujours un cas de `PreconditionVariable`, que le
 * `PreconditionBoxChecker` résout toujours (lisible, `hidden_at_level` ou `never_readable`) : aucune branche du
 * compilateur ne pouvait le produire. `play_not_servable` est retiré par la task 3.4 : un Play épinglé qui ne sert
 * pas n'a pas de carte, il s'écrit dans `unservable[]` ({@see UnservablePlay}) et non comme un refus d'usage —
 * aucune branche ne le produisait.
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
     * **La carte n'est pas classée par l'index général, et le filtre de l'étape la retenait** : le `CardFilter`
     * passe (par `families: [unclassified]` ou par ses champs de carte — coût, puissance remplaçable, tag), mais une
     * carte non classée ne sert aucun usage (`UsageCompiler#non-classee`). La carte est aussi listée dans
     * `unclassified`. Ne porte ni variable ni case. Produit par 2.8. **Pas pour une carte de la liste que l'index
     * général ne porte pas** (`classificationOf()` rend `null`, task 3.4) : sans coût ni tag, le filtre ne
     * s'évalue pas, donc la carte est listée dans `unclassified` sans refus (`DeckIndexCompiler#sans-classification`).
     */
    case CardUnclassified = 'card_unclassified';

    /** Vrai ssi un refus de ce motif nomme la variable qui l'a fait refuser. */
    public function carriesVariable(): bool
    {
        return self::HiddenAtLevel === $this;
    }

    /** Vrai ssi un refus de ce motif nomme la case que la variable demande. */
    public function carriesBox(): bool
    {
        return self::HiddenAtLevel === $this;
    }
}
