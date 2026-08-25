<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\PaymentSolver;

/**
 * **376-381** — les capacités activées qu'un siège peut DÉCLARER maintenant, sur son plateau.
 *
 * ```
 * 377.     Activated Abilities are repeatable effects with a cost. They follow a process of going
 *          onto the chain and resolving, similar to Playing a Card.
 * 378.     The controlling player chooses when and whether to activate an Activated Ability.
 * 380.     Can primarily be activated while on the Board.
 * 381.     All Activated Abilities can only be activated on the Controlling Player's Turn and
 *          during an Open State.
 * ```
 *
 * C'est le pendant exact de {@see RiftboundPlayableCards} pour la seconde porte du Process of Play
 * (399), et il est écrit comme lui : une **énumération** qui n'exécute rien, dont la sortie nourrit
 * à la fois l'offre, la validation de `POST /action` et les `alternatives` du journal.
 *
 * <a id="deux-zones"></a>
 * ## Où il cherche, et pourquoi ce n'est pas la Base seule
 *
 * La 380 dit « *while on the Board* », et le Board de la 107.1 porte **deux** endroits où un objet
 * d'un siège peut se trouver : sa Base (107.1.c) et les Battlefields (107.1.d), la 141.1.a.1 y
 * mettant les unités des deux joueurs au même endroit. La 146.1 en fait la **Location** d'une
 * unité, « *the Base or Battlefield it currently occupies* », et la 145.2 n'y met aucune condition
 * de lieu.
 *
 * `Renata Glasc, Mastermind` (sfd-088-221) le dit depuis la carte — « *Use my abilities only while
 * I'm at a battlefield* » —, ce qui est la démonstration par l'autre bout : une recherche bornée à
 * la Base rendrait cette source introuvable au moment exact où son texte l'autorise. (Ce texte-là
 * est une 377.2.b, que ce moteur refuse encore sous `activated:use_restriction` ; ce qui est
 * mesuré ici est la **zone**, pas la restriction.)
 *
 * La main est hors d'atteinte par construction : elle n'est pas une zone du Board (108.7). Une
 * carte qui porte une capacité activée doit donc être jouée avant que celle-ci n'existe, ce qui est
 * la 380 tenue par la forme de la recherche plutôt que par une garde.
 *
 * <a id="payable"></a>
 * ## Le critère d'offre est le MÊME que celui d'une carte, et pas un cousin
 *
 * Une capacité est offerte quand un paiement existe — `PaymentSolver::options() !== []` —, lu sur
 * la **même** énumération de sources que la main (`RiftboundPaymentSources`). La 404 renvoie à la
 * 357 pour payer, donc les deux gestes puisent au même Rune Pool et aux mêmes runes ; deux critères
 * auraient fini par offrir une capacité qu'un paiement refuse ensuite, c'est-à-dire « la carte
 * cliquable et refusée » que `RiftboundSeatOffer` `#filtre` existe pour empêcher.
 *
 * **Ce qui n'est PAS vérifié ici, et qui l'est ailleurs** : le moment (381, 145.2, 151.2) est une
 * propriété du plateau et non de la source, donc il est posé une fois par `of()` plutôt qu'une fois
 * par capacité ; et `PlayCard::activate()` le revérifie, parce qu'une liste peut être contournée et
 * une règle non (`RiftboundDiscretionaryAction` `#deux-controles`).
 */
