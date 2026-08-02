<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

use App\Core\Contract\DeckLegalityInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;

/**
 * Checklist de construction d'un deck Riftbound (`getdesign.md` §12.3).
 *
 * **Chaque numéro cité a été relu dans `document/RiftboundCoreRules_en_EN.md`**, et trois
 * d'entre eux contredisent ce qu'on croit savoir en regardant une liste de deck :
 *
 * - Le **Chosen Champion fait partie des 40** (103.2 : « A Main Deck of at least 40 cards:
 *   A Chosen Champion Unit, as well as Units, Gear, and Spells »). Le corpus le range dans
 *   une section à part — 39 + 1 — donc compter la seule section `main` afficherait 39/40 et
 *   déclarerait illégal chaque deck préconstruit du jeu.
 * - Le main deck est « **at least** 40 », pas exactement 40 : un deck de 42 cartes est
 *   légal. Une vérification d'égalité serait un faux positif permanent.
 * - Le nombre de **Battlefields vient du mode de jeu**, pas de la construction (103.4.a).
 *   Les trois viennent de 485.4.a, la règle du Duel — le seul mode que ce projet couvre
 *   (`CLAUDE.md`). En mode Match c'est la même valeur mais une autre règle, et en FFA une
 *   autre valeur : ce nombre n'a pas sa place dans une constante générique.
 *
 * Et un dernier point, qui est le plus important : **le règlement ne parle pas de
 * sideboard.** Zéro occurrence dans les 2 484 lignes. Le corpus en contient pourtant, donc
 * la ligne existe — mais en `UNKNOWN`, comme une hypothèse ouverte, jamais en `PASS`.
 */
final readonly class RiftboundDeckLegality implements DeckLegalityInterface
{
    /** 103.2 — « A Main Deck of **at least** 40 cards », Chosen Champion compris. */
    private const MAIN_DECK_MINIMUM = 40;

    /** 103.3.a — « 12 Rune Cards ». */
    private const RUNE_DECK_SIZE = 12;

    /** 485.4.a — chaque joueur fournit trois Battlefields **en mode Duel**. */
    private const DUEL_BATTLEFIELDS = 3;

    /** 103.2.b — jusqu'à 3 exemplaires d'une même carte nommée. */
    private const MAX_COPIES = 3;

    /**
     * @param array<string, DeckCard[]> $sections
     * @return LegalityCheck[]
     */
    public function checks(Deck $deck, array $sections): array
    {
        // Le champion est compté avec le main deck : c'est la 40e carte au sens de 103.2.
        $mainDeck = $this->copies($sections, 'main') + $this->copies($sections, 'champion');

        return array_values(array_filter([
            $this->exactly('Champion Legend', $this->copies($sections, 'legend'), 1, '103.1'),
            $this->atLeast('Main deck', $mainDeck, self::MAIN_DECK_MINIMUM, '103.2'),
            $this->exactly('Rune deck', $this->copies($sections, 'rune'), self::RUNE_DECK_SIZE, '103.3.a'),
            $this->exactly(
                'Battlefields',
                $this->copies($sections, 'battlefield'),
                self::DUEL_BATTLEFIELDS,
                '485.4.a',
            ),
            $this->copyLimit($sections),
            $this->banned($sections),
            $this->sideboard($sections),
        ]));
    }

    /** Une taille imposée à l'unité près. */
    private function exactly(string $label, int $actual, int $expected, string $rule): LegalityCheck
    {
        return new LegalityCheck(
            sprintf('%s %d / %d', $label, $actual, $expected),
            $actual === $expected ? LegalityCheck::PASS : LegalityCheck::FAIL,
            $rule,
        );
    }

    /** Un plancher : au-dessus, c'est légal — d'où le « ≥ » écrit, pas un « / ». */
    private function atLeast(string $label, int $actual, int $minimum, string $rule): LegalityCheck
    {
        return new LegalityCheck(
            sprintf('%s %d (≥ %d)', $label, $actual, $minimum),
            $actual >= $minimum ? LegalityCheck::PASS : LegalityCheck::FAIL,
            $rule,
        );
    }

    /**
     * 103.2.b — la limite porte sur le **nom**, pas sur l'id : « deux cartes ont des noms
     * différents même si elles représentent le même personnage » (103.2.b.2), et
     * inversement une réimpression partage le nom. Compter par id laisserait passer un deck
     * illégal contenant six exemplaires du même sort en deux éditions.
     *
     * @param array<string, DeckCard[]> $sections
     */
    private function copyLimit(array $sections): LegalityCheck
    {
        $copiesByName = [];
        foreach (['main', 'champion'] as $section) {
            foreach ($sections[$section] ?? [] as $line) {
                $name = (string) $line->getCard()?->getName();
                $copiesByName[$name] = ($copiesByName[$name] ?? 0) + $line->getQuantity();
            }
        }

        $over = array_filter($copiesByName, static fn (int $c): bool => $c > self::MAX_COPIES);

        return new LegalityCheck(
            $over === []
                ? sprintf('At most %d copies per name', self::MAX_COPIES)
                : sprintf('%d card(s) over %d copies', count($over), self::MAX_COPIES),
            $over === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '103.2.b',
        );
    }

    /**
     * 103.2.e — « Subject to card legality of the Format being played ». Le drapeau `banned`
     * est saisi à la main et ne dit rien du format ; il vaut donc « interdite dans le format
     * qui nous intéresse », et cette ligne ne prétend pas plus.
     *
     * @param array<string, DeckCard[]> $sections
     */
    private function banned(array $sections): LegalityCheck
    {
        $banned = 0;
        foreach ($sections as $lines) {
            foreach ($lines as $line) {
                $banned += $line->getCard()?->isBanned() ? 1 : 0;
            }
        }

        return new LegalityCheck(
            $banned === 0 ? 'No banned card' : sprintf('%d banned card(s)', $banned),
            $banned === 0 ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '103.2.e',
        );
    }

    /**
     * Le règlement ne mentionne le sideboard nulle part — vérifié : zéro occurrence. La
     * ligne sort donc sans numéro de règle et en `UNKNOWN`, ce que le thème rend en `!`
     * orange : une taille maximale inventée ici serait une règle de jeu écrite dans un
     * service d'affichage.
     *
     * @param array<string, DeckCard[]> $sections
     */
    private function sideboard(array $sections): ?LegalityCheck
    {
        $copies = $this->copies($sections, 'sideboard');

        return $copies === 0 ? null : new LegalityCheck(
            sprintf('Sideboard %d — no rule found in the rulebook', $copies),
            LegalityCheck::UNKNOWN,
        );
    }

    /** @param array<string, DeckCard[]> $sections */
    private function copies(array $sections, string $section): int
    {
        return array_reduce(
            $sections[$section] ?? [],
            static fn (int $total, DeckCard $line): int => $total + $line->getQuantity(),
            0,
        );
    }
}
