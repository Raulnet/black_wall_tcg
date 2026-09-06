<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\EntryStateShape;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **359.2.c / 359.2.d — l'état d'entrée qu'une carte écrit sur elle-même**, mesuré sur le corpus.
 *
 * Deux moitiés, la seconde étant celle qui vieillira : les formes **mesurées** (les six cartes qui
 * écrivent leur état sans condition) et ce que le namer refuse — la condition, la passive amie, et
 * les vrais Replacements de la 370, chacun sous son propre nom
 * ({@see EntryStateShape} `#le-nom`).
 */
final class EntryStateShapeTest extends KernelTestCase
{
    /**
     * **Les six cartes du corpus qui écrivent leur état d'entrée SANS condition** — relevé du
     * 2026-09-06, et il est **daté** : une entrante fait rougir ce test, ce qui est son rôle.
     *
     * @return iterable<string, array{string, bool}>
     */
    public static function unconditionalEntryStates(): iterable
    {
        yield 'Arena Kingpin' => ['unl-001-219', true];
        yield 'Eager Drakehound' => ['sfd-006-221', true];
        yield 'Vanguard Attendant' => ['ogs-016-024', true];
        yield 'Yi, Honed' => ['ogs-009-024', true];
        yield 'Iron Ballista' => ['ogn-017-298', false];
        yield "Scryer's Bloom" => ['unl-136-219', false];
    }

    #[DataProvider('unconditionalEntryStates')]
    public function test_a_card_that_writes_its_own_entry_state_is_read(string $cardId, bool $entersReady): void
    {
        $ability = self::entryAbility($cardId);

        self::assertNotNull($ability, 'la carte porte bien une capacité qui regarde son entrée');
        self::assertSame($entersReady, EntryStateShape::read($ability)->entersReady);
    }

    /**
     * **Un vrai Replacement (370) n'est PAS un état d'entrée**, et il ne passe même pas `reads()` :
     * ce qu'il regarde n'est pas une entrée.
     *
     * Les trois cartes sont celles que le relevé de la task-85 a triées de l'autre côté, avec
     * l'événement sous lequel le rapport les nomme désormais (`#le-nom`).
     *
     * @return iterable<string, array{string, string}>
     */
    public static function realReplacements(): iterable
    {
        yield 'Otterpus' => ['ven-053-166', 'conquered'];
        yield 'Void Hatchling' => ['sfd-018-221', 'reveal'];
        yield 'Zilean, Time Mage' => ['unl-086-219', 'card_played'];
    }

    #[DataProvider('realReplacements')]
    public function test_a_real_replacement_is_named_by_the_event_it_watches(string $cardId, string $event): void
    {
        foreach (self::abilitiesOf($cardId) as $ability) {
            if (($ability['kind'] ?? null) !== 'replacement') {
                continue;
            }

            self::assertFalse(EntryStateShape::reads($ability), '370.1.c : ce n\'est pas une entrée');
            self::assertSame($event, EntryStateShape::nameOf($ability));

            return;
        }

        self::fail(sprintf('la carte « %s » ne porte aucun `replacement`', $cardId));
    }

    /**
     * **Le « *if …* » de la carte refuse par SON nom** — il ne demande pas une lecture de plus mais
     * un prédicat relu à l'entrée.
     *
     * `Eager Drakehound` et `Direwing` produisent le MÊME nœud à un `filters` près, ce qui est
     * exactement ce que ce test montre : la frontière de la tranche 1 est là et nulle part ailleurs.
     */
    public function test_a_conditional_entry_state_is_refused_under_its_own_name(): void
    {
        $ability = self::entryAbility('sfd-094-221');

        self::assertNotNull($ability);

        try {
            EntryStateShape::read($ability);
        } catch (EffectNotCompilable $refusal) {
            self::assertSame('replacement:entered_board:condition', $refusal->detail);

            return;
        }

        self::fail('Direwing porte un « *if you control another Dragon* » et doit être refusée');
    }

    /**
     * **Une passive qui vise les AUTRES est refusée sur son sujet** — « *Other friendly units enter
     * ready* » (Magma Wurm) parle d'une population, pas de la carte qui entre.
     *
     * L'appliquer à la source ferait entrer le Magma Wurm lui-même prêt, ce que son texte exclut
     * en écrivant « *Other* ».
     */
    public function test_a_friendly_entry_passive_is_refused_on_its_subject(): void
    {
        $ability = self::entryAbility('ogn-011-298');

        self::assertNotNull($ability);

        try {
            EntryStateShape::read($ability);
        } catch (EffectNotCompilable $refusal) {
            self::assertSame('replacement:entered_board:subject:any', $refusal->detail);

            return;
        }

        self::fail('Magma Wurm vise les autres unités amies et doit être refusée ici');
    }

    /**
     * La première capacité de cette carte qui regarde une entrée, ou `null`.
     *
     * @return array<string, mixed>|null
     */
    private static function entryAbility(string $cardId): ?array
    {
        foreach (self::abilitiesOf($cardId) as $ability) {
            if (EntryStateShape::reads($ability)) {
                return $ability;
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function abilitiesOf(string $cardId): array
    {
        self::bootKernel();

        $reader = self::getContainer()->get(RiftboundCardAstReader::class);
        self::assertInstanceOf(RiftboundCardAstReader::class, $reader);

        $artifact = $reader->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        $found = [];
        foreach ($abilities as $ability) {
            if (is_array($ability)) {
                $found[] = $ability;
            }
        }

        return $found;
    }
}
