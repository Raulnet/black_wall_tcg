<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *If it's [Empowered]…* », « *If it's attacking…* »** — l'ÉTAT binaire d'un objet, posé en
 * question de plateau (359.3.f.1, 442.2, 323.2).
 *
 * <a id="un-predicat-deux-sujets"></a>
 * ## Un seul prédicat pour les deux sujets, parce que c'est la MÊME lecture
 *
 * ```
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities…
 *            This can usually be recognized by the presence of words like "here," "my," or "its."
 * ```
 *
 * `Tools of Empire` demande « *If **THIS** is [Empowered]* » (la SOURCE) et `Guttural Roar`
 * demande « *If **IT** is [Empowered]* » (la cible d'un pas antérieur, 359.3.e.14). Ce sont deux
 * **sujets** et une seule lecture : le champ interrogé est le même, et {@see BoardPredicate}
 * `#le-sujet` fait précisément voyager le sujet en argument. Écrire un `SourceIsEmpowered` à côté
 * d'un `TargetIsEmpowered` aurait fait deux classes dont le corps est le même `admits()`, et
 * quatre le jour où un troisième état est demandé.
 *
 * **Ce qui décide du sujet vit chez l'APPELANT** — {@see \App\Plugin\Riftbound\Game\Effect\DerivedAmount}
 * `#le-sujet-dune-condition` porte le rang lié (359.3.e.14) ou le drapeau `onSource`, la stance
 * exacte d'{@see \App\Plugin\Riftbound\Game\Effect\EffectStep} `#deux-cibles`.
 *
 * <a id="un-sujet-absent-repond-non"></a>
 * ## Un sujet absent répond `false`, jamais `true` ni une exception
 *
 * La 359.3.e.14.a : « *If the earlier linked instruction is ignored for any reason, the later
 * linked instruction will also be ignored.* » Une cible partie du plateau entre le choix et la
 * résolution ne porte donc aucun état, et la réponse sûre est celle qui ne fait rien de plus que
 * ce que la carte imprime — c'est le contrat que {@see BoardPredicate} `#le-sujet` écrit pour les
 * quinze autres.
 *
 * <a id="la-lecture-est-celle-du-plateau-courant"></a>
 * **L'état est relu à l'EXÉCUTION** (359.3.f.4) et jamais figé : c'est tout le point du
 * `DerivedAmount` qui le porte — « *checked on execution of the referencing instruction* ».
 */
final readonly class SubjectHasState implements BoardPredicate
{
    public function __construct(public TargetState $state)
    {
    }

    /** La règle qui fonde l'état lui-même — 442.2 pour Empowered, 323.2 pour la désignation. */
    public function rule(): string
    {
        return $this->state->rule();
    }

    /** `is_empowered`, `is_attacker` — l'identifiant du CardAst, jamais une phrase. */
    public function label(): string
    {
        return $this->state->value;
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        if ($subject === null) {
            // 359.3.e.14.a — `#un-sujet-absent-repond-non`.
            return false;
        }

        $card = $game->findCard($subject);

        return $card !== null && $this->state->admits($card);
    }
}
