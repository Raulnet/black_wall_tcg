<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\HeldCards;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="les-noms"></a>
 * **The name a seat reads for each designation of the engine** — cyberpunk E9/5.42, ADR 0870: no text shown to the
 * player writes an identifier (`s0-d6`, `s1-gig`, `e4`, `l2`, `o0`, `n1`, `s1-hand-02`); the projection serves the
 * name, the screen writes it and composes nothing from an identifier. In French, as the labels it stands next to:
 *
 * | Designation | Name |
 * |---|---|
 * | a card the seat sees | its printed name |
 * | a card it does not see, or its place `s1-hand-02` | « Carte cachée de la main de {seat} » — its area and its seat, public (5.4.4), never its rank nor its identity |
 * | a die `s0-d6` | « d6 (4) de {seat} » — its shape, its value, the seat whose area holds it |
 * | a Gig area `s1-gig` | « Gig area de {seat} » |
 * | an effect `e4` | the name of its source card, as above |
 * | an option `o0` | its printed text (`awaiting.options`, E9/5.35); a card type `unit` its printed type `Unit` |
 * | a number `n1`, `n-1`, `n0` | the signed gap: « +1 », « −1 », « 0 » |
 * | a line `l1` | the printed text of that line of the card designated before it; « Capacité d'une carte cachée » when the seat does not see the card |
 * | a replacement `r0` | the name of the card whose line replaces |
 *
 * `{seat}` is [the name of the seat](CyberpunkSeatNames.php#le-nom). Read from one state, for one seat (`null`: no
 * seat, nothing hidden); derived at each reading, never stored. A name says nothing the seat does not see: a hidden
 * card is named by what its masked offer already says, its seat and its area.
 */
