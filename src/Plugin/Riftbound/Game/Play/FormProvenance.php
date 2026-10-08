<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **356.2.b.1 / 356.1.a — D'OÙ vient une forme du geste de jeu, quand ce n'est pas de la carte jouée.**
 *
 * ```
 * 356.2.b.1. Some Optional Costs specified by Passive Abilities on the card being played or another
 *            card are Non-Mandatory, and must be paid only if the player made the choice to pay them
 *            in step 2.
 * 356.1.a.   If an ability or instruction allows you to play a card "for [Cost]", replace the card's
 *            Base Costs with [Cost].
 * 366.2.a.   These apply at all times in any zone from which the card with the ability can be played.
 * ```
 *
 * <a id="trois-provenances"></a>
 * ## Trois provenances, et la première ne s'écrit pas
 *
 * | Provenance | Ce qui ouvre la forme | Ce que l'identifiant `play:` en porte |
 * |---|---|---|
 * | **la carte** | ce qu'elle imprime : son coût, ses `[Repeat]`, son `[Accelerate]`, son coût additionnel | rien — l'absence EST cette provenance |
 * | **un objet du Board** | une passive d'une AUTRE carte (« *Any player may pay … to play a Dragon* », « *your spells have [Repeat]* ») | `@{instance de l'objet}` |
 * | **le registre du tour** | un fait du tour qui ouvre une forme imprimée (« *If you've spent [4] … you may play me for [Mind]* ») | `@turn` |
 *
 * **La carte n'a pas de valeur** et c'est délibéré : toute forme d'avant cette task vient d'elle, donc
 * une liste VIDE se relit exactement (un payload 1.91 n'a aucune clef `provenances`), et un `card` écrit
 * partout serait une seconde façon de dire « rien ».
 *
 * <a id="verifiee-a-letape-2"></a>
 * ## Elle se VÉRIFIE à l'étape 2, et pas seulement à l'offre
 *
 * `PlayCard::begin()` reçoit la provenance que l'identifiant déclare ET celle que l'offre portait pour
 * cette forme : les deux doivent être la même, et un objet du Board doit encore y être (356.2.b.1 —
 * « *specified by Passive Abilities on … another card* » : une passive hors du Board ne spécifie rien,
 * 366.1). `Game/` ne lit aucun corpus, donc il ne relit PAS la passive ; il vérifie ce qu'il sait lire —
 * l'objet est-il encore là.
 */
final readonly class FormProvenance
{
    /** L'identifiant de la provenance « le registre du tour ». Une instance s'écrit `p{siège}:…` et ne peut pas le valoir. */
    public const TURN = 'turn';

    private function __construct(
        /** L'instance de l'objet du Board qui offre la forme, `null` pour le registre du tour. */
        public ?string $sourceInstanceId,
    ) {
    }

    /** Une forme qu'une passive d'un objet du Board offre (356.2.b.1 « *or another card* »). */
    public static function board(string $sourceInstanceId): self
    {
        if ($sourceInstanceId === '' || $sourceInstanceId === self::TURN || str_contains($sourceInstanceId, '@')) {
            throw new \InvalidArgumentException(sprintf('Rule 356.2.b.1: "%s" does not name a Board object.', $sourceInstanceId));
        }

        return new self($sourceInstanceId);
    }

    /** Une forme qu'un fait du registre du tour ouvre (366.2.a, 356.1.a). */
    public static function turn(): self
    {
        return new self(null);
    }

    public function isTheTurn(): bool
    {
        return $this->sourceInstanceId === null;
    }

    /** Ce que l'identifiant `play:` et le payload en écrivent (`#trois-provenances`). */
    public function id(): string
    {
        return $this->sourceInstanceId ?? self::TURN;
    }

    /**
     * La relecture d'un identifiant — elle LÈVE sur ce qui ne nomme rien, la stance de
     * `AlternatePlayCost::from()` : une provenance d'une sorte inconnue ne se relit pas à moitié.
     */
    public static function fromId(mixed $id): self
    {
        if (!is_string($id)) {
            throw new \UnexpectedValueException('Rule 356.2.b.1: a form provenance is written as a string.');
        }

        return $id === self::TURN ? self::turn() : self::board($id);
    }

    /**
     * La liste d'un payload, ou `[]` quand la clef est ABSENTE — la lecture EXACTE d'un état 1.91 : toute forme
     * y venait de la carte jouée (`#trois-provenances`).
     *
     * @return list<self>
     */
    public static function listFrom(mixed $ids): array
    {
        if ($ids === null) {
            return [];
        }

        if (!is_array($ids) || !array_is_list($ids)) {
            throw new \UnexpectedValueException('Rule 356.2.b.1: "provenances" must list form provenances.');
        }

        return array_map(self::fromId(...), $ids);
    }

    /**
     * Les identifiants d'une liste, triés : deux listes qui nomment les mêmes provenances sont la même forme,
     * dans quelque ordre que l'identifiant les écrive.
     *
     * @param list<self> $provenances
     *
     * @return list<string>
     */
    public static function idsOf(array $provenances): array
    {
        $ids = array_map(static fn (self $provenance): string => $provenance->id(), $provenances);
        sort($ids);

        return $ids;
    }
}
