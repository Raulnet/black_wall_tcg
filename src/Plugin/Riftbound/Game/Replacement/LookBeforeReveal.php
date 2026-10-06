<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ReflexiveTriggerInstruction;
use App\Plugin\Riftbound\Game\Zone;

/**
 * **369.1 / 370.1.b / 370.2 — « *If you would reveal cards from a deck, look at the top card first. You
 * may recycle it. Then reveal those cards.* »** (`Void Hatchling`, sfd-018-221, task-189) : ce que la
 * résolution RETIENT du regard qui précède une révélation, sur l'item qui résout.
 *
 * ```
 * 370.1.b.   When a Replacement Effect applies, it replaces the qualifying event with one or more Game
 *            Actions or events …
 * 370.1.c.   Replacement Effects are applied before any qualifying event has actually occurred.
 * 370.2.     A Replacement Effect can only be applied once to an event …
 * 372.1.     If it is a player being acted on, that player decides the order the Replacement Effects
 *            will apply.
 * 436.1.     Predicting a card is the act of looking at a single card from the top of the Main Deck and
 *            choosing whether or not to Recycle it.
 * ```
 *
 * <a id="les-marques"></a>
 * ## Une marque par item, par rang et par source — schéma 1.78
 *
 * Le regard est une QUESTION posée en pleine résolution (l'arrêt `predict` de la 436.1, sans en porter
 * le nom : la carte ne dit pas `[Predict]`, donc rien de ce qui écoute un Predict ne part). Ce que la
 * reprise doit savoir et qu'aucun calcul ne retrouve est **quels regards ont eu lieu à ce rang** — la
 * 370.2 interdit d'en refaire un. D'où deux clefs d'item, opaques comme `eachseat:` (355.15) :
 *
 * | clef | valeur | ce qu'elle dit |
 * |---|---|---|
 * | `look:{rang}:{source}` | `looking` | la question de cette source est ouverte |
 * | | `kept` / `recycled:{instance}` | elle a été répondue, et comment |
 * | `look:{rang}` | `revealed` | la révélation a eu lieu : le pas a fini de regarder |
 *
 * **Une révélation de N cartes est UN événement** (370.1.a.2, 424.3) — un regard, pas N —, et c'est le
 * RANG qui l'adresse : deux révélations d'un même texte sont deux rangs, et la seconde exécution d'un
 * `[Repeat]` décale ses rangs (`EffectStep` `#les-rangs-dune-seconde-execution`). « *Reveal until* » est
 * UN événement aussi : le moteur le crie en une fois (`PlayCard` `#reveler-jusqua`), la carte écrit
 * « *those cards* » au pluriel, et la 370.1.a.2 ne sépare que des actions distinctes.
 *
 * <a id="deux-sources"></a>
 * **Deux `Void Hatchling` = deux regards successifs** (⚖️ n°1 de la task-189 en A, Raulnet 2026-10-06) :
 * chacun s'applique une fois (370.2), le second sur la carte devenue celle du dessus. La 372.1 donne
 * l'ordre au joueur concerné, qui est ici le CONTRÔLEUR des deux — « *If YOU would reveal* » n'atteint que
 * les sources du siège qui révèle —, donc l'ordre n'a aucun effet observable et **aucune question d'ordre
 * n'est posée** : l'ordre servi est celui du balayage du Board ({@see self::sources()}).
 */
final class LookBeforeReveal
{
    public const LOOKING = 'looking';

    public const KEPT = 'kept';

    public const REVEALED = 'revealed';

    private const PREFIX = 'look';

    private const RECYCLED = 'recycled:';

    public static function key(int $rank, string $source): string
    {
        return sprintf('%s:%d:%s', self::PREFIX, $rank, $source);
    }

    public static function revealedKey(int $rank): string
    {
        return sprintf('%s:%d', self::PREFIX, $rank);
    }

    /** Une clef de ce vocabulaire ? — la relecture d'un payload en vérifie la valeur (`ChainItem::fromArray()`). */
    public static function owns(string $key): bool
    {
        return str_starts_with($key, self::PREFIX . ':');
    }

    /**
     * <a id="les-sources"></a>
     * **363 / 740.1.a — les objets du Board que contrôle le siège qui révèle**, dans l'ordre du balayage :
     * sa Base, sa Legend Zone, puis les unités de chaque Battlefield. « *If YOU would reveal* » lit la
     * source du point de vue de son contrôleur, donc une source d'un autre siège n'atteint pas cette
     * révélation.
     *
     * @return list<CardInstance>
     */
    public static function sources(Boardgame $game, int $revealer): array
    {
        $player = $game->player($revealer);
        $objects = [...$player->base->cards(), ...$player->legendZone->cards()];

        foreach ($game->battlefields() as $battlefield) {
            $objects = [...$objects, ...$battlefield->units->cards()];
        }

        return array_values(array_filter(
            $objects,
            static fn (CardInstance $object): bool => $object->controllerIndex() === $revealer,
        ));
    }

