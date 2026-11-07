<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Choice\ChoicePolicy;
use App\Plugin\Riftbound\Game\Decision\Choice\ChoiceView;
use App\Plugin\Riftbound\Game\Decision\Choice\OfferedDiscard;

/**
 * **La 423.1.a répondue par ce qu'un scénario a écrit** — la politique déclarée du genre `choice`, la sixième des
 * sept (fiches 2.5 → 2.11, guideline §9.1). Elle ne choisit rien : elle lit la prochaine réponse déclarée pour ce
 * genre et vérifie que le moteur l'offre.
 *
 * <a id="offre-verifiee"></a>
 * **L'identifiant déclaré doit être dans l'offre de la vue**, et il s'y cherche par égalité stricte sur
 * {@see OfferedDiscard::$id} — `choice:{stepIndex}:{instance}`, opaque, jamais découpé ni reconstruit. Hors de
 * l'offre, c'est {@see DeclaredAnswerNotOffered}, qui nomme le genre, l'identifiant et l'offre : une carte voisine
 * de la main n'est jamais défaussée à la place de celle qu'on a écrite.
 *
 * <a id="une-declaration-par-carte"></a>
 * **Une déclaration par carte à défausser, dans l'ordre où le moteur les demande.** « Discard 2 » (423.5) pose
 * deux questions successives, une `ChoiceView` chacune (`ChoiceView` `#une-a-la-fois`, `$remaining` décompte) :
 * chaque vue consomme une entrée de `DeclaredAnswers` pour ce genre. Une défausse de N cartes se déclare donc par
 * N identifiants consécutifs sous `choice`, et aucun format composite n'est inventé — c'est la liste
 * d'identifiants que `opponent_answers.choice` porte déjà (schéma 1.10). `$remaining` n'est pas lu : il sert à
 * consigner, jamais à décider.
 *
 * <a id="rien-a-traduire"></a>
 * **Aucun geste à traduire** : l'interface ne rend jamais `null` (`ChoicePolicy::choose()` `#pas-de-null`, 423.2.a)
 * et l'offre ne porte aucun « s'arrêter » — une main vide n'ouvre aucune attente (423.4, `ChoiceView`), donc rien
 * n'est consommé. La politique rend l'identifiant retrouvé, tel quel.
 *
 * <a id="un-genre-plusieurs-interfaces"></a>
 * **Le genre `choice` est posé par plus d'une question, et celle-ci n'en répond qu'à une** : la défausse
 * (423.1.a), seule à passer par `ChoicePolicy`. Le choix d'un mode (355.3, `ModePolicy`) et celui d'un
 * remplacement portent la même `AwaitingKind` sous d'autres interfaces ; une déclaration `choice` est donc UNE
 * file, consommée dans l'ordre où le moteur pose ces questions, quelle que soit la politique qui la lit.
 *
 * **Une déclaration épuisée remonte {@see NoDeclaredAnswer}** telle que `DeclaredAnswers::next()` la lève :
 * défausser la première carte de la main à la place du scénario serait la réponse inventée que la 1.9 refuse.
 *
 * **Son nom est celui de la déclaration pour ce genre** (`DeclaredAnswers::nameFor()`,
 * `declared:choice:0:…` ou `declared:none`), et c'est lui que `session_decisions.decided_by` consigne. Le genre
 * n'a pas de catalogue de noms — `RiftboundSeatPolicyResolver` construit `FirstCardInHandPolicy` et
 * `BestScoreChoicePolicy` à la main —, donc l'inscription de celle-ci attend la 3.6, qui câble un siège déclaré.
 *
 * **Elle n'est pas `readonly`** parce que `DeclaredAnswers` ne l'est pas (`#file-consommee`) : une instance vaut
 * pour une partie.
 */
final class DeclaredChoicePolicy implements ChoicePolicy
{
    private const KIND = AwaitingKind::Choice;

    public function __construct(private readonly DeclaredAnswers $answers)
    {
    }

    public function name(): string
    {
        return $this->answers->nameFor(self::KIND);
    }

    /**
     * @throws NoDeclaredAnswer         la déclaration ne répond plus à ce genre
     * @throws DeclaredAnswerNotOffered l'identifiant déclaré n'est pas dans l'offre de la vue
     */
    public function choose(ChoiceView $view): string
    {
        $declared = $this->answers->next(self::KIND);

        foreach ($view->cards as $card) {
            if ($card->id === $declared) {
                return $card->id;
            }
        }

        throw DeclaredAnswerNotOffered::for(
            self::KIND,
            $declared,
            array_map(static fn (OfferedDiscard $card): string => $card->id, $view->cards),
        );
    }
}
