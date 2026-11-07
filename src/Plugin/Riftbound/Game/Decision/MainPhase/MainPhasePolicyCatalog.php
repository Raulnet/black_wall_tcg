<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredMainPhasePolicy;
use InvalidArgumentException;

/**
 * Ce qu'un nom de politique de Main Phase **veut dire** — et la seule classe qui le décide.
 *
 * Le pendant exact de {@see \App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicyCatalog}
 * pour la 411.1, et il existe pour la même raison, écrite là-bas : *« une seule classe décide de
 * ce qu'un nom veut dire — sans quoi une mesure stockée et une ligne de commande pourraient ne pas
 * s'accorder sur la même chaîne »*.
 *
 * <a id="jamais-deux-listes"></a>
 * **Il a DEUX lecteurs, et c'est ce qui le rend nécessaire** : `RiftboundSeatPolicyResolver`
 * (qui construit la politique d'un siège) et `RiftboundSessionSetup::seatBehaviours()` (qui déclare
 * ce qu'un client a le droit de demander, donc ce que la création refuse en `422`). Deux listes
 * écrites à deux endroits finiraient par offrir un nom que le résolveur ne sait pas construire, ou
 * l'inverse — un `behaviour` accepté à la création puis retombé en silence sur le défaut.
 *
 * <a id="le-defaut-y-est"></a>
 * **Le défaut d'aujourd'hui y figure sous son nom**, `first_play_then_first_move` : c'est ce qui
 * permet de l'écrire *en toutes lettres* comme `deck_plan:first_play_then_first_move` et de le
 * mesurer contre ses deux voisins sans qu'il devienne un cas particulier de la mesure. Trois noms,
 * une liste, aucun repli.
 *
 * <a id="la-forme-declaree"></a>
 * **`declared:…` est une FORME, pas un nom** — la troisième forme de `MulliganPolicyCatalog`, recopiée :
 * `declared:play:p0:a,pass` (ou `declared:none`) se résout en {@see DeclaredMainPhasePolicy}, pour que le
 * nom qu'elle se donne et que `decided_by` consigne revienne à la même politique (fiche 2.5). Elle n'est
 * **pas** dans `names()`, comme les positions de main n'y sont pas : ce n'est pas un comportement qu'un
 * client choisit à la création, c'est ce qu'un scénario écrit — la création continue de la refuser en `422`.
 */
final class MainPhasePolicyCatalog
{
    /**
     * La politique que ce nom désigne, ou `null` s'il n'en désigne aucune.
     *
     * `null` est un **refus** et jamais un repli : l'appelant en fait un `422` à la création
     * (`GameSessionController::assertBehavioursExist()`, via `names()`), pendant que le client est
     * encore devant son formulaire.
     */
    public function fromName(string $name): ?MainPhasePolicy
    {
        if ($name === FirstPlayThenFirstMovePolicy::NAME) {
            return new FirstPlayThenFirstMovePolicy();
        }

        if (str_starts_with($name, DeclaredAnswers::NAME . ':')) {
            return $this->declared(substr($name, strlen(DeclaredAnswers::NAME . ':')));
        }

        return OrderedMainPhasePolicy::named($name);
    }

    /**
     * Les noms que ce catalogue résout, dans l'ordre où ils sont arrivés — le défaut d'abord.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return [
            FirstPlayThenFirstMovePolicy::NAME,
            OrderedMainPhasePolicy::ACTIVATE_BEFORE_MOVE,
            OrderedMainPhasePolicy::MOVE_BEFORE_ACTIVATE,
        ];
    }

    /**
     * La politique déclarée que ce contenu écrit, ou `null` quand il n'en écrit aucune (`#la-forme-declaree`).
     *
     * Le contenu se lit comme `DeclaredAnswers::nameFor()` l'écrit — identifiants joints par `,`, `none` pour
     * une déclaration vide —, donc un identifiant d'action ne contient pas de virgule ; un identifiant vide
     * est refusé par `DeclaredAnswers`, et ce refus devient ici le `null` de `fromName()`.
     */
    private function declared(string $content): ?DeclaredMainPhasePolicy
    {
        $ids = $content === DeclaredAnswers::NONE ? [] : explode(',', $content);

        try {
            return new DeclaredMainPhasePolicy(new DeclaredAnswers([AwaitingKind::Discretionary->value => $ids]));
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
