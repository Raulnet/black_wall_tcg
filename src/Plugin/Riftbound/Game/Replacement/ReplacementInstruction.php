<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

/**
 * **Un pas de ce qui arrive À LA PLACE de la mort** (370.1.b) — un verbe, un objet, et rien
 * d'autre.
 *
 * <a id="pas-un-effectstep"></a>
 * ## Ce n'est pas un {@see \App\Plugin\Riftbound\Game\Effect\EffectStep} allégé
 *
 * Un `EffectStep` porte un rang, une contrainte de cible, une durée, un montant dérivé et de quoi
 * suspendre. Aucun des cinq n'a de sens ici : un Replacement s'applique **avant** l'événement
 * (370.1.c), hors de toute résolution, donc il n'a ni Chain Item à citer ni arrêt où s'écrire.
 * Réutiliser la structure riche aurait demandé de répondre `null` à chacune de ces questions et de
 * laisser croire qu'un jour elles auraient une réponse.
 *
 * **Le seul paramètre est l'état d'arrivée d'un Recall** : « *recall it **exhausted*** » (414) est
 * écrit par cinq des sept Replacements de mort du corpus, et c'est un booléen sur le geste plutôt
 * qu'un second pas — la carte écrit une seule phrase, et l'exhaustion n'y est pas une instruction
 * qui pourrait échouer séparément.
 */
final readonly class ReplacementInstruction
{
    public function __construct(
        public ReplacementVerb $verb,
        public ReplacementObject $on,
        /** 414 — « *recall it exhausted* ». Faux pour tout autre verbe, que rien d'autre n'écrit. */
        public bool $exhausted = false,
    ) {
    }
}