    /** La question d'un regard est-elle ouverte à ce rang ? */
    public static function isOpen(?ChainItem $item, int $rank): bool
    {
        return in_array(self::LOOKING, self::marksAt($item, $rank), true);
    }

    /**
     * **Le pas a-t-il regardé SANS avoir encore révélé ?** — ce que la reprise lit pour savoir qu'elle
     * doit reprendre la révélation au même rang plutôt que passer au suivant (`PlayCard` `#apres-le-regard`).
     */
    public static function awaitsReveal(?ChainItem $item, int $rank): bool
    {
        $marks = self::marksAt($item, $rank);

        return $item !== null && $marks !== [] && !in_array(self::LOOKING, $marks, true)
            && $item->choice(self::revealedKey($rank)) === null;
    }

    /** La question ouverte est répondue : la carte du dessus est gardée (`null`) ou recyclée. */
    public static function answer(ChainItem $item, int $rank, ?string $recycled): void
    {
        foreach (self::marksAt($item, $rank) as $key => $value) {
            if ($value === self::LOOKING) {
                $item->replaceWorkingChoice($key, $recycled === null ? self::KEPT : self::RECYCLED . $recycled);
            }
        }
    }

    /** 370.2 — la révélation a eu lieu : aucun regard ne la précédera plus. Rien n'est écrit sans regard. */
    public static function revealed(?ChainItem $item, int $rank): void
    {
        if ($item !== null && self::marksAt($item, $rank) !== [] && $item->choice(self::revealedKey($rank)) === null) {
            $item->choose(self::revealedKey($rank), self::REVEALED);
        }
    }

    /**
     * <a id="le-lot-regarde"></a>
     * **424.4.a — les cartes d'un lot REGARDÉ que les regards de ce rang ont recyclées** (`Ornn, Blacksmith`).
     *
     * Le lot d'un « *look at the top N … you may reveal one from among them* » préexiste à la révélation :
     * le regard de la 370.1.b porte sur sa première carte, et une carte recyclée reste « *among them* » —
     * elle est au fond du deck (416), plus au dessus. Tant que moins de N cartes ont été recyclées, la carte
     * du dessus regardée est la suivante du lot, donc les recyclées du lot sont les `min(r, N)` premières.
     *
     * @return list<string>
     */
    public static function recycledFromTheLot(?ChainItem $item, int $rank, int $size): array
    {
        $recycled = [];

        foreach (self::marksAt($item, $rank) as $value) {
            if (str_starts_with($value, self::RECYCLED)) {
                $recycled[] = substr($value, strlen(self::RECYCLED));
            }
        }

        return array_slice($recycled, 0, max(0, $size));
    }

    /**
     * **Les cartes du lot regardé au rang `$rank` qui sont encore dans le deck**, dans l'ordre du regard :
     * le préfixe que les regards n'ont pas entamé, puis les cartes qu'ils ont recyclées
     * (`#le-lot-regarde`). `$taken` est la carte déjà prise du lot (« *draw it* ») : elle a quitté le deck,
     * donc le préfixe en compte une de moins quand elle en venait. Sans regard, c'est exactement le
     * préfixe de `$size` (moins la prise) que le moteur lisait déjà.
     *
     * @return list<CardInstance>
     */
    public static function lotOf(Zone $deck, ?ChainItem $item, int $rank, int $size, ?string $taken = null): array
    {
        $recycled = self::recycledFromTheLot($item, $rank, $size);
        $prefix = $size - count($recycled) - ($taken !== null && !in_array($taken, $recycled, true) ? 1 : 0);
        $lot = $prefix > 0 ? array_reverse(array_slice($deck->cards(), -$prefix)) : [];

        foreach ($recycled as $instanceId) {
            $card = $deck->find($instanceId);

            if ($card !== null) {
                $lot[] = $card;
            }
        }

        return $lot;
    }

    /**
     * **Le deck dont on regarde le dessus** : celui d'où le pas révèle — le Rune Deck pour la rune d'un
     * Reflexive Trigger (387.1.b), le Main Deck partout ailleurs. Dérivé du PAS, jamais stocké.
     */
    public static function deckOf(Boardgame $game, int $revealer, ?EffectStep $step): Zone
    {
        $player = $game->player($revealer);

        return $step?->effect instanceof ReflexiveTriggerInstruction ? $player->runeDeck : $player->mainDeck;
    }

    /** @return array<string, string> les marques `look:{rang}:{source}` de ce rang, dans l'ordre des regards */
    private static function marksAt(?ChainItem $item, int $rank): array
    {
        $prefix = self::revealedKey($rank) . ':';
        $marks = [];

        foreach ($item?->choices() ?? [] as $key => $value) {
            if (str_starts_with((string) $key, $prefix) && is_string($value)) {
                $marks[(string) $key] = $value;
            }
        }

        return $marks;
    }
}
