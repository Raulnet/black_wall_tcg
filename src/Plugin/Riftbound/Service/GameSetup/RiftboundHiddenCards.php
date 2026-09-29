<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;

/**
 * **Ce que le CORPUS dit d'un Hide** (421, 811) — quelles cartes impriment `[Hidden]`, et ce qu'une
 * carte du Board écrit à la place du `[A]` de la 811.1.b.
 *
 * ```
 * 811.1.   Hidden is a Passive Ability keyword.
 * 811.1.b. … While this card is in your hand or in your Champion Zone on your turn during an Open
 *          State, you may pay [A] to hide this facedown at a battlefield you control …
 * 421.2.a. The Hidden keyword allows a player to pay a cost to Hide a card any time they have a
 *          Hidden card in their hand or Champion Zone and meet the prerequisites.
 * 002.     Card text supersedes rules text.
 * ```
 *
 * Elle existe pour la raison qui a fait naître `RiftboundMoveView` et `RiftboundActivations` :
 * `Game/` ne lit **aucun** corpus (§7.3), or les deux questions ci-dessus ne se répondent que dans
 * un artefact. Elle est la seule lecture de corpus du chemin d'un Hide, et ses deux appelants —
 * {@see RiftboundHideView} pour offrir, {@see RiftboundHideAction} pour exécuter — la partagent :
 * une offre et un geste qui liraient deux fois ne pourraient pas diverger (`#jamais-deux-listes`).
 *
 * <a id="pas-un-grantablekeyword"></a>
 * ## `[Hidden]` n'entre PAS dans `GrantableKeywords`, et c'est mesuré
 *
 * Le registre des mots-clefs accordables ({@see \App\Plugin\Riftbound\Game\Layers\GrantableKeywords})
 * décide de ce qu'un `activeEffects[].keyword` peut PORTER, donc y ajouter une valeur **fait monter
 * le schéma** — c'est le précédent de `deflect` ([ADR 0055](../../../../../docs/adr/0055-schema-1-40-le-deflect-accorde.md)),
 * qui a monté la version pour un mot qu'aucune carte du corpus n'accorde encore. Ici rien ne
 * l'accorderait : **zéro** nœud `grant_keyword:hidden` existe au corpus, et la 811 n'écrit aucun
 * « *gains Hidden* ». La lecture est donc faite ici, sur les capacités `kind: keyword` de
 * l'artefact — la MÊME population que
 * {@see RiftboundPrintedCharacteristics} `#readKeywords` retient, lue pour une famille de plus.
 *
 * <a id="rien-nest-stocke"></a>
 * ## Rien n'est mémorisé d'une partie à l'autre, tout l'est d'une requête à l'autre
 *
 * Les deux caches sont clefés par `cardId` et portent du **corpus**, immuable pendant une requête —
 * la stance de `RiftboundPrintedCharacteristics` `#cache`. Ce qui n'est **jamais** mémorisé est la
 * réponse de `alternateCost()` pour un PLATEAU : une `Swift Scout` qui meurt entre l'offre et le
 * geste fait remonter le prix au `[A]` de la règle (131.4, 358.2), donc le balayage se refait à
 * chaque question.
 */
final class RiftboundHiddenCards
{
    /** 811 — l'identifiant du mot-clef au corpus, partagé avec {@see HideCostShape}. */
    public const HIDDEN_KEYWORD = 'hidden';

    /** @var array<string, bool> 811.5 — cette carte imprime-t-elle `[Hidden]` ? */
    private array $printsHidden = [];

    /** @var array<string, CardCost|null> 002 — le coût qu'elle écrit à la place du `[A]`, ou `null` */
    private array $writtenCost = [];

    public function __construct(private readonly RiftboundCardAstReader $cardAst)
    {
    }

    /**
     * **421.2.a — les cartes de ce siège qu'un Hide pourrait viser**, main puis Champion Zone.
     *
     * Une liste de DEUX zones et jamais un balayage, la stance de
     * {@see \App\Plugin\Riftbound\Game\Action\Hide} `#ni-un-play` : la règle en nomme deux, et
     * chercher partout ferait cacher une carte du Trash sans qu'aucun texte ne l'autorise.
     *
     * L'ordre est celui de la règle et il compte : c'est celui dans lequel les actions seront
     * énumérées, et deux journaux d'une même partie doivent se comparer ligne à ligne.
     *
     * @return list<CardInstance>
     */
    public function of(Boardgame $board, int $seatIndex): array
    {
        $player = $board->player($seatIndex);
        $cards = [];

        foreach ([$player->hand, $player->championZone] as $zone) {
            foreach ($zone->cards() as $card) {
                if ($this->printsHidden($card->cardId)) {
                    $cards[] = $card;
                }
            }
        }

        return $cards;
    }

