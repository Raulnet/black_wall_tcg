<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **136.2.c / 718.3 / 479.1 — COMBIEN DE FOIS le Rules Text d'un objet est présent** (task-190) : la
 * source unique que chaque lecteur du texte d'un objet consulte, et la seule qui le dise.
 *
 * ```
 * 136.2.c.     The abilities in the Effect Text section of a card are appended to the Rules Text of
 *              the card to which the card with the Effect Text is Attached.
 * 479.1.     Copy effects are applied in this layer.
 * 479.1.c. Copy effects will copy the copyable traits of a Game Object. By default, those are the
 *              printed traits of the Game Object.
 * 479.3.c.     Abilities of Effect Text of Attached cards are appended in this layer.
 * ```
 *
 * <a id="la-source-unique"></a>
 * ## Les capacités d'un objet, avec leur multiplicité
 *
 * `Svellsongur` (sfd-059-221) copie le texte de l'unité qui le porte dans son Effect Text, et cet Effect
 * Text est appendu au Rules Text de cette même unité : le porteur a alors CHACUNE de ses capacités
 * imprimées deux fois. Rien n'est stocké — la copie se DÉRIVE de l'attache, relue à chaque lecture
 * (« *for as long as this is attached* ») : un objet a son texte `1 + N` fois, `N` étant le nombre de
 * cartes attachées à lui dont l'Effect Text est la copie du texte de leur porteur
 * ({@see PrintedCharacteristics} `#ce-quelle-copie`).
 *
 * <a id="le-texte-imprime"></a>
 * **Ce qui est copié est le texte IMPRIMÉ du porteur, et c'est la règle qui le tranche** (⚖️ n°1, A) :
 * la copie s'applique en couche 1 (479.1), où un objet n'a que ses traits imprimés (479.1.c) ;
 * l'Effect Text d'un AUTRE attaché ne lui est appendu qu'en couche 2 (479.3.c). La copie ne prend donc
 * ni ce qu'un autre Equipment donne au porteur, ni sa propre copie — la 478 n'applique chaque effet
 * qu'une fois, et la copie précède l'ajout. Un porteur à deux `Svellsongur` a son texte trois fois.
 *
 * <a id="les-lecteurs"></a>
 * ## Chaque lecteur, et ce que « N fois » y veut dire
 *
 * {@see self::READERS} est la table, et un test la confronte au code : toute classe qui lit le texte
 * d'un objet sur le Board y figure avec son verdict, si bien qu'un lecteur ajouté sans décider ce
 * qu'il fait d'un texte doublé rougit (`TextCopiesReadersTest`). Trois verdicts, chacun avec sa règle :
 *
 * - **`multiplied`** — le lecteur répète ce qu'il lit `N` fois : une déclenchée part `N` fois (383.1,
 *   808.2), une valeur de mot-clef se somme (807.2, 809.2, 814.2, 823.2), une passive de Might ou de
 *   Bonus Damage s'ajoute (479.4, 714), une remise s'applique `N` fois ;
 * - **`redundant`** — la réponse est un booléen que la règle rend insensible au nombre : un mot-clef
 *   binaire (810.2, 815.2, 816.2, 826.5), une permission, une restriction, un Replacement que le
 *   premier exemplaire épuise (370.1.b) ;
 * - **`not_on_a_unit`** — le lecteur ne lit jamais le texte d'une unité sur le Board au moment où une
 *   copie peut exister : un Battlefield (`VictoryScore`), un geste de main (`[Vision]`, `[Weaponmaster]`
 *   ne partent qu'au jeu de la carte, avant toute attache).
 *
 * **Un objet devenu COPIE (479.1) n'ajoute aucun exemplaire et aucun lecteur** (task-181) : son
 * `cardId` est celui de ce qu'il copie ({@see CopyOf} `#la-copie-est-une-caracteristique-derivee`),
 * donc chacun des lecteurs ci-dessous lit le texte copié par le chemin qu'il lisait déjà.
 */
final class TextCopies
{
    /**
     * `#les-lecteurs` — la table que `TextCopiesReadersTest` confronte au code.
     *
     * @var array<string, 'multiplied'|'redundant'|'not_on_a_unit'>
     */
    public const READERS = [
        'Service/GameSetup/RiftboundTriggerDetector.php' => 'multiplied',
        'Game/Layers/LayersResolver.php' => 'multiplied',
        'Game/Damage/BonusDamage.php' => 'multiplied',
        'Game/Play/CostResolver.php' => 'multiplied',
        'Game/Effect/EffectExecutor.php' => 'multiplied',
        'Game/Action/RevealFromDeck.php' => 'multiplied',
        'Service/GameSetup/RiftboundActivations.php' => 'multiplied',
        'Service/GameSetup/RiftboundEffectCompiler.php' => 'multiplied',
        'Service/GameSetup/RiftboundTargetChoice.php' => 'multiplied',
        'Game/Play/ActivationRestriction.php' => 'multiplied',
        'Game/Layers/KeywordsResolver.php' => 'redundant',
        // 830.2 (task-222) — « *Multiple instances of Deploy are redundant* » : la pose d'un gear `[Deploy]`.
        'Game/Play/PlayDestinations.php' => 'redundant',
        // 370.2 / 371.1 (task-209) — un Replacement au site de création, que le premier exemplaire épuise.
        'Game/Action/CreateToken.php' => 'redundant',
        'Game/Layers/PermissionGrants.php' => 'redundant',
        'Game/Layers/PermissionRestrictions.php' => 'redundant',
        'Game/Play/PlayPermissions.php' => 'redundant',
        'Game/Play/EntryStateResolver.php' => 'redundant',
        'Game/Replacement/DeathReplacements.php' => 'redundant',
        'Game/Cleanup/Cleanup.php' => 'redundant',
        'Game/Effect/PoolCandidates.php' => 'redundant',
        'Game/Effect/Condition/BoardPopulation.php' => 'redundant',
        'Service/GameSetup/RiftboundTargetView.php' => 'redundant',
        // E3/3.5.2 — le balayage demande seulement SI une capacité écoute `combat_won` (`TerminalSweep#le-but`).
        'Service/GameSetup/TerminalSweep.php' => 'redundant',
        'Game/Layers/VictoryScore.php' => 'not_on_a_unit',
    ];

    /**
     * **Combien de fois le Rules Text de cet objet est présent** — `1`, plus une fois par carte
     * attachée qui le copie (`#la-source-unique`).
     */
    public static function of(Boardgame $game, CardInstance $object, PrintedCharacteristics $printed): int
    {
        return 1 + count(self::copiersOf($game, $object, $printed));
    }

    /**
     * **Les cartes attachées à cet objet dont l'Effect Text est la copie de son texte** — chacune porte
     * un exemplaire, et un lecteur qui doit distinguer les exemplaires (une marque par Replacement,
     * 370.2) les distingue par elle.
     *
     * Seul le Board est balayé : une carte attachée est au même endroit que son porteur (719.3), et un
     * Effect Text n'est actif que sous attachement (136.2.b).
     *
     * @return list<CardInstance>
     */
    public static function copiersOf(Boardgame $game, CardInstance $object, PrintedCharacteristics $printed): array
    {
        return self::copiersAmong(self::attachedOnBoard($game, $object->instanceId), $printed);
    }

    /**
     * La même lecture sur une liste NOTÉE au départ de l'objet (808.1.d.3) : quand le détecteur lit une
     * mort, la 719.5 a déjà détaché ce que le porteur portait, et la note prise par `Kill` est ce qui
     * reste de l'attache (`EmittedEvent` `#les-attaches-notees`).
     *
     * @param list<string> $attachedInstanceIds
     */
    public static function ofNoted(Boardgame $game, array $attachedInstanceIds, PrintedCharacteristics $printed): int
    {
        $attached = [];

        foreach ($attachedInstanceIds as $instanceId) {
            $card = $game->findCard($instanceId);

            if ($card !== null) {
                $attached[] = $card;
            }
        }

        return 1 + count(self::copiersAmong($attached, $printed));
    }

    /**
     * Les instances attachées à cet objet, sur le Board (`#la-source-unique`).
     *
     * @return list<string>
     */
    public static function attachedIdsOf(Boardgame $game, CardInstance $object): array
    {
        return array_map(
            static fn (CardInstance $card): string => $card->instanceId,
            self::attachedOnBoard($game, $object->instanceId),
        );
    }

    /**
     * Ce qu'un lecteur `multiplied` fait d'une liste : chaque élément, `$times` fois, dans l'ordre.
     *
     * @template T
     *
     * @param list<T> $items
     *
     * @return list<T>
     */
    public static function repeat(array $items, int $times): array
    {
        if ($times <= 1) {
            return $items;
        }

        $repeated = [];

        for ($copy = 0; $copy < $times; ++$copy) {
            $repeated = [...$repeated, ...$items];
        }

        return $repeated;
    }

    /**
     * @param list<CardInstance> $attached
     *
     * @return list<CardInstance>
     */
    private static function copiersAmong(array $attached, PrintedCharacteristics $printed): array
    {
        return array_values(array_filter(
            $attached,
            static fn (CardInstance $card): bool => $printed->copiesTheTopMostText($card->cardId),
        ));
    }

    /** @return list<CardInstance> */
    private static function attachedOnBoard(Boardgame $game, string $instanceId): array
    {
        $attached = [];

        foreach ($game->players() as $player) {
            foreach ([...$player->base->cards(), ...$player->legendZone->cards()] as $card) {
                if ($card->attachedToInstanceId() === $instanceId) {
                    $attached[] = $card;
                }
            }
        }

        foreach ($game->battlefields() as $battlefield) {
            foreach ($battlefield->units->cards() as $card) {
                if ($card->attachedToInstanceId() === $instanceId) {
                    $attached[] = $card;
                }
            }
        }

        return $attached;
    }
}
