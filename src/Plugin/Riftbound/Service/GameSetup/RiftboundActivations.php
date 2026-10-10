<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TextCopies;
use App\Plugin\Riftbound\Game\Play\ActivationCost;
use App\Plugin\Riftbound\Game\Play\ActivationDiscard;
use App\Plugin\Riftbound\Game\Play\ActivationPermission;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\PaymentSolver;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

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
 * (400), et il est écrit comme lui : une **énumération** qui n'exécute rien, dont la sortie nourrit
 * à la fois l'offre, la validation de `POST /action` et les `alternatives` du journal.
 *
 * <a id="deux-zones"></a>
 * ## Où il cherche, et pourquoi ce n'est pas la Base seule
 *
 * La 380 dit « *while on the Board* », et le Board du 107 porte **trois** endroits où un objet d'un
 * siège peut se trouver : sa Base (107.1.c), les Battlefields (107.1.d) — la 141.1.a.1 y mettant les
 * unités des deux joueurs au même endroit — et sa **Legend Zone** (107.4), dont la 107.4.c dit que
 * le Champion Legend qui s'y trouve « *is a Game Object* ». La 146.1 fait de la Base et du
 * Battlefield la **Location** d'une unité, et la 145.2 n'y met aucune condition de lieu.
 *
 * <a id="la-troisieme-zone"></a>
 * **La Legend Zone a été trouvée par la MESURE et non par la lecture** (task-29, tranche 2) : les
 * deux premières suffisaient tant qu'aucune carte n'entrait, et les huit qu'`exhaust:self` ouvre
 * sont **deux Legends** et **deux Gear** (plus leurs tirages). Un Legend n'arrive jamais par une
 * main — le montage le pose —, donc l'oublier n'aurait pas retardé ses capacités, il les aurait
 * rendues inatteignables **pour toujours**, sans qu'aucun test ne rougisse.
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
 * la **même** énumération de sources que la main (`RiftboundPaymentSources`). La 405 renvoie à la
 * 357 pour payer, donc les deux gestes puisent au même Rune Pool et aux mêmes runes ; deux critères
 * auraient fini par offrir une capacité qu'un paiement refuse ensuite, c'est-à-dire « la carte
 * cliquable et refusée » que `RiftboundSeatOffer` `#filtre` existe pour empêcher.
 *
 * **Ce qui n'est PAS vérifié ici, et qui l'est ailleurs** : le moment (381, 145.2, 151.2) est une
 * propriété du plateau et non de la source, donc il est posé une fois par `of()` plutôt qu'une fois
 * par capacité ; et `PlayCard::activate()` le revérifie, parce qu'une liste peut être contournée et
 * une règle non (`RiftboundDiscretionaryAction` `#deux-controles`).
 *
 * <a id="un-seul-enumerateur"></a>
 * ## Le moment décide de la PERMISSION exigée, et il n'y a toujours qu'une liste (tranche 3)
 *
 * `of()` répondait « *que puis-je déclarer maintenant ?* » en ne connaissant qu'un « maintenant »,
 * la Main Phase : `openStateOnItsTurn()` rendait `[]` partout ailleurs. Les deux fenêtres de la
 * tranche 3 en font trois moments, et chacun exige sa permission — que la règle nomme dans une
 * clause écrite **pour les capacités activées** et non extrapolée de celle des cartes :
 *
 * | Le plateau dit | La permission exigée | La règle |
 * |---|---|---|
 * | une Chain existe (Closed State) | `[Reaction]` | 338.1.a.2, 813.1.c.2 |
 * | un Showdown Open | `[Action]` — que `[Reaction]` porte aussi (813.1.b) | 308.1.a, 806.1.c.2 |
 * | Open State, son tour | **aucune** | 381, 145.2, 151.2 |
 * | Open State, le tour d'en face | rien n'est activable | 381 |
 *
 * **L'ordre des deux premières lignes est une règle et non un style** : un Showdown dont la Chain
 * n'est pas vide est d'abord un Closed State (310.2, 336), donc le lire dans l'autre sens y
 * offrirait une `[Action]` nue que la 338.1.a.2 refuse. C'est la lecture que le Smart Pass fait
 * déjà, dans le même ordre et pour la même raison (`RiftboundSeatOffer` `#smart-pass-showdown`).
 *
 * **Ce n'est pas une seconde énumération** — l'argument de `RiftboundSeatOffer` `#filtre` appliqué
 * ici : les trois fenêtres lisent la MÊME boucle, le même critère de payabilité et les mêmes
 * sources, et seul un filtre les sépare. Une capacité impayable en Main Phase ne peut donc pas
 * devenir payable dans une fenêtre, ce qu'une seconde liste aurait fini par laisser arriver.
 */
