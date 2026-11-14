<?php

declare(strict_types=1);

namespace App\Tests\Core\Card\Legality;

use App\Core\Card\Legality\BannedCards;
use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Repository\CardLegalityRepository;
use PHPUnit\Framework\TestCase;

/**
 * Le résolveur décide **quelle banlist répond**, et une seule de ses décisions est
 * difficile : distinguer « rien n'est interdit dans ce format » de « ce format n'a jamais
 * été saisi ». Les deux rendent un ensemble vide et disent le contraire l'un de l'autre — se
 * tromper là ferait déclarer légal, avec aplomb, un deck que personne n'a vérifié.
 */
final class CardLegalityResolverTest extends TestCase
{
    /**
     * Ce qu'un importeur ne doit jamais nommer : les deux entités de la légalité saisie à la main,
     * leurs tables, et le drapeau. Les deux tables de l'ADR 0185 y sont par leur NOM, et non par
     * le préfixe `CardLegality` qui les ramasserait toutes deux : un garde qui ne couvrirait la
     * paire que par coïncidence de préfixe cesserait de la couvrir au premier renommage.
     */
    private const LEGALITY_WRITERS = [
        'CardLegalityPair',
        'card_legality_pair',
        'CardLegality',
        'card_legality',
        'setBanned',
    ];

    /**
     * Sans format nommé, la seule réponse disponible est le drapeau `Card::$banned`, qui ne
     * nomme aucun format. `format` reste donc `null`, et c'est l'aveu — pas un oubli.
     */
    public function test_no_format_falls_back_to_the_hand_curated_flag(): void
    {
        $banned = $this->resolver(hasFormat: false)->forGame(new Game(), null);

        self::assertSame(BannedCards::SOURCE_FLAG, $banned->source);
        self::assertNull($banned->format);
        self::assertFalse($banned->isFormatKnown());
    }

    /**
     * **Le cas qui justifie `hasFormat()`.** Un format qu'aucune ligne ne décrit n'est pas un
     * format sans interdits : c'est un inconnu, et la meilleure réponse connue reste le
     * drapeau. Retomber sur une banlist vide ferait qu'une base fraîche certifierait tout.
     */
    public function test_an_unfilled_format_falls_back_rather_than_declaring_nothing_banned(): void
    {
        $card = (new CardRiftbound())->setBanned(true);

        $banned = $this->resolver(hasFormat: false)->forGame(new Game(), 'standard');

        self::assertSame(BannedCards::SOURCE_FLAG, $banned->source);
        self::assertTrue($banned->isBanned($card), 'Le drapeau doit continuer de répondre.');
    }

    /**
     * Un format saisi répond seul : le drapeau ne s'y ajoute pas. Une carte interdite « dans
     * le format qui nous intéresse » peut être parfaitement légale dans celui qu'on demande,
     * et c'est toute la raison d'être de la table.
     */
    public function test_a_filled_format_answers_alone_and_ignores_the_flag(): void
    {
        $legal = $this->card(7, banned: true);
        $forbidden = $this->card(9, banned: false);

        $banned = $this->resolver(hasFormat: true, bannedIds: [9 => true])->forGame(new Game(), 'standard');

        self::assertSame(BannedCards::SOURCE_TABLE, $banned->source);
        self::assertSame('standard', $banned->format);
        self::assertFalse($banned->isBanned($legal), 'Le drapeau ne doit plus peser sur un format saisi.');
        self::assertTrue($banned->isBanned($forbidden));
    }

    /** Une carte sans id ne peut appartenir à aucune liste : elle n'est jamais interdite. */
    public function test_a_card_without_an_identifier_is_never_in_a_table_banlist(): void
    {
        $banned = $this->resolver(hasFormat: true, bannedIds: [9 => true])->forGame(new Game(), 'standard');

        self::assertFalse($banned->isBanned(new CardRiftbound()));
    }

