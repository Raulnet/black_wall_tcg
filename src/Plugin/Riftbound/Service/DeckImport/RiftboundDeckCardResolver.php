<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckImport;

use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\InvalidDeckListException;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Maps a deck-list card name onto one imported `CardRiftbound`.
 *
 * Two problems have to be solved deterministically here:
 *
 * 1. **Deck lists name legends by champion.** The file writes `Jinx, Loose Cannon` while
 *    the printed card is named `Loose Cannon` and only carries `Jinx` as a tag. Same for
 *    the starter legends (`Annie, Dark Child` => `Dark Child - Starter`) and for the
 *    starter units when a list writes them by champion and title. So a name that does not
 *    match head-on is retried as a `<champion>, <title>` pair.
 * 2. **A name maps to several printings.** Alternate arts (`OGN-119a/298`), star variants
 *    (collector number suffixed with a star) and reprints share one name — and by rules
 *    132.1 and 132.3 they ARE one card: a name identifies a card uniquely, and two printings
 *    of it are the same card for deckbuilding and gameplay. Which printing a list gets is
 *    therefore not a question the rules answer; what this class owes is that the answer
 *    never changes in silence. The preference order is: non-showcase rarity first, then
 *    non-variant collector number, then the lowest collector number, then the **oldest Set**
 *    (`SETS_BY_RELEASE`), then the origin id.
 *
 * <a id="une-impression-par-nom"></a>
 * **The oldest Set breaks the tie, not the id** (task-188, T0). A code with no `/total`
 * (`VEN-R05`, `VEN-T04`, `VEN-SP3-006`) parses to collector 0 and so wins over a numbered
 * printing — that is how the eight basic runes resolve to Vendetta today, and changing it
 * would move fifteen resolutions (measured on the 1 180-card corpus). Radiance reprints the
 * runes under the same `R0x` codes: with the id as the last key, `rad-r05` sorted before
 * `ven-r05` and a `make db` silently handed every deck another rune. A Set the list does not
 * know sorts as the newest, so a Set that enters can only win a tie it is not part of.
 * What remains open is named: a future Set reprinting a name under a LOWER collector number
 * would still take it — `RiftboundDeckImporter` then reports the change instead of hiding it.
 */
final class RiftboundDeckCardResolver
{
    /**
     * The Sets in release order, oldest first — a data fact, not a rule: Proving Grounds (OGS)
     * shipped with Origins. A Set that enters the corpus is appended here by the ingestion
     * runbook (task-188); one that is not listed sorts after all of them.
     */
    public const SETS_BY_RELEASE = ['OGN', 'OGS', 'SFD', 'UNL', 'VEN', 'RAD'];

    /** @var array<string, list<CardRiftbound>> lowercased card name => printings */
    private array $byName = [];

    /** @var array<string, list<CardRiftbound>> lowercased tag label => cards */
    private array $byTag = [];

    /** @var array<string, list<CardRiftbound>> `publicCode` before `/`, uppercased => printings */
    private array $byCode = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Loads the whole game corpus once — a deck list touches ~30 distinct names, but the
     * classifications are needed for the champion fallback, and one join-fetch beats a
     * query per line.
     */
    public function prime(Game $game): void
    {
        $this->byName = [];
        $this->byTag = [];
        $this->byCode = [];

        $cards = $this->entityManager->createQueryBuilder()
            ->select('c', 'cl')
            ->from(CardRiftbound::class, 'c')
            ->leftJoin('c.classifications', 'cl')
            ->andWhere('c.game = :game')
            ->setParameter('game', $game)
            ->getQuery()
            ->getResult();

        foreach ($cards as $card) {
            $this->byName[$this->key((string) $card->getName())][] = $card;
            $this->byCode[$this->codeKey((string) $card->getPublicCode())][] = $card;

            foreach ($card->getClassifications() as $classification) {
                if ($classification->getCategory() === Classification::CATEGORY_TAG) {
                    $this->byTag[$this->key((string) $classification->getName())][] = $card;
                }
            }
        }
    }

    /**
     * @return CardRiftbound|null null when the name is in no imported set
     */
    public function resolve(string $name): ?CardRiftbound
    {
        $exact = $this->byName[$this->key($name)] ?? [];
        if ($exact !== []) {
            return $this->preferred($exact);
        }

        return $this->resolveByChampion($name);
    }

    /**
     * <a id="resolution-par-code"></a>
     * A card by the code a riftbound.gg list prints — `OGN-265` for `OGN-265/298` (task-236, T2).
     *
     * The key is the `publicCode` before its `/`, variant suffix and star kept as printed, so
     * `OGN-119a` and `OGN-066*` name their own printing. Several printings may share a prefix
     * (`OGN-189`, `/000` and `/298`): they must then carry **one name** — by 132.1 a name is a
     * card, so the same name is the same card and `preferred()` picks its printing as `resolve()`
     * would. Two names under one code is a refusal, never a pick: the code would then not say
     * which card the list meant. Never seen on the corpus; the test pins it all the same.
     *
     * @return CardRiftbound|null null when no imported printing carries the code
     *
     * @throws InvalidDeckListException when the printings sharing the code carry different names
     */
    public function resolveByCode(string $code): ?CardRiftbound
    {
        $printings = $this->byCode[$this->codeKey($code)] ?? [];
        if ($printings === []) {
            return null;
        }

        $names = array_values(array_unique(array_map(
            static fn (CardRiftbound $card): string => (string) $card->getName(),
            $printings,
        )));
        if (count($names) > 1) {
            throw new InvalidDeckListException(sprintf(
                'Code "%s" is printed on %d different cards (%s) — it names no single card',
                $code,
                count($names),
                implode(', ', $names),
            ));
        }

        return $this->preferred($printings);
    }