final readonly class RiftboundActivations
{
    public function __construct(
        private RiftboundEffectCompiler $effects,
        private PaymentSolver $solver,
        private RiftboundPaymentSources $paymentSources,
    ) {
    }

    /**
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<RiftboundActivation>
     */
    public function of(Boardgame $board, int $seatIndex, array $base): array
    {
        if (!$this->openStateOnItsTurn($board, $seatIndex)) {
            return [];
        }

        $player = $board->player($seatIndex);
        $sources = $this->paymentSources->on($base);
        $activations = [];

        foreach ($this->sourcesOnBoard($board, $seatIndex) as $card) {
            foreach ($this->effects->activations($card->cardId, $card->instanceId) as $activation) {
                // 403/404 — voir `#payable`. Une capacité impayable n'est pas offerte, exactement
                // comme une carte de la main dont le coût ne se couvre pas.
                $options = $this->solver->options(
                    $activation->cost,
                    $sources,
                    $player->energy(),
                    $player->powerPool(),
                );

                if ($options === []) {
                    continue;
                }

                $activations[] = $activation->withOptions($options);
            }
        }

        return $activations;
    }

    /**
     * **337.1 / 404 — l'activation que l'item Pending de ce siège désigne**, avec ses façons de la
     * payer sur le plateau **courant**.
     *
     * <a id="pas-of"></a>
     * ## Pourquoi ce n'est pas `of()` avec un filtre, et c'est la subtilité de cette classe
     *
     * `of()` répond à « que puis-je déclarer **maintenant** ? », donc elle commence par vérifier le
     * moment — et le moment d'un paiement est un état **Closed** (401.1), que la 381 refuse. Elle
     * rendrait donc `[]` exactement quand cette question-ci se pose. Ce sont deux questions
     * différentes et non deux filtres de la même : celle-ci ne demande aucune permission, elle
     * relit un item que le joueur a **déjà** déclaré.
     *
     * C'est le pendant exact de `RiftboundPlayableCards::pendingCost()` `#cout-sans-payabilite`, et
     * pour la même raison : le reste-à-payer doit rester lisible précisément dans l'état où la
     * jouabilité, elle, ne l'est plus.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     */
    public function pendingOn(Boardgame $board, int $seatIndex, array $base): ?RiftboundActivation
    {
        $item = $board->chain()->oldestPending();

        if ($item === null || $item->controllerIndex !== $seatIndex || $item->sourceAbilityIndex === null) {
            return null;
        }

        // 377.3.a.1 — la source n'a bougé de nulle part, donc elle est sur le Board et jamais dans
        // la Zone de la Chain.
        $source = $board->findCard($item->instanceId);

        if ($source === null) {
            return null;
        }

        $player = $board->player($seatIndex);
        $sources = $this->paymentSources->on($base);

        foreach ($this->effects->activations($source->cardId, $item->instanceId) as $activation) {
            if ($activation->abilityIndex !== $item->sourceAbilityIndex) {
                continue;
            }

            $options = $this->solver->options(
                $activation->cost,
                $sources,
                $player->energy(),
                $player->powerPool(),
            );

            // Les options peuvent être VIDES ici sans que ce soit une erreur : le joueur a déclaré
            // trop tôt et n'a plus de quoi payer. C'est ce que la 444.2.a lui laisse défaire, donc
            // l'activation est rendue quand même — avec `coveredByPool()` à `false`.
            return $options === [] ? $activation : $activation->withOptions($options);
        }

        return null;
    }

    /**
     * **381 + 145.2 / 151.2** — le moment, posé une fois pour tout le plateau (`#payable`).
     *
     * Les trois bornes sont celles de `PlayCard::assertActivationTiming()`, et c'est voulu : cette
     * liste est l'offre, l'autre est le refus, et `RiftboundMoveView` `#retenue` demande que les
     * deux lisent la même chose. La différence est qu'ici elles rendent une liste **vide** plutôt
     * qu'une exception — ne rien offrir n'est pas une erreur.
     */
    private function openStateOnItsTurn(Boardgame $board, int $seatIndex): bool
    {
        return $board->turnPlayerIndex() === $seatIndex
            // 145.2 / 151.2 — « *and not during a Showdown* », la borne que la 381 seule ne pose
            // pas : un Showdown Open est un Open State (310).
            && $board->showdown() === null
            // 381 — « *during an Open State* » ; la 310.2 fait d'une Chain non vide un Closed State.
            && $board->chainIsEmpty();
    }

    /**
     * Les Game Objects que ce siège contrôle sur le Board (380) — voir `#deux-zones`.
     *
     * @return list<CardInstance>
     */
    private function sourcesOnBoard(Boardgame $board, int $seatIndex): array
    {
        $sources = $board->player($seatIndex)->base->cards();

        foreach ($board->battlefields() as $battlefield) {
            foreach ($battlefield->unitsOf($seatIndex) as $unit) {
                $sources[] = $unit;
            }
        }

        return $sources;
    }
}
