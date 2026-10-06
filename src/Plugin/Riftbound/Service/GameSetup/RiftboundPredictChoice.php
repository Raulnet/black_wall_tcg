<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\PoolCandidates;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Replacement\LookBeforeReveal;

/**
 * **La question qu'une PRÉDICTION pose** (436.1) — quelles cartes du dessus du Main Deck sont
 * désignables, et le rang de l'instruction qui demande.
 *
 * Le jumeau de {@see RiftboundDiscardChoice}, et la parenté va jusque dans ce qui les sépare :
 *
 * | | 422.1.a — la défausse | 436.1 — la prédiction |
 * |---|---|---|
 * | **où** | la main du choisissant (108.7) | le dessus de son Main Deck (108.2.a) |
 * | **le geste** | défausser (422) | recycler (416) |
 * | **zéro** | interdit (422.4, « *as many as possible* ») | **une réponse** (436.1.a, « *any number of them* ») |
 * | **la sortie** | `remaining` tombe à zéro | ça, **ou** `predict:{rang}:keep` |
 *
 * <a id="rien-nest-stocke"></a>
 * ## Les cartes regardées sont RECOMPUTÉES, jamais stockées
 *
 * Ce sont les `remaining` premières du Main Deck, relues à chaque question depuis l'ordre du deck.
 * C'est exact et ne peut pas vieillir : recycler l'une d'elles l'envoie **au fond** (416), donc le
 * dessus se referme tout seul et le compte dû décroît du même pas. La 340.1 interdit par ailleurs
 * que quoi que ce soit d'autre se produise pendant la résolution.
 *
 * Un `lookedAt[]` sur le plateau aurait été une **seconde vérité** à tenir d'accord avec l'ordre du
 * deck — la stance de `RiftboundDiscardChoice` `#recompile`, appliquée à une zone plutôt qu'à une
 * compilation, et ce qui garde le schéma 1.31 à une valeur de plus dans un champ existant.
 *
 * <a id="le-dessus-en-premier"></a>
 * **Le dessus du Main Deck est la DERNIÈRE carte de la zone** (`Draw::fromMainDeck()`), donc les
 * candidates sont servies en ordre de **regard** — la carte du dessus d'abord. Servir l'ordre de
 * stockage aurait affiché « la troisième » là où le joueur regarde la première.
 *
 * <a id="prive"></a>
 * ## C'est une zone PRIVÉE, comme la main, et pour la même conséquence
 *
 * La 108.2.a fait du Main Deck de l'Information Privée : on regarde le dessus de **son** deck. La
 * projection **omet** donc le `detail` pour l'autre siège, exactement comme pour une défausse
 * (`RiftboundSessionProjection` `#detail-de-defausse`) — l'offre, elle, reste une, et
 * `POST /action` vérifie contre cette liste-là.
 */
