<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;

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
    public function outstanding(Boardgame $board): ?array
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
