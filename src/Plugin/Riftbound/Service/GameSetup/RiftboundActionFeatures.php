<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PlayLocation;

/**
 * **Ce que le moteur LIT d'une action offerte** — le seul endroit du dépôt qui transforme un
 * plateau en vecteur de nombres, et la frontière que la task-31 tient.
 *
 * <a id="pourquoi-ici"></a>
 * ## Pourquoi ce fichier est sous `Service/` et pas sous `Game/Decision/`
 *
 * `PolicyViewIsolationTest` refuse qu'une politique reçoive un `Boardgame`, un `Player` ou une
 * `Zone` — « *un siège qui tient la graine rejoue tous les mélanges à venir* ». Une feature est
 * pourtant, par définition, une lecture du plateau. Les deux se concilient en séparant **lire** de
 * **juger** : la lecture se fait ici, où le plateau est légitimement accessible, et la politique ne
 * reçoit que des nombres déjà lus.
 *
 * C'est le montage exact de `MainPhaseViewFactory` `#pas-un-masque`, un cran plus loin : cette
 * classe-ci ne masque rien non plus, elle **traduit** ce que l'offre a déjà énuméré. Une machine ne
 * voit donc toujours pas une carte de plus qu'un joueur — elle voit les mêmes actions, décrites par
 * huit lectures que le moteur fait déjà pour d'autres raisons.
 *
 * <a id="une-requete"></a>
 * ## Une requête pour toute l'offre, jamais une par action
 *
 * `energy_cost` (163.1) est la seule lecture qui vienne du **corpus** et non du plateau, donc la
 * seule qui coûte une requête. Elle est batchée par `RiftboundHandView::describe()`, le motif que
 * ce dépôt impose partout (« *une requête pour toute la main, jamais une par carte* ») — sans quoi
 * une mesure de trente parties CPU vs CPU en ferait des dizaines de milliers.
 *
 * <a id="absente-jamais-zero"></a>
 * ## Une lecture qui n'avait pas lieu d'être est ABSENTE
 *
 * `ActionFeature` `#absente` en fait une règle et cette classe l'applique : un `pass` (305) ne
 * touche aucun objet et rend `[]`, une rune n'a pas de Might et n'en porte pas la clef, une carte de
 * main n'est à aucun Battlefield. Un `0.0` posé partout aurait dit « on a regardé et il n'y avait
 * rien », ce qui est faux — et le journal, qui recopie ce vecteur, aurait menti avec lui.
 */