final readonly class CyberpunkDesignationNames
{
    public const string HIDDEN = 'Carte cachée';

    private const array ZONES = [
        'hand' => 'de la main',
        'deck' => 'du deck',
        'field' => 'du field',
        'legends' => 'des Legends',
        'eddies' => 'des Eddies',
        'trash' => 'du trash',
        'removed' => 'des cartes retirées',
    ];

    /**
     * @param array<int, string>         $seats the name of each seat
     * @param array<string, CardInstance> $cards every card of the state, held ones included, by identity
     */
    private function __construct(
        private GameState $state,
        private ?CyberpunkHiddenCards $hidden,
        private array $seats,
        private array $cards,
        private TrackedPrintedCorpus $corpus,
        private Abilities $abilities,
        private bool $short,
    ) {
    }

    /**
     * An answer to an effect names, for the seat reading, what it chose (`chosenNames`, in the order of `chosen`) and
     * the source of the effect (`about.name`), as that seat reads them in the state it was given in — the same for
     * `/advance` and for the projection's `step`, before either is masked.
     *
     * @param array<string, mixed> $view
     *
     * @return array<string, mixed>
     */
    public static function step(
        array $view,
        GameState $before,
        ?int $viewer,
        GameSession $session,
        CyberpunkCards $cards,
    ): array {
        if (!\is_array($view['chosen'] ?? null)) {
            return $view;
        }
        $names = self::for($before, $viewer, CyberpunkSeatNames::of($session), $cards->corpus(), $cards->abilities());
        $view['chosenNames'] = $names->all(array_values(array_map('strval', $view['chosen'])));
        if (\is_array($view['about'] ?? null) && \is_string($view['about']['card'] ?? null)) {
            $view['about']['name'] = $names->card($view['about']['card']);
        }

        return $view;
    }

    /**
     * @param array<int, string> $seats the name of each seat ([`CyberpunkSeatNames`](CyberpunkSeatNames.php))
     * @param bool               $short a card by its name alone, as the journal writes it; the screen writes its
     *                                  displayed name, `Name: Subtitle`, the one `cards[].name` serves
     */
    public static function for(
        GameState $state,
        ?int $viewer,
        array $seats,
        TrackedPrintedCorpus $corpus,
        Abilities $abilities,
        bool $short = false,
    ): self {
        $cards = HeldCards::of($state);
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                $cards[$card->id] = $card;
            }
        }
        $hidden = null === $viewer ? null : CyberpunkHiddenCards::for($state, $viewer, Sights::of($state, $abilities));

        return new self($state, $hidden, $seats, $cards, $corpus, $abilities, $short);
    }

    /**
     * The names of the designations of one action, in their order: a line is a line of the card designated before it.
     *
     * @param list<string> $designates
     *
     * @return list<string>
     */
    public function all(array $designates): array
    {
        $names = [];
        foreach ($designates as $index => $piece) {
            $names[] = $this->name($piece, $designates[$index - 1] ?? null);
        }

        return $names;
    }

    /** The name of one designation ([the table](#les-noms)); `$card`, the card a line `l{n}` belongs to. */
    public function name(string $piece, ?string $card = null): string
    {
        if (isset($this->cards[$piece]) || null !== self::place($piece)) {
            return $this->card($piece);
        }
        $die = Designation::dieOf($piece);
        if (null !== $die) {
            return $this->die($piece, $die->shape->value);
        }
        $gigs = Designation::gigAreaOf($piece);
        if (null !== $gigs) {
            return 'Gig area de ' . $this->seat($gigs);
        }

        return $this->effectPiece($piece, $card) ?? $this->typeOf($piece) ?? $piece;
    }

    /** A card by its identity or its place: its printed name, or [what a hidden card is called](#les-noms). */
    public function card(string $id): string
    {
        $place = self::place($id);
        if (null !== $place) {
            return $this->hiddenIn($place[0], $place[1]);
        }
        $card = $this->cards[$id] ?? null;
        if (null === $card) {
            return $id;
        }
        if (null !== $this->hidden && $this->hidden->hides($id)) {
            $place = self::place($this->hidden->name($id));

            return null === $place ? self::HIDDEN : $this->hiddenIn($place[0], $place[1]);
        }

        return $this->printed($card->card);
    }

    /** A visible card's printed name: `Name: Subtitle` on the screen, `Name` in the journal. */
    private function printed(string $slug): string
    {
        $printed = $this->corpus->card($slug);

        return $this->short ? $printed->name : $printed->displayName();
    }

    /** « Carte cachée de la main de Player 2 »: the area and the seat of a hidden card, never its rank. */
    public function hiddenIn(int $seat, string $zone): string
    {
        return sprintf('%s %s de %s', self::HIDDEN, self::ZONES[$zone] ?? $zone, $this->seat($seat));
    }

    /** The name of a seat, `Player {n}` when the session gave it none. */
    public function seat(int $seat): string
    {
        return $this->seats[$seat] ?? sprintf('Player %d', $seat + 1);
    }

    /** The signed gap a number `n1` names: « +1 », « −1 », « 0 ». */
    public static function signed(int $number): string
    {
        return match (true) {
            $number > 0 => '+' . $number,
            $number < 0 => "\u{2212}" . abs($number),
            default => '0',
        };
    }

    /** @return array{0: int, 1: string}|null the seat and the area of a [name by place](CyberpunkHiddenCards.php#nom-de-place) */
    private static function place(string $piece): ?array
    {
        $zones = implode('|', array_keys(self::ZONES));

        return 1 === preg_match('/^s([01])-(' . $zones . ')-\d{2}$/', $piece, $match)
            ? [(int) $match[1], $match[2]]
            : null;
    }

    /** « d6 (4) de Player 1 »: the die in the area of the seat that holds it, its value as the state shows it. */
    private function die(string $piece, string $shape): string
    {
        foreach ($this->state->seats as $seat) {
            foreach ([ZoneKind::Fixer, ZoneKind::Gig] as $zone) {
                foreach ($seat->dice($zone) as $die) {
                    if (Designation::die(new DieIdentity($die->owner, $die->shape)) === $piece) {
                        return sprintf('%s (%d) de %s', $shape, $die->value, $this->seat($seat->seat));
                    }
                }
            }
        }

        return $shape;
    }

    /** An effect, an option, a number, a line or a replacement ([the table](#les-noms)); `null` for anything else. */
    private function effectPiece(string $piece, ?string $card): ?string
    {
        $number = Designation::indexOf('n', $piece);
        if (null !== $number) {
            return self::signed($number);
        }
        $effect = Designation::indexOf('e', $piece);
        if (null !== $effect) {
            return $this->effect($effect);
        }
        $option = Designation::indexOf('o', $piece);
        if (null !== $option) {
            return $this->option($piece) ?? sprintf('Option %d', $option + 1);
        }
        $line = Designation::indexOf('l', $piece);
        if (null !== $line) {
            return $this->line($line, $card);
        }
        $replacement = Designation::indexOf('r', $piece);
        if (null !== $replacement) {
            $mark = $this->state->effects->replaced[$replacement] ?? null;

            return null === $mark ? null : $this->card($mark->card);
        }

        return null;
    }

    /** The source card of the effect `$id`, pending, resolving or suspended. */
    private function effect(int $id): ?string
    {
        $effects = $this->state->effects;
        $all = [...$effects->pending, $effects->resolving?->effect, $effects->suspended?->effect];
        foreach (array_filter($all, static fn (?EffectInstance $one): bool => null !== $one) as $effect) {
            if ($effect->id === $id) {
                return isset($this->cards[$effect->source->id])
                    ? $this->card($effect->source->id)
                    : $this->printed($effect->source->card);
            }
        }

        return null;
    }

    /** The printed text of an option of the choice asked (E9/5.35); `null` when none is asked or it has none. */
    private function option(string $piece): ?string
    {
        if (null === $this->state->effects->resolving) {
            return null;
        }
        $served = CyberpunkOptionTexts::of(['kind' => RequestKind::ChooseOption->value], $this->state, $this->abilities);
        foreach ((array) ($served['options'] ?? []) as $option) {
            if (\is_array($option) && $piece === $option['option'] && \is_string($option['text'])) {
                return $option['text'];
            }
        }

        return null;
    }

    /** The printed text of the line `$index` of the card `$card`, never of a card the seat does not see. */
    private function line(int $index, ?string $card): ?string
    {
        $instance = null === $card ? null : ($this->cards[$card] ?? null);
        if (null === $instance) {
            return null;
        }
        if (null !== $this->hidden && $this->hidden->hides($instance->id)) {
            return 'Capacité d\'une carte cachée';
        }
        foreach ($this->abilities->abilities($instance->card)->lines as $line) {
            if ($line->index === $index) {
                return $line->text;
            }
        }

        return null;
    }

    /** A card type an option names by its name (`unit`): its printed type. */
    private function typeOf(string $piece): ?string
    {
        foreach (CardType::cases() as $type) {
            if (strtolower($type->value) === $piece) {
                return $type->value;
            }
        }

        return null;
    }
}
