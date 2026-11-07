<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Showdown;

use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredShowdownPolicy;
use InvalidArgumentException;

/**
 * Ce qu'un nom de politique de Showdown **veut dire** — et la seule classe qui le décide.
 *
 * Le pendant exact de {@see \App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicyCatalog} pour
 * la 347, et il existe pour la raison écrite là-bas : *« une seule classe décide de ce qu'un nom
 * veut dire — sans quoi une mesure stockée et une ligne de commande pourraient ne pas s'accorder sur
 * la même chaîne »*.
 *
 * <a id="jamais-deux-listes"></a>
 * **Il a DEUX lecteurs** : `RiftboundSeatPolicyResolver` (qui construit la politique d'un siège) et
 * `RiftboundSessionSetup::seatBehaviours()` (qui déclare ce qu'un client a le droit de demander,
 * donc ce que la création refuse en `422`). Deux listes écrites à deux endroits finiraient par
 * offrir un nom que le résolveur ne sait pas construire, ou l'inverse — un `behaviour` accepté à la
 * création puis retombé en silence sur le défaut.
 *
 * <a id="un-troisieme-vocabulaire-disjoint"></a>
 * **C'est le TROISIÈME vocabulaire derrière le même préfixe `deck_plan:`**, après la Main Phase
 * (task-69) et la fenêtre de Reactions (task-74). Ce n'est pas une ambiguïté mais une **union de
 * vocabulaires disjoints** : aucun nom n'appartient à deux catalogues, ce qu'un test tient dans les
 * deux sens (`RiftboundSessionSetupTest`). Un second segment de préfixe a été écarté à la task-74
 * pour la raison qui vaut encore — `game_session_seats.behaviour` porte **une** chaîne.
 *
 * <a id="le-defaut-y-est"></a>
 * **Le défaut d'aujourd'hui y figure sous son nom**, `pass_focus_always` : c'est ce qui permet de
 * l'écrire en toutes lettres comme `deck_plan:pass_focus_always` et de le mesurer contre son voisin
 * sans qu'il devienne un cas particulier de la mesure.
 *
 * <a id="la-forme-declaree"></a>
 * **`declared:…` est une FORME, pas un nom** — celle de `ReactionPolicyCatalog` `#la-forme-declaree`,
 * recopiée : `declared:play:…,showdown:pass_focus` (ou `declared:none`) se résout en
 * {@see DeclaredShowdownPolicy}, pour que le nom qu'elle se donne et que `decided_by` consigne revienne à la
 * même politique (fiche 2.8). Elle n'est **pas** dans `names()` : c'est ce qu'un scénario écrit, pas un
 * comportement qu'un client choisit, et la création continue de la refuser en `422`.
 */
final class ShowdownPolicyCatalog
{
    /**
     * La politique que ce nom désigne, ou `null` s'il n'en désigne aucune.
     *
     * `null` est un **refus** et jamais un repli : l'appelant en fait un `422` à la création
     * (`GameSessionController::assertBehavioursExist()`, via `names()`), pendant que le client est
     * encore devant son formulaire.
     */
    public function fromName(string $name): ?ShowdownPolicy
    {
        if (str_starts_with($name, DeclaredAnswers::NAME . ':')) {
            return $this->declared(substr($name, strlen(DeclaredAnswers::NAME . ':')));
        }

        return match ($name) {
            PassFocusAlwaysPolicy::NAME => new PassFocusAlwaysPolicy(),
            FirstShowdownPlayPolicy::NAME => new FirstShowdownPlayPolicy(),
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
            PassFocusAlwaysPolicy::NAME,
            FirstShowdownPlayPolicy::NAME,
        ];
    }

    /**
     * La politique déclarée que ce contenu écrit, ou `null` quand il n'en écrit aucune (`#la-forme-declaree`).
     *
     * Le contenu se lit comme `DeclaredAnswers::nameFor()` l'écrit — identifiants joints par `,`, `none` pour
     * une déclaration vide ; un identifiant vide est refusé par `DeclaredAnswers`, et ce refus devient ici le
     * `null` de `fromName()`.
     */
    private function declared(string $content): ?DeclaredShowdownPolicy
    {
        $ids = $content === DeclaredAnswers::NONE ? [] : explode(',', $content);

        try {
            return new DeclaredShowdownPolicy(new DeclaredAnswers([AwaitingKind::Showdown->value => $ids]));
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