    /**
     * ADR 0185 : un format saisi rend ses TROIS réponses — l'interdite, la restreinte avec son
     * nombre, la paire dans les deux sens —, et la moitié « bannie » est l'objet même que
     * `forGame()` rend, champ pour champ.
     */
    public function test_a_filled_format_answers_its_three_states(): void
    {
        $banned = $this->card(9, banned: false);
        $restricted = $this->card(11, banned: false);
        $one = $this->card(20, banned: false);
        $two = $this->card(30, banned: false);

        $resolver = $this->resolver(
            hasFormat: true,
            bannedIds: [9 => true],
            restricted: [11 => 1],
            pairs: [[20, 30]],
        );
        $legality = $resolver->forFormat(new Game(), 'standard');

        self::assertEquals($resolver->forGame(new Game(), 'standard'), $legality->banned);
        self::assertTrue($legality->banned->isBanned($banned));
        self::assertSame(1, $legality->copiesAllowed($restricted));
        self::assertNull($legality->copiesAllowed($banned), 'Une bannie n\'est pas une restreinte.');
        self::assertTrue($legality->isForbiddenPair($one, $two));
        self::assertTrue($legality->isForbiddenPair($two, $one), 'Une paire est la même dans les deux sens.');
        self::assertFalse($legality->isForbiddenPair($one, $restricted));
        self::assertFalse($legality->isForbiddenPair($one, $one), 'Une carte ne fait pas paire avec elle-même.');
    }

    /**
     * Le repli est INCHANGÉ par les deux nouvelles réponses : un format jamais saisi répond par le
     * drapeau, n'annonce aucun format, et ne restreint ni n'apparie rien — même si le dépôt en
     * rendrait, ce qu'il ne fait pas pour un format absent.
     */
    public function test_the_fallback_carries_neither_restriction_nor_pair(): void
    {
        $card = $this->card(11, banned: true);

        $legality = $this->resolver(hasFormat: false, restricted: [11 => 2], pairs: [[11, 12]])
            ->forFormat(new Game(), 'standard');

        self::assertSame(BannedCards::SOURCE_FLAG, $legality->banned->source);
        self::assertNull($legality->banned->format);
        self::assertTrue($legality->banned->isBanned($card));
        self::assertSame([], $legality->restricted());
        self::assertSame([], $legality->pairs());
        self::assertNull($legality->copiesAllowed($card));
    }

    /**
     * Le pendant du garde de `CardTest` : aucun importeur ne doit écrire ces tables. La
     * donnée est saisie à la main et les imports sont idempotents et rejoués — un importeur
     * qui y toucherait réinitialiserait toutes les interdictions au passage suivant, sans
     * qu'aucun autre test ne s'en aperçoive.
     *
     * Le contrôle porte sur **tous** les importeurs, trouvés en balayant les dossiers
     * `Service` dont le nom contient « Import », plutôt que sur celui des cartes : un second
     * jeu apportera le sien, et une liste figée ne le couvrirait pas. Il couvre `card_legality`
     * ET `card_legality_pair` (ADR 0185), chacune par son nom.
     */
    public function test_no_importer_writes_the_legality_tables(): void
    {
        $root = \dirname(__DIR__, 4);
        $importers = glob($root . '/src/Plugin/*/Service/*Import*/*.php') ?: [];
        self::assertNotSame([], $importers, 'Aucun importeur trouvé — le garde ne balaie plus rien.');

        $offenders = [];
        foreach ($importers as $importer) {
            $source = (string) file_get_contents($importer);
            foreach (self::LEGALITY_WRITERS as $writer) {
                if (str_contains($source, $writer)) {
                    $offenders[] = basename($importer) . ' (' . $writer . ')';
                }
            }
        }

        self::assertSame(
            [],
            $offenders,
            'Un importeur écrit la légalité : elle ne survivrait pas au prochain import.',
        );
    }

    private function card(int $id, bool $banned): CardRiftbound
    {
        $card = (new CardRiftbound())->setBanned($banned);

        // `Card::$id` est généré par Doctrine et n'a pas de setter — la réflexion est le seul
        // moyen de tester une correspondance par id sans base.
        $property = new \ReflectionProperty(\App\Core\Card\Entity\Card::class, 'id');
        $property->setValue($card, $id);

        return $card;
    }

    /**
     * @param array<int, true>            $bannedIds
     * @param array<int, int>             $restricted
     * @param list<array{0: int, 1: int}> $pairs
     */
    private function resolver(
        bool $hasFormat,
        array $bannedIds = [],
        array $restricted = [],
        array $pairs = [],
    ): CardLegalityResolver {
        $repository = $this->createStub(CardLegalityRepository::class);
        $repository->method('hasFormat')->willReturn($hasFormat);
        $repository->method('bannedCardIds')->willReturn($bannedIds);
        $repository->method('restrictedCopies')->willReturn($restricted);
        $repository->method('forbiddenPairs')->willReturn($pairs);

        return new CardLegalityResolver($repository);
    }
}
