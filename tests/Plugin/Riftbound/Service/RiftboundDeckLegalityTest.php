<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\RiftboundDeckLegality;
use PHPUnit\Framework\TestCase;

/**
 * Une checklist de légalité qui se trompe est pire que pas de checklist : elle fait
 * corriger un deck qui était déjà légal. Les cas ci-dessous sont ceux où la lecture naïve
 * d'une liste de deck donne la mauvaise réponse — chacun est ancré sur la règle relue dans
 * `document/RiftboundCoreRules_en_EN.md`.
 */
final class RiftboundDeckLegalityTest extends TestCase
{
    /**
     * **Le piège principal.** 103.2 : « A Main Deck of at least 40 cards: A Chosen Champion
     * Unit, as well as Units, Gear, and Spells » — le Chosen Champion est dans les 40. Le
     * corpus le range dans sa propre section (39 + 1), donc ne compter que `main`
     * déclarerait illégal *chaque deck préconstruit du jeu*.
     */
    public function test_the_chosen_champion_counts_towards_the_forty_cards(): void
    {
        $checks = $this->checksFor([
            'main' => $this->lines(39),
            'champion' => $this->lines(1),
        ]);

        self::assertSame(LegalityCheck::PASS, $this->find($checks, 'Main deck')->status);
        self::assertStringContainsString('40', $this->find($checks, 'Main deck')->label);
    }

    /** 103.2 dit « at least » : 42 cartes est légal, une égalité stricte serait un faux positif. */
    public function test_a_larger_main_deck_stays_legal(): void
    {
        $checks = $this->checksFor(['main' => $this->lines(42)]);

        self::assertSame(LegalityCheck::PASS, $this->find($checks, 'Main deck')->status);
    }

    public function test_a_short_main_deck_fails(): void
    {
        $checks = $this->checksFor(['main' => $this->lines(38), 'champion' => $this->lines(1)]);

        self::assertSame(LegalityCheck::FAIL, $this->find($checks, 'Main deck')->status);
    }

    /**
     * Les trois Battlefields viennent du **mode de jeu** (485.4.a, Duel), pas de la
     * construction : 103.4.a y renvoie explicitement. Le numéro affiché doit être celui-là.
     */
    public function test_the_battlefield_count_cites_the_duel_rule(): void
    {
        $checks = $this->checksFor(['battlefield' => $this->lines(3)]);
        $check = $this->find($checks, 'Battlefields');

        self::assertSame(LegalityCheck::PASS, $check->status);
        self::assertSame('485.4.a', $check->rule);
    }

    /**
     * 103.2.b.2 : « Cards have different names even if they represent the same character ».
     * La limite porte donc sur le nom — compter par id laisserait passer six exemplaires du
     * même sort réparti sur deux éditions.
     */
    public function test_the_copy_limit_counts_names_not_identifiers(): void
    {
        $checks = $this->checksFor([
            'main' => [
                $this->line('Disintegrate', 3),
                $this->line('Disintegrate', 2),
            ],
        ]);

        self::assertSame(LegalityCheck::FAIL, $this->find($checks, 'copies')->status);
    }

    public function test_three_copies_of_a_name_are_allowed(): void
    {
        $checks = $this->checksFor(['main' => [$this->line('Disintegrate', 3)]]);

        self::assertSame(LegalityCheck::PASS, $this->find($checks, 'copies')->status);
    }

    /**
     * Le règlement ne mentionne le sideboard **nulle part** — vérifié, zéro occurrence. La
     * ligne doit donc sortir sans numéro de règle et en `UNKNOWN` : un `PASS` présenterait
     * une supposition comme une vérification, et une taille maximale inventée écrirait une
     * règle de jeu dans un service d'affichage.
     */
    public function test_the_sideboard_is_reported_as_an_open_question(): void
    {
        $check = $this->find($this->checksFor(['sideboard' => $this->lines(8)]), 'Sideboard');

        self::assertSame(LegalityCheck::UNKNOWN, $check->status);
        self::assertNull($check->rule);
    }

    /** Pas de sideboard, pas de ligne : une contrainte sans objet n'est pas une contrainte. */
    public function test_a_deck_without_sideboard_has_no_sideboard_line(): void
    {
        foreach ($this->checksFor(['main' => $this->lines(40)]) as $check) {
            self::assertStringNotContainsString('Sideboard', $check->label);
        }
    }

    public function test_a_banned_card_fails_the_format_legality_line(): void
    {
        $banned = $this->line('The Arena\'s Greatest', 1);
        $banned->getCard()?->setBanned(true);

        $check = $this->find($this->checksFor(['battlefield' => [$banned]]), 'banned');

        self::assertSame(LegalityCheck::FAIL, $check->status);
        self::assertSame('103.2.e', $check->rule);
    }

    /**
     * @param array<string, DeckCard[]> $sections
     * @return LegalityCheck[]
     */
    private function checksFor(array $sections): array
    {
        return (new RiftboundDeckLegality())->checks(new Deck(), $sections);
    }

    /** @param LegalityCheck[] $checks */
    private function find(array $checks, string $needle): LegalityCheck
    {
        foreach ($checks as $check) {
            if (str_contains($check->label, $needle)) {
                return $check;
            }
        }

        self::fail(sprintf('No legality line matching "%s".', $needle));
    }

    /** @return DeckCard[] one line carrying the whole quantity */
    private function lines(int $quantity): array
    {
        return [$this->line('Card', $quantity)];
    }

    private function line(string $name, int $quantity): DeckCard
    {
        $card = new CardRiftbound();
        $card->setName($name);

        return (new DeckCard())->setCard($card)->setQuantity($quantity);
    }
}