final readonly class RiftboundActivations
{
    public function __construct(
        private RiftboundEffectCompiler $effects,
        private PaymentSolver $solver,
        private RiftboundPaymentSources $paymentSources,
        // 403.3 — voir `#ciblable`. Le MÊME prédicat que celui qui énumérera les candidates une
        // fois l'item posé (`RiftboundTargetChoice` `#la-402-3-a-un-producteur`) : une seconde
        // lecture aurait fini par offrir ce que l'autre refuse, et c'est exactement le désaccord
        // que cette tranche a mesuré.
        private RiftboundTargetChoice $targets,
        // 417.3 / 403.3 — le balayage d'une zone hors Board, pour dire si le Trash (417.6) ou la
        // MAIN (423) porte de quoi payer un coût à désignations (tasks 102 et 114). C'est le MÊME
        // lecteur que celui qui énumérera les candidates une fois l'item posé
        // ({@see RiftboundActivationCostChoice} `#la-contrainte-se-recompile`) : une seconde
        // lecture aurait offert ce que l'autre refuse. Il s'appelait `$trash` jusqu'à ce que la
        // seconde zone arrive — un nom de zone pour un balayeur de zones.
        private RiftboundTargetView $zones,
        // 377.2.b — les classifications de la SOURCE, pour dire si une poche fléchée du Rune Pool
        // admet d'activer CETTE capacité ({@see Payable} `#ce-quon-paie`). Le contrat qui lit le
        // corpus depuis `Game/` (§7.3), le même que `RiftboundBaseView` interroge.
        private PrintedCharacteristics $printed,
        // 356 — l'étape 3 en entier pour une CAPACITÉ ({@see CostResolver} `#la-remise-imprimee`).
        // Le MÊME site que `PlayCard::complete()` et que l'attente `pay` interrogent : une remise
        // vue par l'offre et pas par le paiement offrirait un geste que le paiement refuserait.
        private CostResolver $costs,
        // 356.4.a / 403.2 — ce que la remise VAUT sur ce plateau, chiffré avant d'entrer dans le
        // Total Cost ({@see RiftboundActivationDiscount} `#le-patron-du-deflect-a-lenvers`).
        private RiftboundActivationDiscount $discounts,
        // 442.1.c.1 (task-200) — la borne d'Empower d'une source (`PermissionGrants` `#la-borne`).
        private PermissionGrants $grants,
    ) {
    }

    /**
     * <a id="le-cout-resolu"></a>
     * **404 — le coût de cette capacité sur CE plateau**, remise imprimée comprise (356.4.a).
     *
     * Posé sur l'activation **une fois**, par l'énumérateur qui tient le plateau
     * ({@see RiftboundActivation::withCost()}) : les lecteurs d'après — la payabilité, le journal,
     * `PlayCard::complete()` — lisent alors le même nombre sans savoir qu'une remise existe.
     *
     * **Rien n'est mémorisé** : les deux entrées de cette classe reconstruisent leurs activations
     * à chaque requête, donc une rune dépensée entre l'offre et le paiement fait remonter le prix
     * (358.2) — la propriété que `CostModifier` `#derive-jamais-stocke` promet.
     */
    private function resolved(
        Boardgame $board,
        int $seatIndex,
        CardInstance $source,
        RiftboundActivation $activation,
        ?ChainItem $item = null,
    ): RiftboundActivation {
        // 206.1 / 356.4 (task-201) — une remise d'ACTIVATION du Board (`CostResolver` `#les-remises-dactivation`)
        // atteint aussi une capacité qui n'imprime aucune remise : le prix est donc toujours demandé, et
        // l'activation n'est réécrite que s'il a bougé.
        $resolved = $this->costs->totalForAbility(
            $board,
            $seatIndex,
            $activation->costs,
            $source,
            printedDiscount: $this->discounts->resolve($board, $seatIndex, $source, $activation, $item),
            empower: $activation->restriction === ActivationRestriction::NotEmpowered,
        );

        return $activation->discount === null && $resolved == $activation->costs->resources
            ? $activation
            : $activation->withCost($resolved);
    }

    /**
     * Les classifications imprimées de cette source (150.1) — un passe-plat, jamais une lecture de
     * plus : « *activated abilities of units* » borne par le TYPE de la carte qui porte la capacité.
     *
     * @return list<string>
     */
    private function typesOf(CardInstance $card): array
    {
        return $this->printed->cardTypesOf($card);
    }

    /**
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<RiftboundActivation>
     */
    public function of(Boardgame $board, int $seatIndex, array $base): array
    {
        return $this->onBoard($board, $seatIndex, $base)['offered'];
    }

    /**
     * **377.2.b — les activations que SEULE leur condition d'usage retire de l'offre.**
     *
     * <a id="restriction"></a>
     * ## Pourquoi celle-ci produit un verdict là où les deux autres bornes n'en produisent aucun
     *
     * Trois choses retirent une capacité de l'offre — un coût non standard incomplétable
     * (`#completable`), un coût de ressources impayable (`#payable`), et une condition d'usage
     * fausse — et une seule mérite d'être **dite au joueur**. Les deux premières se lisent sur le
     * plateau qu'il regarde : une source épuisée porte sa marque, un Rune Pool trop court se
     * compte. La troisième ne se lit nulle part — « *Play only if not Empowered* » est un texte de
     * mot-clef que la 827.1.c.1 **déplie** et que la carte n'imprime pas toujours (deux `Kayle,
     * Justified` abrègent leur rappel).
     *
     * D'où cette seconde sortie, et **d'où sa borne** : elle ne rend une activation que si la
     * restriction est le **seul** obstacle. Une capacité impayable *et* restreinte n'y figure pas —
     * la griser sous « déjà Empowered » nommerait le second obstacle en taisant le premier, ce qui
     * est exactement le refus fabriqué que `RiftboundSeatGestures` `#jamais-un-verdict-invente`
     * interdit.
     *
     * **Ce n'est pas une seconde énumération** : `enumerate()` fait le tour une fois et range dans
     * l'une ou l'autre liste, la stance de `#un-seul-enumerateur`. Deux boucles auraient fini par
     * offrir ce que l'autre grise.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<RiftboundActivation>
     */
    public function restrictedOn(Boardgame $board, int $seatIndex, array $base): array
    {
        return $this->onBoard($board, $seatIndex, $base)['restricted'];
    }

    /**
     * **Le tour unique des sources du Board, et les DEUX listes qu'il produit** (`#restriction`).
     *
     * C'est elle que `RiftboundSeatOffer::of()` appelle, et pas les deux raccourcis ci-dessus : le
     * balayage résout un paiement par capacité (`PaymentSolver`), donc le faire deux fois par
     * requête doublerait ce coût pour rendre exactement les mêmes objets. Les deux raccourcis
     * restent pour qui ne veut qu'une des listes.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return array{offered: list<RiftboundActivation>, restricted: list<RiftboundActivation>}
     */
    public function onBoard(Boardgame $board, int $seatIndex, array $base): array
    {
        $window = $this->windowOn($board, $seatIndex);

        if ($window === false) {
            return ['offered' => [], 'restricted' => []];
        }

        $player = $board->player($seatIndex);
        $sources = $this->paymentSources->on($base);
        $activations = [];
        $restricted = [];

        foreach ($this->sourcesOnBoard($board, $seatIndex) as $card) {
            // 818.1.c.3 (task-219) — une activation par FORME d'un coût à alternatives (`RiftboundActivation` `#deux-formes`).
            foreach (array_merge(...array_map(
                static fn (RiftboundActivation $activation): array => $activation->offeredForms(),
                $this->activationsOf($board, $seatIndex, $card),
            )) as $activation) {
                if (!$this->usableBy($board, $seatIndex, $card, $activation)) {
                    continue;
                }

                // 356.4.a — le prix AVANT toute question de payabilité (`#le-cout-resolu`) :
                // l'offre, le journal et le paiement doivent lire le même nombre.
                $activation = $this->resolved($board, $seatIndex, $card, $activation);
                // <a id="les-exemplaires"></a>
                // 136.2.c (task-190) — une capacité de la SOURCE existe autant de fois que son texte
                // (`TextCopies` `#la-source-unique`) ; une capacité empruntée ou accordée vient d'un
                // autre texte, une fois (`RiftboundActivation` `#les-exemplaires`).
                $copies = $activation->borrowed ? 1 : TextCopies::of($board, $card, $this->printed);
                $activation = $activation->withCopies($copies);

                // 442.1.c.1 (task-200) — la borne d'Empower de la source, lue sur le plateau pour la
                // restriction `not_empowered` (`RiftboundActivation` `$empowerBound`).
                if ($activation->restriction === ActivationRestriction::NotEmpowered) {
                    $activation = $activation->withEmpowerBound($this->grants->empowermentBound($board, $card));
                }

                // 357.2 — voir `#completable`. Un coût non standard se compare à un ÉTAT de la
                // source, pas à un nombre : une source déjà épuisée ne peut pas payer un `exhaust`
                // (415.4) et une unité sans compteur ne peut pas payer un `spend_buff` (702.2.b.1).
                if (!$this->nonStandardCostsPayable($board, $player, $card, $activation)) {
                    continue;
                }

                // 404/405 — voir `#payable`. Une capacité impayable n'est pas offerte, exactement
                // comme une carte de la main dont le coût ne se couvre pas.
                // 377.2.b — ce que ce paiement paie est une ACTIVATION (400) de CETTE source,
                // donc une poche « *only to play spells* » ne le couvre pas et une poche
                // « *activated abilities of units* » le couvre ({@see Payable} `#ce-quon-paie`).
                $payable = Payable::activating($this->typesOf($card), $board->showdown() !== null);

                $options = $this->solver->options(
                    $activation->cost(),
                    $sources,
                    $player->spendableEnergy($payable),
                    $player->spendablePower($payable),
                );

                if ($options === []) {
                    continue;
                }

                // 806.1.c.2 / 813.1.c.2 — voir `#un-seul-enumerateur`. Le moment décide de la
                // permission EXIGÉE, et la capacité doit la porter : hors de la Main Phase, une
                // capacité nue n'a aucun chemin jusqu'ici.
                if ($window !== null && !$activation->carries($window)) {
                    continue;
                }

                // 403.3 — voir `#ciblable`. Après le coût et le moment, avant la restriction : une
                // capacité qu'aucune cible ne satisfait n'est pas activable du tout, donc elle ne
                // s'offre ni ne se grise (`#restriction` ne parle que d'un obstacle d'ÉTAT).
                if (!$this->targetable($board, $seatIndex, $card, $activation)) {
                    continue;
                }

                // 377.2.b — voir `#restriction`. En DERNIER, et c'est ce qui rend le verdict
                // honnête : tout ce qui précède est satisfait, donc la restriction est bien le seul
                // obstacle de ce qui atterrit dans la seconde liste.
                if (!$activation->restrictionIsMet($board, $card)) {
                    $restricted[] = $activation
                        ->restrictedBy($activation->unmetRestriction($board, $card))
                        ->withOptions($options);

                    continue;
                }

                $activations[] = $activation->withOptions($options);
            }
        }

        return ['offered' => $activations, 'restricted' => $restricted];
    }

    /**
     * **337.1 / 405 — l'activation que l'item Pending de ce siège désigne**, avec ses façons de la
     * payer sur le plateau **courant**.
     *
     * <a id="pas-of"></a>
     * ## Pourquoi ce n'est pas `of()` avec un filtre, et c'est la subtilité de cette classe
     *
     * `of()` répond à « que puis-je déclarer **maintenant** ? », donc elle commence par vérifier le
     * moment — et le moment d'un paiement est un état **Closed** (402.1), que la 381 refuse. Elle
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
        $source = $board->findCard($item->sourceInstanceId());

        if ($source === null) {
            return null;
        }

        $player = $board->player($seatIndex);
        $sources = $this->paymentSources->on($base);

        // 479.3 (task-149) — le TEXTE emprunté se lit dans la liste de SA carte, et la source
        // reste celle qui paie (`ChainItem` `#la-capacite-empruntee`).
        $text = $item->borrowedCardId ?? $source->cardId;

        foreach ($this->effects->addressedActivations($text, $item->sourceInstanceId()) as $activation) {
            if ($activation->abilityIndex !== $item->sourceAbilityIndex) {
                continue;
            }

            // 818.1.c.3 (task-219) — la forme que l'item a déclarée (`RiftboundActivation` `#la-forme-retenue`).
            $activation = $activation->forItem($item);

            if ($item->borrowedCardId !== null) {
                $activation = $activation->borrowedBy($item->sourceInstanceId());
            }

            // 356.4.a — relu sur le plateau COURANT, donc une rune dépensée depuis la déclaration
            // fait remonter le reste dû (358.2, `#le-cout-resolu`).
            $activation = $this->resolved($board, $seatIndex, $source, $activation, $item);

            $payable = Payable::activating($this->typesOf($source), $board->showdown() !== null);

            $options = $this->solver->options(
                $activation->cost(),
                $sources,
                $player->spendableEnergy($payable),
                $player->spendablePower($payable),
            );

            // Les options peuvent être VIDES ici sans que ce soit une erreur : le joueur a déclaré
            // trop tôt et n'a plus de quoi payer. C'est ce que la 445.2.a lui laisse défaire, donc
            // l'activation est rendue quand même — avec `coveredByPool()` à `false`.
            //
            // **Les coûts non standard ne sont PAS revérifiés ici**, et c'est délibéré : ils sont
            // payés dans le même pas que la finalisation (357.2 → 407), donc rien ne peut les
            // rendre incomplétables entre la déclaration et le paiement. Les revérifier ferait
            // disparaître l'item Pending d'un joueur qui a encore le droit d'y renoncer (445.2.a).
            return $options === [] ? $activation : $activation->withOptions($options);
        }

        return null;
    }

    /**
     * **357.2 / 415.4 — ce que la SOURCE peut payer avec elle-même, sur ce plateau-ci.**
     *
     * <a id="completable"></a>
     * ## Un coût non standard se compare à un ÉTAT, pas à un nombre
     *
     * C'est ce qui le distingue d'un coût de ressources, et c'est écrit dans la règle :
     *
     * ```
     * 415.4.     When Exhausting is listed as a Cost, then the Action must be able to be completed
     *            for the cost to be paid.
     * 702.2.b.1. A buff cannot be spent from a Unit that does not have a buff.
     * ```
     *
     * Le Rune Pool se compare à un total et se remplit en tapant une rune de plus ; une source déjà
     * épuisée, elle, **ne le sera pas davantage ce tour-ci** (416.1 ne redresse qu'à l'Awakening).
     * Les deux ne se lisent donc pas pareil du côté de l'offre : un coût de ressources impayé laisse
     * la capacité **offerte** tant qu'un tap peut le couvrir (`#payable` passe par `PaymentSolver`),
     * un coût non standard incomplétable la **retire**.
     *
     * **C'est la même question que `PlayCard::assertNonStandardCostsPayable()` `#deux-familles`,
     * posée par l'offre plutôt que par la règle** — `RiftboundMoveView` `#retenue` demande que les
     * deux lisent la même chose, et la différence est qu'ici elle rend un booléen là où l'autre
     * lève.
     *
     * **Une conséquence observable et voulue** : une capacité à `exhaust:self` n'est offerte
     * **qu'une fois par tour** (415.1.b), ce qui est exactement la répétabilité que la 377 décrit —
     * « *repeatable effects with a cost* », le coût étant ce qui la borne.
     */
    private function nonStandardCostsPayable(
        Boardgame $board,
        Player $player,
        CardInstance $source,
        RiftboundActivation $activation,
    ): bool {
        // 730.2 — l'XP se compare à un SOLDE et non à un état de l'objet, donc la question est
        // posée au joueur (729.1) et pas à la source. Elle est ici parce que c'est la même
        // famille de la 357.2, et le même moment : une capacité qu'on ne peut pas payer n'est pas
        // offerte (`ActivationCosts` `#lxp-nest-pas-un-cout-de-soi`).
        if ($player->xp() < $activation->xpCost()) {
            return false;
        }

        // 417.3 — « *the action must be able to be completed for the cost to be paid* », et
        // l'exemple de la règle EST une carte du corpus : « *If they have no cards in their trash,
        // they can't activate the ability, because they can't pay its cost.* » C'est donc la 403.3
        // qui l'écarte de l'offre, et non un refus au moment de payer.
        $recycle = $activation->costs->recycle;

        if ($recycle !== null
            && !$recycle->payableWith($this->zones->legalFor($board, $player->index, $recycle->requirement))
        ) {
            return false;
        }

        // 403.3 / 428 (task-213) — la carte du Trash à bannir ({@see \App\Plugin\Riftbound\Game\Play\ActivationBanish}).
        $banished = $activation->costs->banished;

        if ($banished !== null
            && !$banished->payableWith($this->zones->legalFor($board, $player->index, $banished->requirement))
        ) {
            return false;
        }

        // 403.3 — le JUMEAU du précédent sur l'autre zone (task-114, ⚖️ n°2 option A). Le règlement
        // n'écrit la phrase de la 417.3 que pour le recyclage, donc une défausse impayable tombe
        // sous la règle générale : « *If legal options are not available for an Activated Ability,
        // it is not legal to activate it* ». Une main sans carte du type demandé rend l'activation
        // **ABSENTE** et jamais grisée, et la 423.4 (« *as many as possible* ») ne s'y applique
        // pas — elle borne une INSTRUCTION ({@see ActivationDiscard} `#quatre-cent-deux-trois`).
        $discard = $activation->costs->discard;

        if ($discard !== null
            && !$discard->payableWith($this->zones->legalFor($board, $player->index, $discard->requirement))
        ) {
            return false;
        }

        // 403.3 / 429.1.a (task-149) — le TROISIÈME : un objet ami du Board à tuer, hors la source
        // ({@see \App\Plugin\Riftbound\Game\Play\ActivationKill} `#pas-la-source`).
        $kill = $activation->costs->kill;

        if ($kill !== null
            && !$kill->payableWith($this->zones->legalFor($board, $player->index, $kill->requirement, $source->instanceId))
        ) {
            return false;
        }

        foreach ($activation->nonStandardCosts() as $cost) {
            $payable = match ($cost) {
                ActivationCost::Exhaust => !$source->isExhausted(),
                ActivationCost::SpendBuff => $source->isBuffed(),
                // 429.1.a.1 — un objet du Board peut toujours mourir.
                ActivationCost::Kill => true,
                // 428.2 — rien n'empêche un objet du Board d'être banni.
                ActivationCost::Banish => true,
                // 443.1.a.1 — « *will do nothing* » sur un objet qui n'est pas Empowered, donc le
                // coût ne serait pas payé (`ActivationCost` `#completable`).
                ActivationCost::Disempower => $source->isEmpowered(),
            };

            if (!$payable) {
                return false;
            }
        }

        return true;
    }

    /**
     * **381 + 145.2 / 151.2** — le moment, posé une fois pour tout le plateau (`#payable`).
     *
     * Les trois bornes sont celles de `PlayCard::assertActivationTiming()`, et c'est voulu : cette
     * liste est l'offre, l'autre est le refus, et `RiftboundMoveView` `#retenue` demande que les
     * deux lisent la même chose. La différence est qu'ici elles rendent une liste **vide** plutôt
     * qu'une exception — ne rien offrir n'est pas une erreur.
     */
    private function windowOn(Boardgame $board, int $seatIndex): ActivationPermission|null|false
    {
        // 338.1.a.2 — une Chain non vide est un Closed State (310.2), et seule une `[Reaction]`
        // y est légalement timée. Cette branche vient EN PREMIER, et c'est la lecture que le
        // Smart Pass fait déjà dans le même ordre (`RiftboundSeatOffer` `#smart-pass-showdown`) :
        // un Showdown dont la Chain n'est pas vide est d'abord un Closed State (336).
        if (!$board->chainIsEmpty()) {
            return ActivationPermission::Reaction;
        }

        // 308.1.a / 806.1.c.2 — un Showdown Open n'ouvre qu'aux `[Action]` et `[Reaction]`, et la
        // seconde porte la première (813.1.b), donc `carries()` accepte les deux sous ce mot.
        if ($board->showdown() !== null) {
            return ActivationPermission::Action;
        }

        // 381 — « *on the Controlling Player's Turn and during an Open State* ». Aucune permission
        // n'est exigée ici : c'est la fenêtre par défaut, et les deux mots-clefs y sont inclusifs
        // (806.2, 813.2).
        return $board->turnPlayerIndex() === $seatIndex ? null : false;
    }

    /**
     * <a id="ciblable"></a>
     * **403.3 — cette capacité a-t-elle de quoi cibler, ici et maintenant ?**
     *
     * « *If legal options are not available for an Activated Ability, it is not legal to activate
     * it* » : le pendant exact de la 355.8 pour une carte, que `RiftboundPlayableCards` consulte
     * déjà par `satisfiable()`. Les deux appellent le **même** service, donc l'offre et
     * l'énumération des candidates ne peuvent pas diverger
     * ({@see RiftboundTargetChoice::satisfiableAbility()} `#la-402-3-a-un-producteur`).
     *
     * **La SOURCE est passée, et c'est ce qui la distingue de la 355.8** : une capacité n'a pas
     * quitté sa zone (377.3.a.1), donc son « *here* » a un référent (359.3.f.1) — là où une carte
     * en main n'en a aucun (`RiftboundTargetChoice` `#ici-sans-carte`).
     *
     * **Elle est lue APRÈS le coût et le moment**, pour la raison qui met `#restriction` en
     * dernier : chaque garde suppose que les précédentes ont répondu, donc l'ordre est ce qui rend
     * un refus attribuable à ce qu'il nomme.
     */
    private function targetable(
        Boardgame $board,
        int $seatIndex,
        CardInstance $card,
        RiftboundActivation $activation,
    ): bool {
        return $this->targets->satisfiableAbility(
            $board,
            $seatIndex,
            // 479.3 — la carte du TEXTE, qui n'est celle de la source que hors d'un emprunt.
            $activation->cardId,
            $activation->abilityIndex,
            $card->instanceId,
        );
    }

    /**
     * 479.3.a (task-200) — les capacités activées qu'un EFFET ACTIF accorde à cet objet pour sa durée
     * (`RiftboundActivation` `#accordee-par-un-effet`) : le texte est celui de la carte qui l'accorde,
     * la source est l'objet qui la reçoit — une capacité empruntée (`borrowedBy()`).
     *
     * @return list<RiftboundActivation>
     */
    private function grantedByEffects(Boardgame $board, CardInstance $card): array
    {
        $activations = [];

        foreach ($board->activeEffects() as $effect) {
            if ($effect->operation !== ModifierOperation::GrantAbility || $effect->targetInstanceId !== $card->instanceId
                || $effect->grantedCardId === null || $effect->grantedIndex === null
            ) {
                continue;
            }

            foreach ($this->effects->grantedByEffectActivations($effect->grantedCardId, $card->instanceId) as $activation) {
                if ($activation->abilityIndex === $effect->grantedIndex) {
                    $activations[] = $activation->borrowedBy($card->instanceId);
                }
            }
        }

        return $activations;
    }

    /**
     * <a id="emprunter"></a>
     * **Les capacités activées que cette source porte** — les siennes, puis celles qu'elle
     * EMPRUNTE (479.3, task-149, `Heimerdinger, Inventor`).
     *
     * Un emprunt se RELIT à chaque offre (363) : les prêteurs sont les objets amis du Board et de la
     * Legend Zone que la population de la passive admet ({@see BorrowedAbilitiesShape}), la
     * source exceptée, et une capacité n'est prêtée que si son coût porte `[Exhaust]` — c'est la
     * SOURCE qui s'épuise, « *me* » la désignant (359.3.f.1). Deux prêteurs de la même carte
     * prêtent la même capacité une fois : l'identifiant est clefé par la carte, pas par l'objet.
     * **Seules les capacités IMPRIMÉES sont prêtées** — un emprunteur n'en prête aucune à un
     * autre, ce qui ferme la boucle de deux emprunteurs l'un en face de l'autre.
     *
     * @return list<RiftboundActivation>
     */
    private function activationsOf(Boardgame $board, int $seatIndex, CardInstance $card): array
    {
        $activations = [
            ...$this->effects->activations($card->cardId, $card->instanceId),
            // 828.1.c (task-200) — une activée sous `[Empowered]` n'existe que sur une source Empowered
            // ({@see EmpoweredAbility} `#une-activee-sous-lenveloppe`) : ni offerte ni grisée autrement.
            ...($card->isEmpowered() ? $this->effects->empoweredActivations($card->cardId, $card->instanceId) : []),
            ...$this->grantedTo($board, $seatIndex, $card),
            ...$this->grantedByEffects($board, $card),
        ];
        $lenders = $this->effects->lendersOf($card->cardId);

        if ($lenders === null) {
            return $activations;
        }

        $lent = [];

        foreach ($this->sourcesOnBoard($board, $seatIndex) as $lender) {
            if ($lender->instanceId === $card->instanceId || isset($lent[$lender->cardId])) {
                continue;
            }

            $admitted = false;

            foreach ($this->typesOf($lender) as $type) {
                $admitted = $admitted || $lenders->admitsType($type);
            }

            if (!$admitted || $lender->controllerIndex() !== $seatIndex) {
                continue;
            }

            $lent[$lender->cardId] = true;

            foreach ($this->effects->activations($lender->cardId, $card->instanceId) as $activation) {
                if ($activation->costs->has(ActivationCost::Exhaust)) {
                    $activations[] = $activation->borrowedBy($card->instanceId);
                }
            }
        }

        return $activations;
    }

    /**
     * <a id="accordees"></a>
     * **479.3.a — les capacités activées que les passives du Board ACCORDENT à cet objet**
     * (`Forge of the Fluft`, task-171 — {@see GrantedActivationShape} `#la-capacite-accordee`).
     *
     * Chaque objet des deux Boards et chaque carton de Battlefield est interrogé : la passive vise
     * des objets AMIS de son contrôleur (740.1.a) — celui d'un Battlefield se lit sur le lieu
     * (190.6.a), et un lieu sans contrôleur n'a pas d'ami (190.6.d) —, de ses types, sous sa
     * condition relue maintenant (363). La capacité est EMPRUNTÉE par l'objet (`borrowedBy()`) : il
     * la paie et l'active, le texte reste sur la carte qui l'accorde, à son rang.
     *
     * @return list<RiftboundActivation>
     */
    private function grantedTo(Boardgame $board, int $seatIndex, CardInstance $card): array
    {
        $granted = [];

        foreach ($this->granters($board) as [$granter, $controller]) {
            foreach ($this->effects->grantedActivationPopulations($granter->cardId) as $index => $population) {
                // 740.1.a — l'objet doit être AMI du contrôleur de la passive, sauf pour une population
                // des deux camps (`GrantedActivationPopulation` `#les-deux-camps`, task-187).
                if ((!$population->anySide && $controller !== $seatIndex)
                    || !$population->admitsTypes($this->typesOf($card))
                    || ($population->here && !$this->atTheGrantersLocation($board, $granter, $card))
                    || ($population->condition !== null
                        && ($controller === null
                            || !$population->condition->isSatisfiedBy($board, $controller, $granter->instanceId, EventFacts::none())))
                ) {
                    continue;
                }

                foreach ($this->effects->grantedActivations($granter->cardId, $card->instanceId) as $activation) {
                    if ($activation->abilityIndex === $index) {
                        $granted[] = $activation->borrowedBy($card->instanceId);
                    }
                }
            }
        }

        return $granted;
    }

    /** 359.3.f.1 — l'objet est-il à la Location de la passive (199.1 : un lieu est sa propre Location) ? */
    private function atTheGrantersLocation(Boardgame $board, CardInstance $granter, CardInstance $card): bool
    {
        $here = $board->locationOfDesignated($granter->instanceId) ?? $board->locationOf($granter->instanceId);

        return $here !== null && $here === $board->locationOf($card->instanceId);
    }

    /**
     * `#accordees` — les objets du Board avec leur contrôleur ; un Battlefield sans contrôleur rend
     * `null` (190.6.d).
     *
     * @return list<array{0: CardInstance, 1: int|null}>
     */
    private function granters(Boardgame $board): array
    {
        $granters = [];

        foreach ($board->players() as $player) {
            foreach ([...$player->base->cards(), ...$player->legendZone->cards()] as $object) {
                $granters[] = [$object, $object->controllerIndex()];
            }
        }

        foreach ($board->battlefields() as $battlefield) {
            foreach ($battlefield->units->cards() as $unit) {
                $granters[] = [$unit, $unit->controllerIndex()];
            }

            $granters[] = [$battlefield->card, $battlefield->controllerIndex()];
        }

        return $granters;
    }

    /**
     * Les Game Objects que ce siège contrôle sur le Board (380) — voir `#deux-zones`.
     *
     * @return list<CardInstance>
     */
    private function sourcesOnBoard(Boardgame $board, int $seatIndex): array
    {
        $player = $board->player($seatIndex);
        $sources = $player->base->cards();

        foreach ($board->battlefields() as $battlefield) {
            foreach ($battlefield->unitsOf($seatIndex) as $unit) {
                $sources[] = $unit;
            }
        }

        // 107.4 — **le Champion Legend est sur le Board**, et c'est un Game Object (107.4.c). La
        // 380 (« *while on the Board* ») le vise donc au même titre qu'un permanent de la Base, et
        // c'est la SEULE des trois zones qui n'ait pas d'autre porte : un Legend n'est jamais joué
        // depuis une main (`RiftboundPlayableCards` `#jouable` ne le classe pas), donc oublier
        // cette ligne rendrait ses capacités activées **inatteignables pour toujours** plutôt que
        // tard.
        foreach ($player->legendZone->cards() as $legend) {
            $sources[] = $legend;
        }

        // 190.6 (task-215) — le carton de chaque Battlefield : ses capacités sont à son contrôleur (190.6.a), ou au
        // joueur qu'elles nomment (190.6.c) — `usableBy()` trie (`#chaque-joueur-a-son-tour`).
        foreach ($board->battlefields() as $battlefield) {
            $sources[] = $battlefield->card;
        }

        return $sources;
    }

    /**
     * <a id="chaque-joueur-a-son-tour"></a>
     * **190.6.a / 190.6.c / 304 — ce siège peut-il utiliser cette capacité ?** Toute source autre qu'un carton de
     * Battlefield est déjà la sienne (`sourcesOnBoard()`). Celle d'un lieu est à son contrôleur, sauf quand elle
     * NOMME chaque joueur (`ActivationRestriction` `#chaque-joueur-a-son-tour`, `Black Market`) : elle est alors au
     * joueur du tour, et à lui seul — « *on their turn* ».
     */
    private function usableBy(Boardgame $board, int $seatIndex, CardInstance $card, RiftboundActivation $activation): bool
    {
        $eachPlayer = $activation->restriction === ActivationRestriction::OncePerOwnTurn;

        if ($eachPlayer && $board->turnPlayerIndex() !== $seatIndex) {
            return false;
        }

        foreach ($board->battlefields() as $battlefield) {
            if ($battlefield->card->instanceId === $card->instanceId) {
                return $eachPlayer || $battlefield->controllerIndex() === $seatIndex;
            }
        }

        return true;
    }
}
