<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Reaction;

use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredReactionPolicy;
use InvalidArgumentException;

/**
 * Ce qu'un nom de politique de Reaction **veut dire** — et la seule classe qui le décide.
 *
 * Le pendant exact de {@see \App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicyCatalog}
 * pour la 338.1, et il existe pour la raison écrite là-bas : *« une seule classe décide de ce qu'un
 * nom veut dire — sans quoi une mesure stockée et une ligne de commande pourraient ne pas s'accorder
 * sur la même chaîne »*.
 *
 * <a id="jamais-deux-listes"></a>
 * **Il a DEUX lecteurs** : `RiftboundSeatPolicyResolver` (qui construit la politique d'un siège) et
 * `RiftboundSessionSetup::seatBehaviours()` (qui déclare ce qu'un client a le droit de demander,
 * donc ce que la création refuse en `422`). Deux listes écrites à deux endroits finiraient par
 * offrir un nom que le résolveur ne sait pas construire, ou l'inverse — un `behaviour` accepté à la
 * création puis retombé en silence sur le défaut.
 *
 * <a id="le-defaut-y-est"></a>
 * **Le défaut d'aujourd'hui y figure sous son nom**, `pass_always` : c'est ce qui permet de l'écrire
 * en toutes lettres comme `deck_plan:pass_always` et de le mesurer contre son voisin sans qu'il
 * devienne un cas particulier de la mesure.
 *
 * <a id="la-forme-declaree"></a>
 * **`declared:…` est une FORME, pas un nom** — celle de `MainPhasePolicyCatalog` `#la-forme-declaree`,
 * recopiée : `declared:play:…,chain:pass_priority` (ou `declared:none`) se résout en
 * {@see DeclaredReactionPolicy}, pour que le nom qu'elle se donne et que `decided_by` consigne revienne à la
 * même politique (fiche 2.7). Elle n'est **pas** dans `names()` : c'est ce qu'un scénario écrit, pas un
 * comportement qu'un client choisit, et la création continue de la refuser en `422`.
 */
final class ReactionPolicyCatalog
{
    /**
     * La politique que ce nom désigne, ou `null` s'il n'en désigne aucune.
     *
     * `null` est un **refus** et jamais un repli : l'appelant en fait un `422` à la création
     * (`GameSessionController::assertBehavioursExist()`, via `names()`), pendant que le client est
     * encore devant son formulaire.
     */
    public function fromName(string $name): ?ReactionPolicy
    {
        if (str_starts_with($name, DeclaredAnswers::NAME . ':')) {
            return $this->declared(substr($name, strlen(DeclaredAnswers::NAME . ':')));
        }

        return match ($name) {
            PassAlwaysPolicy::NAME => new PassAlwaysPolicy(),
            FirstReactionPolicy::NAME => new FirstReactionPolicy(),
            default => null,
        };
    }

    /**
     * Les noms que ce catalogue résout, dans l'ordre où ils sont arrivés — le défaut d'abord.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return [
            PassAlwaysPolicy::NAME,
            FirstReactionPolicy::NAME,
        ];
    }

    /**
     * La politique déclarée que ce contenu écrit, ou `null` quand il n'en écrit aucune (`#la-forme-declaree`).
     *
     * Le contenu se lit comme `DeclaredAnswers::nameFor()` l'écrit — identifiants joints par `,`, `none` pour
     * une déclaration vide ; un identifiant vide est refusé par `DeclaredAnswers`, et ce refus devient ici le
     * `null` de `fromName()`.
     */
    private function declared(string $content): ?DeclaredReactionPolicy
    {
        $ids = $content === DeclaredAnswers::NONE ? [] : explode(',', $content);

        try {
            return new DeclaredReactionPolicy(new DeclaredAnswers([AwaitingKind::Reaction->value => $ids]));
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
