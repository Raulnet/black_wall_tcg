<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\CurrentKeywords;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\Resolve\Prohibitions;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Game\Turn\FirstTurn;

/**
 * 7.1 — WHO may attack and WHO may be attacked, written once: what the offer shows and what the applier checks.
 *
 * <a id="qui-attaque"></a>
 * **The attackers** (7.1, 7.1.1.1): in the Main phase of the active seat, its Leader if ACTIVE, and each of its
 * Characters if ACTIVE — none at all during that seat's own first turn (6.5.6.1, `FirstTurn::isFirstTurnOf()`), and
 * no Character that arrived in its area this turn (3.7.4, `CardInstance::$arrivedOnTurn`) — « sauf indication
 * contraire »: unless it has [Initiative] (`rush`, 10.1.1.1) or [Initiative : Personnage] (`rush_character`,
 * 10.1.6.1), read by `Effect/CurrentKeywords`. Neither lifts 6.5.6.1: « Aucun des joueurs ne peut combattre au cours
 * de son premier tour » forbids the battle itself, whatever card would attack, and 10.1.1.1 only speaks of the turn
 * the card was played.
 *
 * 3.7.4 is read literally: « Les cartes JOUÉES ne peuvent pas attaquer durant le tour où elles ont été jouées » sits in
 * the rule of the Character area (3.7) and speaks of cards played. A Leader is never played — it is in its area from
 * the setup on (5.2.1.3) — so 3.7.4 never applies to it; its first turn is barred by 6.5.6.1 alone. The only way a
 * Character enters its area today is being played (fiche 2.3), so « arrived this turn » is « played this turn »; a
 * Character an effect places without playing it is a doubt left to wave 3.
 *
 * **A card an effect forbids to attack** (« … cannot attack during this turn », 1.3.3, `Resolve/Prohibitions`) is no
 * attacker while the prohibition lasts: it is read at the declaration (7.1.1.1), never on an attack already declared.
 *
 * <a id="qui-est-attaque"></a>
 * **The targets** (7.1.1.2): the opponent's Leader, or one of the opponent's RESTED Characters. An active Character is
 * never a legal target — unless a permanent of the attacker says it « can also attack active Characters »
 * (`Effect/CurrentKeywords::allows()`, ADR 0341). **They depend on the attacker**: a Character attacking on the turn it was played by
 * [Initiative : Personnage] alone attacks « une carte Personnage adverse » (10.1.6.1), never the Leader — and a card
 * an effect in progress forbids this attacker to attack (« … cannot attack your opponent's Characters with a base cost
 * of 7 or less », 1.3.3, `AttackBans`) is no target of it; with no target left, it declares no attack (1.3.2).
 *
 * A Leader or a Character whose power the corpus prints « - » attacks and is attacked like any other: its power is 0
 * (`PrintedPower`, ADR 0253).
 *
 * Both return identities in zone order (Leader first); `Offer` sorts them. No preference (ADR 0065).
 */
#[Draft]
final readonly class AttackRights
{
    /** `$bans`: the prohibitions restricted to a target (`AttackBans`); none read without it, as a test builds it. */
    public function __construct(private CurrentKeywords $keywords, private ?AttackBans $bans = null)
    {
    }

    /** @return list<string> the cards of the active seat that may declare an attack now (7.1.1.1) */
    public function attackers(GameState $state): array
    {
        $active = $state->activeSeat;
        if (Phase::Main !== $state->phase || null === $active || null !== $state->battle
            || FirstTurn::isFirstTurnOf($state, $active)) {
            return [];
        }
        $seat = $state->seat($active);
        $leaders = array_filter(
            $seat->zone(ZoneKind::Leader)->cards,
            fn (CardInstance $card): bool => Orientation::Active === $card->orientation
                && !Prohibitions::forbids($state, $card->id)
                && !$this->keywords->forbids($state, $card, Prohibitions::VERB),
        );
        $characters = array_filter(
            $seat->zone(ZoneKind::Character)->cards,
            fn (CardInstance $card): bool => Orientation::Active === $card->orientation
                && ($card->arrivedOnTurn !== $state->turn || $this->rushes($state, $active, $card))
                && !Prohibitions::forbids($state, $card->id)
                && !$this->keywords->forbids($state, $card, Prohibitions::VERB),
        );

        return self::ids([...$leaders, ...$characters]);
    }

    /** @return list<string> the opponent's cards `$attacker`'s attack may target (7.1.1.2, 10.1.6.1) */
    public function targets(GameState $state, string $attacker): array
    {
        $active = $state->activeSeat;
        if (null === $active) {
            return [];
        }
        $opponent = $state->seat(1 - $active);
        $card = $state->seat($active)->cardsById()[$attacker] ?? null;
        $actives = null !== $card && $this->keywords->allows($state, $card, Prohibitions::VERB); // ADR 0341
        $rested = array_filter(
            $opponent->zone(ZoneKind::Character)->cards,
            static fn (CardInstance $card): bool => Orientation::Rested === $card->orientation || $actives,
        );
        $leaders = $this->charactersOnly($state, $active, $attacker) ? [] : $opponent->zone(ZoneKind::Leader)->cards;
        $allowed = array_filter( // 1.3.3: a target an effect in progress forbids this attacker to attack (`AttackBans`)
            [...$leaders, ...$rested],
            fn (CardInstance $card): bool => !$this->bans?->forbids($state, $attacker, $card, 1 - $active),
        );

        return self::ids($allowed);
    }

    /** 10.1.1.1, 10.1.6.1 — a Character with one of the two keywords that lift 3.7.4. */
    private function rushes(GameState $state, int $seat, CardInstance $card): bool
    {
        return $this->keywords->has($state, $seat, $card, EffectKeyword::Rush)
            || $this->keywords->has($state, $seat, $card, EffectKeyword::RushCharacter);
    }

    /** 10.1.6.1 — the attacker is a Character played this turn that attacks by [Initiative : Personnage] alone. */
    private function charactersOnly(GameState $state, int $seat, string $attacker): bool
    {
        foreach ($state->seat($seat)->zone(ZoneKind::Character)->cards as $card) {
            if ($card->id === $attacker) {
                return $card->arrivedOnTurn === $state->turn
                    && (!$this->keywords->has($state, $seat, $card, EffectKeyword::Rush) // Effect/PermanentReading
                        || $this->keywords->forbids($state, $card, Prohibitions::LEADER_ON_PLAY));
            }
        }

        return false;
    }

    /**
     * @param array<CardInstance> $cards
     *
     * @return list<string>
     */
    private static function ids(array $cards): array
    {
        return array_values(array_map(static fn (CardInstance $card): string => $card->id, $cards));
    }
}