    /**
     * Le nom connu le plus proche d'un nom introuvable — « vouliez-vous dire *Yasuo* ? ».
     *
     * Une erreur d'import qui dit seulement « carte introuvable » laisse comparer soixante
     * lignes à un corpus de 1181 cartes à l'œil. La suggestion est ce qui transforme le
     * rapport en correction.
     *
     * Levenshtein, avec un seuil **relatif à la longueur du nom** : une distance fixe
     * proposerait n'importe quoi pour « Ivy » et rien du tout pour
     * « Bloodharbor Ripper ». Au-delà d'un tiers du nom, on préfère ne rien suggérer —
     * une mauvaise suggestion coûte plus cher que pas de suggestion.
     */
    public function suggest(string $name): ?string
    {
        $needle = $this->key($name);
        $budget = (int) max(2, floor(mb_strlen($needle) / 3));
        $best = null;
        $bestDistance = PHP_INT_MAX;

        foreach (array_keys($this->byName) as $candidate) {
            // `levenshtein` est en O(n·m) et le corpus fait ~1000 noms : on écarte d'abord
            // sur la longueur, ce qui évite la quasi-totalité des comparaisons.
            if (abs(mb_strlen($candidate) - mb_strlen($needle)) > $budget) {
                continue;
            }

            $distance = levenshtein($needle, $candidate);
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = $candidate;
            }
        }

        if ($best === null || $bestDistance > $budget) {
            return null;
        }

        // Le nom tel qu'il est imprimé, pas la clé minuscule : c'est ce que l'utilisateur
        // doit recopier dans sa liste.
        return (string) $this->preferred($this->byName[$best])->getName();
    }

    /**
     * `<champion>, <title>`: keep the cards tagged with the champion whose own title
     * matches, the printed name being either `<title>`, `<title> - Starter` or
     * `<short champion>, <title>`.
     */
    private function resolveByChampion(string $name): ?CardRiftbound
    {
        $parts = explode(', ', $name, 2);
        if (count($parts) !== 2) {
            return null;
        }

        [$champion, $title] = $parts;
        $wanted = $this->key($title);

        $candidates = [];
        foreach ($this->byTag[$this->key($champion)] ?? [] as $card) {
            if ($this->titleOf((string) $card->getName()) === $wanted) {
                $candidates[] = $card;
            }
        }

        return $candidates === [] ? null : $this->preferred($candidates);
    }

    /**
     * @param list<CardRiftbound> $cards
     */
    private function preferred(array $cards): CardRiftbound
    {
        usort($cards, fn (CardRiftbound $a, CardRiftbound $b): int
            => $this->rank($a) <=> $this->rank($b));

        return $cards[0];
    }

    /**
     * @return array{0: int, 1: int, 2: int, 3: int, 4: string} showcase, variant, collector n°, Set age, id
     */
    private function rank(CardRiftbound $card): array
    {
        $publicCode = (string) $card->getPublicCode();
        $collector = 0;
        $variant = str_contains($publicCode, '*') ? 1 : 0;

        if (preg_match('/-(\d+)([a-z]?)\*?\//i', $publicCode, $matches) === 1) {
            $collector = (int) $matches[1];
            $variant = $matches[2] !== '' ? 1 : $variant;
        }

        return [
            $card->getRarity() === 'showcase' ? 1 : 0,
            $variant,
            $collector,
            $this->setAge($card),
            (string) $card->getOriginId(),
        ];
    }

    /** `#une-impression-par-nom` — the position of the card's Set in `SETS_BY_RELEASE`, unknown last. */
    private function setAge(CardRiftbound $card): int
    {
        $age = array_search(strtoupper((string) $card->getCardSet()?->getOriginId()), self::SETS_BY_RELEASE, true);

        return $age === false ? count(self::SETS_BY_RELEASE) : $age;
    }

    /** `Master Yi, Honed` and `Dark Child - Starter` both boil down to their title. */
    private function titleOf(string $name): string
    {
        $name = preg_replace('/\s*-\s*Starter$/i', '', $name) ?? $name;
        $parts = explode(', ', $name, 2);

        return $this->key(count($parts) === 2 ? $parts[1] : $name);
    }

    /** `OGN-265/298` and `ogn-265` both key as `OGN-265`; a code with no `/` keys whole. */
    private function codeKey(string $code): string
    {
        return strtoupper(trim(explode('/', $code, 2)[0]));
    }

    private function key(string $value): string
    {
        return mb_strtolower(trim($value));
    }
}
