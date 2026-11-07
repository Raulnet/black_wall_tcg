<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Payment\PaymentPolicy;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;

/**
 * **La 445 payée par ce qu'un scénario a écrit** — la politique déclarée du genre `pay`, la deuxième des
 * sept (fiches 2.5 → 2.11, guideline §9.1). Elle ne choisit rien : elle lit la prochaine réponse déclarée
 * pour ce genre et retrouve, parmi les façons de payer que `PaymentSolver` a énumérées, celle qui commence
 * par le tap déclaré.
 *
 * <a id="l-identifiant-du-tap"></a>
 * **L'identifiant déclaré est celui du TAP que le moteur exécute** — `add:exhaust:{instance}` ou
 * `add:recycle:{instance}`, composé par {@see RiftboundTurnActions::actionId()}, la fonction même dont
 * `RiftboundAdvanceSession::payPending()` et `RiftboundDiscretionaryAction::tapBefore()` tirent l'action
 * qu'ils jouent depuis la **première source** de l'option retenue (`#une-rune-par-pas`). C'est aussi
 * l'identifiant que l'offre d'un humain porte (`RiftboundSeatOffer::paymentActions()`), donc un scénario
 * écrit le geste qu'un joueur ferait, pas une option ni un rang. L'offre de la vue est la liste des
 * premières sources des options, dans leur ordre, sans doublon.
 *
 * <a id="offre-verifiee"></a>
 * **L'option se retrouve par égalité stricte** sur cet identifiant, la première dans l'ordre du solveur ;
 * l'option rendue est celle du solveur, telle quelle — son ordre n'est pas cosmétique (`PaymentOption`
 * `#ordre`). Hors de l'offre, c'est {@see DeclaredAnswerNotOffered}, qui nomme le genre, l'identifiant et
 * l'offre : une rune voisine n'est jamais tapée à la place de celle qu'on a écrite.
 *
 * <a id="pool-qui-couvre"></a>
 * **Une option vide n'est pas une question, et ne consomme rien** : elle dit que le Rune Pool couvre déjà
 * (`PaymentSolver` `#pool-dabord`, « *ce n'est pas un choix* »), il n'y a rien à taper et un humain ne serait
 * pas interrogé — consommer une déclaration ici décalerait toutes les suivantes. C'est la traduction propre à
 * ce genre (le modèle de la 2.5, `#modele-2-6-2-11` point 3), lue de l'option et jamais d'un identifiant.
 *
 * **Une déclaration épuisée remonte {@see NoDeclaredAnswer}** telle que `DeclaredAnswers::next()` la lève.
 *
 * **Son nom est celui de la déclaration pour ce genre** (`DeclaredAnswers::nameFor()`,
 * `declared:add:exhaust:…` ou `declared:none`), et c'est lui que `session_decisions.decided_by` consigne. Le
 * genre n'a pas de catalogue de noms — `RiftboundSeatPolicyResolver` construit `MostRunesReadyPolicy` à la
 * main —, donc l'inscription de celle-ci attend la 3.6, qui câble un siège déclaré.
 *
 * **Elle n'est pas `readonly`** parce que `DeclaredAnswers` ne l'est pas (`#file-consommee`) : une instance
 * vaut pour une partie.
 */
final class DeclaredPaymentPolicy implements PaymentPolicy
{
    private const KIND = AwaitingKind::Pay;

    public function __construct(private readonly DeclaredAnswers $answers)
    {
    }

    public function name(): string
    {
        return $this->answers->nameFor(self::KIND);
    }

    /**
     * @throws NoDeclaredAnswer         la déclaration ne répond plus à ce genre
     * @throws DeclaredAnswerNotOffered le tap déclaré ne commence aucune des options
     */
    public function choose(array $options): PaymentOption
    {
        foreach ($options as $option) {
            if ($option->isEmpty()) {
                return $option;
            }
        }

        $declared = $this->answers->next(self::KIND);
        $offered = [];

        foreach ($options as $option) {
            $id = self::tapOf($option);
            if ($id === $declared) {
                return $option;
            }
            $offered[$id] = true;
        }

        throw DeclaredAnswerNotOffered::for(self::KIND, $declared, array_keys($offered));
    }

    /** Le tap que le moteur jouerait pour cette option — voir `#l-identifiant-du-tap`. */
    private static function tapOf(PaymentOption $option): string
    {
        $first = $option->sources[0];

        return RiftboundTurnActions::actionId($first->mode->value, $first->instanceId);
    }
}