final readonly class RiftboundActionFeatures
{
    public function __construct(
        private UnitMight $might,
        private RiftboundHandView $hands,
        // 137 — le Might Bonus imprimé (`ActionFeature::MightBonus` `#pourquoi-une-huitieme`). La
        // MÊME implémentation que celle dont le `LayersResolver` somme les attachés, et jamais une
        // seconde lecture du corpus : deux sources pour un même nombre imprimé finiraient par se
        // contredire (`#jamais-deux-listes`). Elle mémorise par `cardId`
        // (`RiftboundPrintedCharacteristics::mightBonusOf()`), donc elle ne rouvre pas `#une-requete`.
        private PrintedCharacteristics $printed,
    ) {
    }

    /**
     * Les lectures de chaque option offerte, clefées par **identifiant d'action**.
     *
     * Le format d'entrée est celui que `RiftboundSeatOffer::legalActions()`,
     * `RiftboundTargetActions::offered()` et `RiftboundChoiceActions::offered()` produisent déjà :
     * les trois portent `id` et, quand l'action touche un objet, `instanceId`. C'est ce qui permet
     * d'écrire cette méthode **une fois** pour les trois genres — la même propriété qui donne à
     * `ScoredCandidate` `#le-denominateur-commun` un seul type.
     *
     * @param list<array<string, mixed>>   $offers
     * @param list<RiftboundPlayableCard>  $plays  les cartes que l'offre a énumérées, celles qui
     *                                            savent le montant qu'elles écrivent
     *                                            (`#le-cout-est-le-total`) ; vide quand l'appelant
     *                                            n'a aucun `play:` à servir
     *
     * @return array<string, array<string, float>>
     */
    public function forOffers(Boardgame $board, int $seatIndex, array $offers, array $plays = []): array
    {
        $instances = $this->instancesIn($board, $offers);
        $energy = $this->energyOf($instances);
        $offeredCards = self::byInstance($plays);

        $features = [];
        foreach ($offers as $offer) {
            $id = $offer['id'] ?? null;
            $instanceId = $offer['instanceId'] ?? null;
            if (!is_string($id)) {
                continue;
            }

            $card = is_string($instanceId) ? ($instances[$instanceId] ?? null) : null;
            $declared = self::declaredIn($offer);

            // 305 — un `pass` ne touche aucun objet : rien à lire, donc rien d'écrit
            // (`#absente-jamais-zero`).
            $features[$id] = $card === null
                ? []
                : $this->ofCard(
                    $board,
                    $seatIndex,
                    $card,
                    $energy,
                    $offer['destination'] ?? null,
                    // 356.2.b — la forme DÉCLARÉE de ce `play:`, quand l'offre en énumère deux
                    // (`#le-cout-est-le-total`). Lue du même endroit que la destination : l'offre,
                    // et jamais de l'identifiant découpé (`MainPhaseViewFactory` `#prefixe`).
                    //
                    // La clef balayée est le VOCABULAIRE des coûts et jamais un littéral : l'offre
                    // pose `$action[$declared->value] = true` (`RiftboundTurnActions`
                    // `#une-action-par-forme`), donc un coût de plus se lit ici sans une ligne.
                    $declared,
                    // 820.1.c — le montant que la CARTE écrit pour cette forme, demandé à la carte
                    // offerte (`#le-cout-est-le-total`).
                    $declared?->writtenOnTheCard() === true ? self::writtenFor($id, $instanceId, $offeredCards) : null,
                );
        }

        return $features;
    }

    /**
     * Les cartes offertes par instance, la première d'abord — l'ordre dans lequel l'offre les énumère.
     *
     * @param list<RiftboundPlayableCard> $plays
     *
     * @return array<string, RiftboundPlayableCard>
     */
    private static function byInstance(array $plays): array
    {
        $byInstance = [];
        foreach ($plays as $play) {
            $byInstance[$play->instanceId] ??= $play;
        }

        return $byInstance;
    }

    /**
     * <a id="le-montant-ecrit"></a>
     * **820.1.c — le montant que la carte offerte écrit pour la forme de CET identifiant**, ou `null`.
     *
     * La forme est lue par `RiftboundTurnActions::parsePlay()`, le parseur qui possède le format et
     * celui dont `RiftboundDiscretionaryAction::perform()` tire la forme qu'il exécute : une
     * combinaison de `[Repeat]` (`repeat.0.2`) est une clef que l'offre ne sert qu'en morceaux
     * (`repeatInstances`), et la recomposer ici serait une seconde écriture du format. Le montant
     * vient de `RiftboundPlayableCard::writtenCostFor()`, celui que `totalCost()` passe à la même
     * addition : aucun second calcul, aucun littéral.
     *
     * @param array<string, RiftboundPlayableCard> $offeredCards
     */
    private static function writtenFor(string $actionId, mixed $instanceId, array $offeredCards): ?CardCost
    {
        $play = is_string($instanceId) ? ($offeredCards[$instanceId] ?? null) : null;
        $form = RiftboundTurnActions::parsePlay($actionId)['additionalCost'] ?? null;

        return $play === null || $form === null ? null : $play->writtenCostFor($form);
    }

    /**
     * **356.2.b — le coût additionnel que CETTE entrée d'offre déclare**, ou `null` pour la forme nue.
     *
     * @param array<string, mixed> $offer
     */
    private static function declaredIn(array $offer): ?AdditionalCost
    {
        foreach (AdditionalCost::cases() as $cost) {
            if (($offer[$cost->value] ?? null) === true) {
                return $cost;
            }
        }

        return null;
    }

    /**
     * **338.1 — les lectures de la fenêtre de Reactions**, c'est-à-dire les mêmes plus une.
     *
     * <a id="pourquoi-une-porte-a-part"></a>
     * ## Pourquoi une seconde porte, et pas un champ de plus dans `forOffers()`
     *
     * {@see ActionFeature::AnswersOpponent} `#pourquoi-une-neuvieme` est une lecture de la
     * **fenêtre** et non de l'objet : elle demande à qui appartient l'item du dessus de la Chain, ce
     * qui n'a de référent que là. La poser dans `forOffers()` la ferait apparaître sur toute action
     * énumérée pendant qu'une Chain existe — un ciblage, un paiement — et **déplacerait des scores
     * déjà mesurés** dans trois genres qui n'ont rien demandé. Une porte à part est ce qui garde la
     * task-74 imputable à la fenêtre.
     *
     * **La passe ne la porte pas** : elle ne touche aucun objet, donc `forOffers()` lui rend `[]` et
     * cette méthode ne pose rien dessus (`#absente-jamais-zero`). C'est exactement ce qui rend la
     * lecture utile — elle déplace le rang des réponses **par rapport à** la passe, jamais entre
     * elles ({@see ActionFeature::AnswersOpponent} `#elle-ne-classe-pas-entre-elles`).
     *
     * @param list<array<string, mixed>> $offers ce que `RiftboundSeatOffer::reactionActions()` a
     *                                           énuméré, dans son ordre
     * @param list<RiftboundPlayableCard>  $plays  les cartes de cette fenêtre (`forOffers()`)
     *
     * @return array<string, array<string, float>>
     */
    public function forReactionWindow(Boardgame $board, int $seatIndex, array $offers, array $plays = []): array
    {
        $features = $this->forOffers($board, $seatIndex, $offers, $plays);

        // 337.4 / 312.2.c — le MÊME `topChainItem()?->controllerIndex` que `ChainProcess::finalize()`
        // lit pour accorder Priority, et jamais une seconde façon de désigner « celui à qui on
        // répond ». `null` ne peut pas arriver ici — sans Chain il n'y a pas de fenêtre (309.1.a) —
        // et le lire comme « pas l'adversaire » serait faux plutôt que prudent, donc la clef n'est
        // pas posée du tout.
        $controller = $board->topChainItem()?->controllerIndex;
        if ($controller === null) {
            return $features;
        }

        $answers = $controller === $seatIndex ? 0.0 : 1.0;

        foreach ($features as $id => $vector) {
            if ($vector === []) {
                continue;
            }

            $features[$id][ActionFeature::AnswersOpponent->value] = $answers;
        }

        return $features;
    }

    /**
     * Les huit lectures d'un objet, celles qui s'appliquent seulement.
     *
     * @param array<string, float> $energy      le coût imprimé par identifiant de corpus
     * @param CardCost|null        $written     820.1.c — le montant que la carte écrit pour la forme
     *                                          déclarée, quand elle en écrit un (`#le-montant-ecrit`)
     * @param mixed                $destination la Location que cette action vise, quand elle en
     *                                          nomme une (355.2.a pour un `play:`, 144.4 pour un
     *                                          `move:`)
     *
     * @return array<string, float>
     */
    private function ofCard(
        Boardgame $board,
        int $seatIndex,
        CardInstance $card,
        array $energy,
        mixed $destination,
        ?AdditionalCost $declared = null,
        ?CardCost $written = null,
    ): array {
        $features = [];

        // 142.4.b — la Might COURANTE, servie par le résolveur de couches et jamais relue du
        // corpus : `null` dit « ce n'est pas une Unit », donc la clef n'est pas posée.
        $might = $this->might->of($board, $card);
        if ($might !== null) {
            $features[ActionFeature::Might->value] = (float) $might;
        }

        // 355.9.b / 141.1.a.1 — à qui c'est. La lecture EST faite pour une carte à soi, donc la
        // clef est posée à `0.0` : c'est le contraire d'une absence (`#absente-jamais-zero`).
        $features[ActionFeature::EnemyControlled->value] = $card->controllerIndex() === $seatIndex ? 0.0 : 1.0;

        // 415.1 — épuisé, une lecture directe de l'objet.
        $features[ActionFeature::Exhausted->value] = $card->isExhausted() ? 1.0 : 0.0;

        // 466.2.c — la désignation que le Cleanup pose (323.2) et que la 468.7.a retire. C'est ce
        // qui rend un `[Assault X]` actif (807.1.d.1).
        $markers = $card->statusMarkers();
        $designated = in_array(Showdown::ATTACKER, $markers, true)
            || in_array(Showdown::DEFENDER, $markers, true);
        $features[ActionFeature::InCombat->value] = $designated ? 1.0 : 0.0;

        // 190.3.a.1 — la DESTINATION quand l'action en nomme une, sinon là où l'objet se trouve.
        // L'ordre compte : un `move:` vers un Battlefield contesté se lit sur sa cible et non sur
        // son point de départ, sans quoi la feature décrirait le passé du coup.
        $contested = $this->contested($board, $card, $destination);
        if ($contested !== null) {
            $features[ActionFeature::ContestedBattlefield->value] = $contested;
        }

        // <a id="le-cout-est-le-total"></a>
        // **163.1 + 356 — le TOTAL de CETTE action**, et la seule lecture qui vienne du corpus
        // (`#une-requete`) : deux formes d'un même `play:` portent deux coûts, donc le vecteur sait
        // préférer l'une à l'autre.
        //
        // **Le montant vient de là où le moteur le lit, jamais d'un littéral ici** : la 805.1.b
        // écrit `[1][C]` dans l'enum, et un `[Repeat]` (820.1.c) écrit le sien sur la CARTE, que la
        // carte offerte sert par `writtenCostFor()` (`#le-montant-ecrit`) — le montant que
        // `RiftboundPlayableCard::totalCost()` passe à la même addition, donc le coût que le moteur
        // ferait payer.
        //
        // **Une forme dont la carte n'écrit pas de montant ici n'a PAS de clef** : un appelant qui
        // ne sert aucune carte offerte, ou une forme que la carte ne chiffre pas, laisse la
        // lecture non mesurée (`#absente-jamais-zero`) plutôt que de chiffrer une pose gratuite.
        //
        // **Ce qu'elle ne compte pas est le POWER**, et le nom de la lecture le dit : un
        // `[Accelerate]` demande aussi 1 Power (163.2) que ce vecteur ne lit pas — une borne nommée
        // plutôt qu'élargie, l'élargir changerait ce que les remesures publiées mesurent.
        if (isset($energy[$card->cardId])) {
            $total = self::energyCost($energy[$card->cardId], $declared, $written);
            if ($total !== null) {
                $features[ActionFeature::EnergyCost->value] = $total;
            }
        }

        // 106 — le Board (107) ou une zone hors Board (108). Une lecture de ZONE et jamais du
        // verbe de l'action (`ActionFeature::OnBoard` `#pourquoi-pas-le-genre`) : c'est ce qui la
        // rend vraie des trois fenêtres notées sans un cas particulier, la Champion Zone (108.3)
        // comprise.
        $features[ActionFeature::OnBoard->value] = $card->zone()->isOnBoard() ? 1.0 : 0.0;

        // 137 — le Might Bonus IMPRIMÉ, celui que le résolveur somme sur les attachés (137.3).
        // `null` couvre les deux absences que la 137.2 rend équivalentes — une carte introuvable et
        // une carte qui n'en porte pas —, donc la clef n'est pas posée ; un `+0` imprimé est un
        // FAIT et se pose (`#absente-jamais-zero`, `ActionFeature::MightBonus`
        // `#imprimee-et-non-courante`).
        $mightBonus = $this->printed->mightBonusOf($card);
        if ($mightBonus !== null) {
            $features[ActionFeature::MightBonus->value] = (float) $mightBonus;
        }

        return $features;
    }

    /**
     * 356.2 — le coût en Energy de la forme, ou `null` quand son montant écrit n'est pas servi
     * (`#le-cout-est-le-total`).
     */
    private static function energyCost(float $printed, ?AdditionalCost $declared, ?CardCost $written): ?float
    {
        if ($declared === null) {
            return $printed;
        }

        if ($declared->writtenOnTheCard() && $written === null) {
            return null;
        }

        return (float) $declared->appliedTo(new CardCost((int) $printed, 0), $written)->energy;
    }

    /**
     * 190.3.a.1 — ce Battlefield est-il contesté, ou `null` quand la question ne se pose pas (la
     * Base, une carte hors du Board).
     */
    private function contested(Boardgame $board, CardInstance $card, mixed $destination): ?float
    {
        $index = is_string($destination)
            ? PlayLocation::fromId($destination)->battlefieldIndex()
            : $this->battlefieldOf($board, $card);

        if ($index === null) {
            return null;
        }

        return $board->battlefieldAt($index)->isContested() ? 1.0 : 0.0;
    }

    /** À quel Battlefield cette carte se trouve (141.1.a.1), ou `null` si elle n'y est pas. */
    private function battlefieldOf(Boardgame $board, CardInstance $card): ?int
    {
        foreach ($board->battlefields() as $index => $battlefield) {
            foreach ($battlefield->units->cards() as $unit) {
                if ($unit->instanceId === $card->instanceId) {
                    return $index;
                }
            }
        }

        return null;
    }

    /**
     * Les instances que cette offre nomme, retrouvées **une fois** chacune.
     *
     * @param list<array<string, mixed>> $offers
     *
     * @return array<string, CardInstance>
     */
    private function instancesIn(Boardgame $board, array $offers): array
    {
        $found = [];
        foreach ($offers as $offer) {
            $instanceId = $offer['instanceId'] ?? null;
            if (!is_string($instanceId) || isset($found[$instanceId])) {
                continue;
            }

            $card = $board->findCard($instanceId);
            if ($card !== null) {
                $found[$instanceId] = $card;
            }
        }

        return $found;
    }

    /**
     * 163.1 — le coût en Energy de chaque carte concernée, en **une** requête (`#une-requete`).
     *
     * Une carte que le corpus ne connaît pas n'entre pas : `describe()` rend `energy: null`, et
     * poser `0.0` affirmerait qu'elle est gratuite.
     *
     * @param array<string, CardInstance> $instances
     *
     * @return array<string, float> par identifiant de corpus
     */
    private function energyOf(array $instances): array
    {
        if ($instances === []) {
            return [];
        }

        $energy = [];
        foreach ($this->hands->describe(array_values($instances)) as $described) {
            $cardId = $described['cardId'] ?? null;
            $printed = $described['energy'] ?? null;
            if (is_string($cardId) && is_int($printed)) {
                $energy[$cardId] = (float) $printed;
            }
        }

        return $energy;
    }
}