final readonly class RiftboundPredictChoice
{
    public function __construct(
        private RiftboundHandView $cards,
        private RiftboundChoiceActions $actions,
        // 424.4.a — de quoi dire si une carte regardée satisfait le filtre du « *you may reveal a
        // GEAR from among them* » (`#parmi-ce-quon-regarde`). C'est le corpus, et la seule porte
        // que `Game/` ait vers lui (§7.3).
        private PrintedCharacteristics $printed,
        // 424 / 436.1 — le lecteur UNIQUE de la population d'un lot (task-136) : le MÊME que celui
        // que l'arrêt et la réponse consultent, sans quoi l'offre et le geste pourraient diverger
        // ({@see \App\Plugin\Riftbound\Game\Effect\PoolCandidates} `#jamais-deux-listes`).
        private PoolCandidates $candidates,
    ) {
    }

    /**
     * **436.1** — ce que le siège attendu regarde, ou `null` quand aucune prédiction n'attend.
     *
     * Deux façons de rendre `null`, et aucune n'est une erreur : aucune résolution n'est arrêtée
     * sur une prédiction, ou toutes les désignations ont été faites. La troisième que l'on
     * attendrait, « le deck est vide », n'existe pas : la 436.4 borne le compte dû au moment où la
     * question se pose (`PlayCard` `#quatre-vingt-deux-quatre`), donc une attente `choice` a
     * toujours au moins une candidate.
     *
     * @return array{suspended: SuspendedResolution, actions: list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string}>}|null
     */
    public function outstanding(Boardgame $board, ?CompiledEffect $effect = null): ?array
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered()) {
            return null;
        }

        // Le discriminant vit sur l'ARRÊT et pas ici ({@see \App\Plugin\Riftbound\Game\Play\SuspensionStage}
        // `#predict`), parce que c'est lui qui sait ce qu'il a demandé. Décrire un dessus de deck
        // devant une question de défausse servirait à l'écran des cartes que `POST /action`
        // refuserait, et le refus se lirait comme une règle du jeu.
        if (!$suspended->stage->asksForACardOnTopOfTheDeck()) {
            return null;
        }

        // 424.4.a — la SECONDE source de cet arrêt, et elle n'offre pas la même chose
        // (`#parmi-ce-quon-regarde`). Le discriminant vit sur le PAS et non sur l'arrêt, parce que
        // c'est la carte qui décide : un `[Predict N]` fait recycler, un « *you may reveal one from
        // among them* » fait prendre.
        $step = $effect?->steps[$suspended->stepIndex] ?? null;

        // <a id="le-regard"></a>
        // 370.1.b (task-189) — la QUATRIÈME source de cet arrêt, lue la PREMIÈRE parce qu'elle s'ouvre
        // sur un rang qui porte aussi l'une des trois autres : le regard qu'un Replacement fait précéder
        // une révélation (`PlayCard` `#regarder-avant-de-reveler`). Une carte — le dessus du deck d'où
        // le pas révélera —, et la garder est une réponse. Le discriminant vit sur l'ITEM (sa marque).
        if (LookBeforeReveal::isOpen($board->topChainItem(), $suspended->stepIndex)) {
            $deck = LookBeforeReveal::deckOf($board, $suspended->seatIndex, $step)->cards();
            $top = $deck === [] ? [] : [$deck[count($deck) - 1]];

            return [
                'suspended' => $suspended,
                'actions' => [
                    ...$this->actions->forHand($suspended->stepIndex, $this->cards->describe($top)),
                    $this->actions->keepAction($suspended->stepIndex, '370.1.b'),
                ],
            ];
        }

        // <a id="parmi-un-lot"></a>
        // 424 / 436.1 — la TROISIÈME source de cet arrêt (task-136), et le SECOND énumérateur que
        // le même `stage` porte : « *Reveal the top 2. You may play one.* » désigne dans un LOT, et
        // ce qu'on en fait est un `play` (419.3) ou un changement de zone (124) au lieu d'un
        // recyclage. Le discriminant vit sur le PAS et non sur l'arrêt, la discipline de la ligne
        // du dessous : c'est la carte qui décide.
        $pool = $step?->poolSelectionStep();

        if ($pool !== null) {
            // 355.15 — l'item qui résout porte les cibles figées qu'une borne de Might relit
            // (`PoolSelection` `#une-borne-de-might`).
            $top = $board->chain()->top();
            $item = $top !== null
                && ($top->instanceId === $suspended->instanceId || $top->sourceInstanceId() === $suspended->instanceId)
                ? $top
                : null;
            $described = $this->cards->describe($this->candidates->forStep($board, $suspended->seatIndex, $pool, $item));

            return [
                'suspended' => $suspended,
                'actions' => [
                    ...$this->actions->forHand($suspended->stepIndex, $described),
                    // 355.13 / 436.1.a — « *You may play ONE* » : zéro est une réponse, et c'est la
                    // MÊME entrée d'offre que celle d'une prédiction. Elle est ABSENTE quand la
                    // carte écrit « *Put 1 into your hand* » — il n'y a rien à décliner, et offrir
                    // un « je garde tout » ferait une réponse que la carte ne donne pas.
                    ...($pool->fromPool?->optional === true
                        ? [$this->actions->keepAction($suspended->stepIndex)]
                        : []),
                ],
            ];
        }

        if ($step?->revealsFromAmongTheTop() === true) {
            return [
                'suspended' => $suspended,
                // 436.1.a n'a AUCUN occupant ici : le renoncement a déjà eu lieu, à l'arrêt
                // précédent (`rescost:decline:`, 383.3.a.3). Offrir un second « je garde tout »
                // ferait deux façons de dire non, et la seconde referait un chemin que la 359.3.e.6
                // a déjà refermé.
                'actions' => $this->actions->forHand(
                    $suspended->stepIndex,
                    $this->cards->describe($this->revealable($board, $suspended, $step)),
                ),
            ];
        }

        $described = $this->cards->describe($this->topOf($board, $suspended));

        return [
            'suspended' => $suspended,
            // 436.1.a — « *any number of them* » : le renoncement est une entrée de la MÊME offre, le
            // précédent de `basecost:decline:` (383.3.a). Il est posé en QUEUE pour que
            // `first_card_in_hand` — une politique qui prend la première — ne renonce pas par
            // accident : une politique qui garde doit le dire, et c'est `keeps_top_card`.
            'actions' => [
                ...$this->actions->forHand($suspended->stepIndex, $described),
                $this->actions->keepAction($suspended->stepIndex),
            ],
        ];
    }

    /**
     * <a id="parmi-ce-quon-regarde"></a>
     * **424.4.a — les cartes REGARDÉES que le filtre admet**, dans l'ordre du regard.
     *
     * ```
     * 424.4.a. … "Reveal 2 cards from the top of your Main Deck. Put one into your hand and
     *          Recycle the other" …
     * ```
     *
     * **Le LECTEUR UNIQUE de cette population**, et c'est ce qui rend l'offre vraie : la même
     * méthode dit si `rescost:accept:` peut être offert ({@see RiftboundResolutionCost}
     * `#une-offre-doit-etre-vraie`) et quelles candidates l'attente sert. Deux lectures auraient
     * pu proposer d'accepter une question sans réponse — `#jamais-deux-listes` posé sur une
     * population plutôt que sur une liste.
     *
     * **Les N cartes se relisent du deck** (`#rien-nest-stocke`) : rien ne bouge entre le regard et
     * la question, la 340.1 interdisant qu'autre chose se produise pendant une résolution.
     *
     * @return list<CardInstance>
     */
    public function revealable(Boardgame $board, SuspendedResolution $suspended, EffectStep $step): array
    {
        $requirement = $step->amongRequirement;

        if ($requirement === null) {
            return [];
        }

        // 424.4.a (task-189) — le lot regardé, recyclées d'un regard comprises (`LookBeforeReveal`
        // `#le-lot-regarde`) : sans regard, le préfixe des N cartes du dessus.
        $looked = LookBeforeReveal::lotOf(
            $board->player($suspended->seatIndex)->mainDeck,
            $board->topChainItem(),
            $suspended->stepIndex,
            (int) $step->amount,
        );

        $admitted = [];

        foreach ($looked as $card) {
            foreach ($this->printed->cardTypesOf($card) as $typeId) {
                if ($requirement->admitsType($typeId)) {
                    $admitted[] = $card;

                    break;
                }
            }
        }

        return $admitted;
    }

    /**
     * Les `remaining` cartes du DESSUS, dans l'ordre où on les regarde (`#le-dessus-en-premier`).
     *
     * @return list<CardInstance>
     */
    private function topOf(Boardgame $board, SuspendedResolution $suspended): array
    {
        $deck = $board->player($suspended->seatIndex)->mainDeck->cards();

        return array_reverse(array_slice($deck, -$suspended->remaining));
    }
}