    /**
     * <a id="deux-sources-levent"></a>
     * **002 / 356.4.a — ce qu'une carte du Board écrit à la place du `[A]`**, ou `null`.
     *
     * Le balayage porte sur les **DEUX Boards**, la stance de `CostResolver` `#le-total-cost` et
     * non celle de `LayersResolver::friendlyGrants()` : la 356.4.a nomme « *any other card or
     * effect* » sans filtrer par siège, et rien n'interdit à l'adversaire d'écrire un coût. **Zéro
     * occupant de l'autre côté aujourd'hui** — `Swift Scout` écrit « *You may pay [1] to hide a
     * card with [Hidden]* », sans « *your* » ni « *friendly* », donc la règle lue à la lettre ne
     * borne rien et le moteur ne borne pas non plus.
     *
     * **DEUX sources qui écriraient deux coûts différents LÈVENT**, plutôt que de laisser la
     * première gagner : ce serait la 370.2 et l'ordre de la 476, où le **contrôleur** choisit, et
     * aucun site ne pose cette question. Zéro occupant — une seule carte du corpus l'écrit, en
     * trois impressions, et deux exemplaires de la même écrivent le même nombre.
     *
     * `$seatIndex` n'est PAS lu, et l'argument est gardé pour ce qu'il annonce : le jour où une
     * carte écrira « *Your cards with [Hidden] cost…* », c'est ce siège-là qu'il faudra comparer au
     * contrôleur de la source (740.1.a), et la signature n'aura pas à changer chez ses appelants.
     */
    public function alternateCost(Boardgame $board, int $seatIndex): ?CardCost
    {
        $found = null;

        foreach ($this->boardCardIds($board) as $cardId) {
            $written = $this->writtenCost($cardId);

            if ($written === null) {
                continue;
            }

            if ($found !== null && !self::sameCost($found, $written)) {
                throw new \LogicException(
                    'Rule 002: two board sources write different costs for hiding a card, '
                    .'and no site asks the controller which one applies (370.2, 476).',
                );
            }

            $found = $written;
        }

        return $found;
    }

    /**
     * Les cinq champs d'un `CardCost`, comparés ici plutôt que par une méthode sur lui
     * (`#deux-sources-levent`) : l'égalité de deux coûts n'a **qu'un** lecteur dans tout le dépôt,
     * et l'exposer en ferait une question que trois sites poseraient de trois façons.
     */
    private static function sameCost(CardCost $a, CardCost $b): bool
    {
        return $a->energy === $b->energy
            && $a->power === $b->power
            && $a->anyPower === $b->anyPower
            && $a->domains === $b->domains
            && $a->anyOfDomains === $b->anyOfDomains;
    }

    /**
     * **811.5 — le mot-clef IMPRIMÉ**, lu sur les capacités `kind: keyword` de l'artefact.
     *
     * `effectTextAbilities` est **écarté** pour la raison de `RiftboundPrintedCharacteristics`
     * `#readKeywords` : ces capacités appartiennent à la carte **attachée** (136.2.b), et un
     * `[Hidden]` d'Effect Text ne dit rien de la carte qu'on tient en main.
     *
     * Une carte que le corpus n'illustre pas rend `false` : ne pas savoir décrire n'autorise pas à
     * offrir, la stance du `false` de `hasKeyword()` sur une carte inconnue.
     */
    private function printsHidden(string $cardId): bool
    {
        return $this->printsHidden[$cardId] ??= $this->readPrintsHidden($cardId);
    }

    private function readPrintsHidden(string $cardId): bool
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'keyword') {
                continue;
            }

            if (($ability['keywordId'] ?? null) === self::HIDDEN_KEYWORD) {
                return true;
            }
        }

        return false;
    }

    /**
     * Le coût qu'une carte écrit pour un Hide, `null` quand elle n'en écrit aucun.
     *
     * Le refus de {@see HideCostShape} est **rattrapé** et vaut `null`, la stance du
     * `#un-refus-nacorde-rien` de `RiftboundPrintedCharacteristics` : la même lecture a déjà fait
     * refuser la carte à la compilation, donc rien ne l'offre — et un objet posé sur le Board par
     * un montage garde un texte que ce moteur n'applique pas plutôt qu'un texte appliqué **à
     * moitié**, ce qui ferait ici payer un tarif que personne n'a lu.
     */
    private function writtenCost(string $cardId): ?CardCost
    {
        if (array_key_exists($cardId, $this->writtenCost)) {
            return $this->writtenCost[$cardId];
        }

        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $ability) {
            if (!is_array($ability) || !HideCostShape::isHideCost($ability)) {
                continue;
            }

            try {
                return $this->writtenCost[$cardId] = HideCostShape::costIn($ability);
            } catch (EffectNotCompilable) {
                return $this->writtenCost[$cardId] = null;
            }
        }

        return $this->writtenCost[$cardId] = null;
    }

    /**
     * Les cartes du Board des deux sièges, dans l'ordre de `PermissionGrants::sources()`
     * (`#deux-sources-levent`) — les Bases, les Legend Zones, puis chaque Battlefield avec **sa
     * carte** et sa garnison.
     *
     * La carte d'un LIEU en est une, et c'est la leçon de `PermissionRestrictions`
     * `#les-deux-boards` : elle n'est à aucune Location, elle **EST** le lieu.
     *
     * @return list<string>
     */
    private function boardCardIds(Boardgame $board): array
    {
        $ids = [];

        foreach ($board->players() as $player) {
            foreach ([$player->base, $player->legendZone] as $zone) {
                foreach ($zone->cards() as $card) {
                    $ids[] = $card->cardId;
                }
            }
        }

        foreach ($board->battlefields() as $battlefield) {
            $ids[] = $battlefield->card->cardId;

            foreach ($battlefield->units->cards() as $unit) {
                $ids[] = $unit->cardId;
            }
        }

        return $ids;
    }
}
