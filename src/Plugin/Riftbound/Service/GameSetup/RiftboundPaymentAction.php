<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * **Répondre à la 444** — ce qu'un siège fait quand une carte qu'il joue attend son coût.
 *
 * <a id="deux-reponses"></a>
 * ## Une seule réponse depuis la sous-tranche 5.1.3
 *
 * | Ce que le siège poste | Ce qui se passe | Règle |
 * |---|---|---|
 * | `add:exhaust:{rune}`, `add:recycle:{rune}` (et leurs annulations) | la capacité `[Add]` résout hors Chain, le Rune Pool grossit, et **le play s'achève dans le même pas** dès que le pool couvre | 444.2.c, 357.1.a, 164.2 |
 *
 * Ce tableau en portait **deux** : `pay:{n}` appliquait une combinaison de runes que le serveur
 * avait énumérée. Elle est partie avec `RiftboundPaymentActions` (5.1.3), parce qu'un rang est un
 * choix pré-fait — le ⚖️ de 5.1 dit « *rien n'est énuméré, rien n'est choisi pour lui* ». Reste le
 * chemin que Raulnet a tranché le 2026-08-17 : **le joueur tape ses runes**, et s'il a posé trop
 * tôt, il tape encore. C'est exactement la séquence qu'un siège CPU emprunte depuis la sous-tranche
 * 5.1.1 (`RiftboundDiscretionaryAction` `#tape-puis-pose`), à ceci près qu'une machine tape
 * **avant** de poser et qu'un humain peut poser d'abord.
 *
 * <a id="achevement"></a>
 * ## L'achèvement est automatique, et ce n'est pas une seconde décision
 *
 * La 444.2 dit « *may* », donc ne pas payer est un droit — mais ce droit a **sa propre porte** : la
 * 444.2.a fait de « choisir de ne pas payer » une **reprise** du jeu de la carte (« *will cause the
 * act of playing the card … to be undone* », 358), et c'est la sous-tranche 5.1.5 qui l'écrit. Le
 * joueur a déclaré en posant sa carte ; payer est l'achèvement de ce qu'il a déclaré, pas un second
 * choix. Demander une confirmation serait le clic de trop que la tranche 4 avait précisément
 * supprimé (« pas de modale, la carte se joue en la posant »).
 *
 * <a id="pool-seul"></a>
 * **Le critère est « le pool couvre », jamais « il ne reste qu'une façon ».** Après un tap, la
 * carte s'achève seulement si `PaymentSolver` rend **une option sans aucune source** — ce qui est
 * exactement ce que « le Rune Pool suffit » produit (`PaymentSolver` `#pool-dabord` déduit le pool
 * avant d'énumérer, donc un coût couvert rend le plan vide). Le critère plus large — « une seule
 * option, quelle qu'elle soit » — dépenserait une rune que le joueur n'a pas cliquée, ce que la
 * séquence décidée refuse : c'est LUI qui tape.
 *
 * **Et c'est désormais le critère des DEUX portes** : la sous-tranche 5.1.3 l'a appliqué au
 * `play:` lui-même (`RiftboundPlayCardAction` `#pool-et-pas-le-nombre`), qui achevait une carte
 * dès qu'une seule façon de payer existait — le même rang sous un autre nom.
 *
 * **Et ça converge toujours** : les sources de l'option restante sont toutes des `add:` de la même
 * offre, donc taper les unes après les autres finit par couvrir le coût. Un joueur ne peut pas
 * s'enfermer en tapant.
 *
 * <a id="base-relue"></a>
 * **La Base est RELUE après le tap, jamais réutilisée.** Épuiser une rune la retire des sources
 * disponibles et met son Energy dans le pool ; réinterroger `PaymentSolver` avec la Base d'avant
 * lui ferait compter la même rune deux fois — une fois en pool, une fois comme source — et il
 * rendrait alors plusieurs options là où il n'en reste qu'une. La carte ne s'achèverait jamais.
 */
final readonly class RiftboundPaymentAction
{
    public function __construct(
        private RiftboundAddAbilityAction $addAbility,
        private RiftboundPlayCardAction $playCard,
        private RiftboundPlayableCards $playables,
        private RiftboundBaseView $baseView,
    ) {
    }

    /**
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function perform(Boardgame $board, int $seat, string $actionId, array $base): TurnTaskOutcome
    {
        $add = RiftboundTurnActions::parse($actionId)
            // L'appartenance a été contrôlée en amont par `RiftboundSeatOffer::assertLegalPayment()`,
            // et cette offre ne porte plus que des `add:` (`#deux-reponses`) : un identifiant d'une
            // autre forme est du code moteur qui a perdu le fil, pas un joueur qui a mal cliqué.
            ?? throw new \LogicException(sprintf(
                'Rule 444.2.c: "%s" is not one of the Add abilities this payment offers.',
                $actionId,
            ));

        return $this->tap($board, $seat, $add['verb'], $add['instanceId'], $base);
    }

    /**
     * **444.2.c** — le siège active une capacité `[Add]` pour payer, et la carte finit si le pool
     * couvre désormais son coût (`#achevement`).
     *
     * Le tap traverse **le chemin d'une Main Phase** — `RiftboundAddAbilityAction` puis
     * `AddAbilities` — et c'est ce qui rend le geste identique des deux côtés : le plateau ne sait
     * pas dire par où une rune a été activée, et le Cleanup que les 319.6/319.7 imposent est posé
     * là où il l'est toujours (`AddAbilities` `#menage`).
     *
     * **L'`actionId` rendu est celui du TAP**, et la règle citée celle du geste (429.2 / 164.2.b) :
     * une décision nomme ce qui a été choisi, et le siège a cliqué une rune. Ce que le paiement a
     * produit se range à côté, dans `detail.played` — même forme et même argument que
     * `RiftboundPlayCardAction::chooseTarget()` `#quel-outcome`, dont le pas achève lui aussi une
     * carte sous l'identifiant d'un autre choix.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException
     */
    private function tap(Boardgame $board, int $seat, string $verb, string $instanceId, array $base): TurnTaskOutcome
    {
        $tapped = $this->addAbility->perform($board, $seat, $verb, $instanceId, $base);

        // `#base-relue` — le plateau a changé, donc l'offre de sources aussi.
        $fresh = $this->baseView->of($board, $seat);
        $pending = $this->playables->pending($board, $seat, $fresh);

        if ($pending === null || !$pending->coveredByPool()) {
            // Le pool ne couvre toujours pas — ou le tap a rendu la carte impayable, ce que la
            // reprise de 5.1.5 défera. L'item reste Pending et l'attente `pay` continue, en
            // servant ce qui reste dû (`RiftboundPlayCardAction` `#reste-a-payer`).
            return $tapped;
        }

        $played = $this->playCard->pay($board, $seat, $fresh);

        return new TurnTaskOutcome(
            actionId: $tapped->actionId,
            rule: $tapped->rule,
            seatIndex: $tapped->seatIndex,
            phase: $played->phase,
            step: $played->step,
            detail: [...$tapped->detail, 'played' => $played->detail],
        );
    }
}
