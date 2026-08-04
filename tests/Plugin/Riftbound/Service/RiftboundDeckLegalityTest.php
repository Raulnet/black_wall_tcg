<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service;

use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Game\Entity\Domain;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundDomainIdentity;
use App\Plugin\Riftbound\Service\RiftboundDeckLegality;
use App\Repository\CardLegalityRepository;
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
     * ligne doit donc sortir sans numéro de règle et en `OPEN` : un `PASS` présenterait
     * une supposition comme une vérification, et une taille maximale inventée écrirait une
     * règle de jeu dans un service d'affichage.
     */
    public function test_the_sideboard_is_reported_as_an_open_question(): void
    {
        $check = $this->find($this->checksFor(['sideboard' => $this->lines(8)]), 'Sideboard');

        self::assertSame(LegalityCheck::OPEN, $check->status);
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
     * `103.1.b` — l'identité de domaine. La ligne doit **nommer les coupables** : c'est ce
     * qui permet à l'écran de mener jusqu'à eux, et une contrainte qui dit seulement « une
     * carte est hors identité » sur un deck de 56 cartes n'aide personne.
     */
    public function test_the_domain_identity_line_names_the_cards_at_fault(): void
    {
        $deck = new Deck();
        // La section compte : `RiftboundDomainIdentity` ne lit l'identité que sur la ligne
        // `legend`, donc une ligne sans section ne dicte rien du tout.
        $legend = $this->domainCard('A Legend', ['fury', 'chaos'], 1)->setSection('legend');
        $deck->addDeckCard($legend);

        $offender = $this->domainCard('Mind spell', ['mind'], 2);
        $offender->getCard()->setName('Off identity');

        $check = $this->find($this->checksFor([
            'legend' => [$legend],
            'main' => [$offender, $this->domainCard('Fury unit', ['fury'], 3)],
        ], $deck), 'Domain Identity');

        self::assertSame(LegalityCheck::FAIL, $check->status);
        self::assertSame('103.1.b', $check->rule);
        self::assertSame([$offender->getCard()->getId()], $check->cardIds);
    }

    /** Sans Legend il n'y a pas d'identité : la ligne disparaît plutôt que d'accuser à vide. */
    public function test_there_is_no_identity_line_without_a_legend(): void
    {
        $checks = $this->checksFor(['main' => [$this->domainCard('Anything', ['mind'], 1)]]);

        foreach ($checks as $check) {
            self::assertStringNotContainsString('Domain Identity', $check->label);
        }
    }

    /**
     * `103.4.c` — pas deux Battlefields du même nom. La contrainte s'applique toujours en
     * Duel, où il en faut trois (485.4.a).
     */
    public function test_two_battlefields_of_the_same_name_fail(): void
    {
        // Aiguille précise : « Battlefield » seul attraperait d'abord la ligne de *taille*
        // (485.4.a), qui passe ici puisque 2 + 1 font bien trois.
        $check = $this->find(
            $this->checksFor(['battlefield' => [$this->line('The Arena', 2), $this->line('Void Gate', 1)]]),
            'duplicated',
        );

        self::assertSame(LegalityCheck::FAIL, $check->status);
        self::assertSame('103.4.c', $check->rule);
    }

    /**
     * `825` — **Unique** : un seul exemplaire, quel que soit ce que `103.2.b` autoriserait
     * par ailleurs. Le mot-clé est repéré sur sa forme entre crochets, celle du corpus.
     */
    public function test_a_unique_card_in_two_copies_fails(): void
    {
        $unique = $this->domainCard('Singular Relic', [], 7);
        $unique->setQuantity(2);
        $unique->getCard()->setRulesText('[Unique] (Your deck can have only 1 card with this name.)');

        $check = $this->find($this->checksFor(['main' => [$unique]]), 'Unique');

        self::assertSame(LegalityCheck::FAIL, $check->status);
        self::assertSame('825', $check->rule);
        self::assertSame([7], $check->cardIds);
    }

    /** Aucune carte Unique dans le deck : pas de ligne « rien à signaler » à faire lire. */
    public function test_no_unique_line_when_no_unique_card_is_present(): void
    {
        foreach ($this->checksFor(['main' => $this->lines(3)]) as $check) {
            self::assertStringNotContainsString('Unique', $check->label);
        }
    }

    /**
     * @param array<string, DeckCard[]> $sections
     * @return LegalityCheck[]
     */
    private function checksFor(array $sections, ?Deck $deck = null): array
    {
        // Les decks de ce test n'ont pas de `Game`, donc aucun format n'est atteignable et le
        // résolveur n'est jamais interrogé : la ligne « banned » retombe sur `Card::$banned`,
        // qui est précisément ce que ces cas vérifient. Le dépôt est simulé pour construire le
        // résolveur, pas pour répondre.
        $resolver = new CardLegalityResolver($this->createStub(CardLegalityRepository::class));

        return (new RiftboundDeckLegality(new RiftboundDomainIdentity(), $resolver))
            ->checks($deck ?? new Deck(), $sections);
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

    /**
     * Une ligne dont la carte porte des domaines **et un id**.
     *
     * L'id est indispensable : les lignes de la checklist désignent les coupables par id, et
     * des entités non persistées en ont toutes `null` — deux cartes différentes deviendraient
     * alors indistinguables, et le test passerait en ne prouvant rien.
     *
     * @param list<string> $domains
     */
    private function domainCard(string $name, array $domains, int $id): DeckCard
    {
        $card = new CardRiftbound();
        $card->setName($name);

        foreach ($domains as $slug) {
            $domain = new Domain();
            $domain->setOriginId($slug);
            $domain->setName(ucfirst($slug));
            $card->addDomain($domain);
        }

        // `Card::$id` est privé et sans setter — normal pour une clé générée. La réflexion
        // est ici le moindre mal : l'alternative serait un test d'intégration avec une base
        // pour vérifier une règle qui n'a pourtant besoin d'aucune persistance.
        $reflection = new \ReflectionProperty(\App\Core\Card\Entity\Card::class, 'id');
        $reflection->setValue($card, $id);

        return (new DeckCard())->setCard($card)->setQuantity(1);
    }
}
