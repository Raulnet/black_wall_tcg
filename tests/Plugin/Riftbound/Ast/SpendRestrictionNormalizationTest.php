<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\Grammar\SpendRestrictionNormalizer;
use PHPUnit\Framework\TestCase;

/**
 * **Deux grammaires, un nœud** — la normalisation du schéma 2.161, tenue sur les artefacts.
 *
 * La preuve est `Lux, Crownguard`, imprimée deux fois : `ogs-014-024` écrit « *Use only to play
 * spells* » et `ven-sp6-006` « *Spend this Energy only to play spells* ». Les deux doivent
 * produire le **même** `useRestriction` — une égalité, pas une ressemblance, la stance de
 * `LongFormNormalizationTest` pour l'ADR 0047.
 *
 * La seconde moitié est la garde : un pas restrictif que rien ne précède **reste** dans l'effet,
 * donc sa carte garde son refus nommé plutôt que d'obtenir une borne que personne n'a lue.
 */
final class SpendRestrictionNormalizationTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';

    /** Les six artefacts de la forme « *Spend this Energy only …* » que la task-104 fait bouger. */
    private const NORMALIZED = [
        'ven-sp6-006', 'ven-190-166', 'ven-141-166',
        'unl-197-219', 'unl-234-219', 'unl-234-star-219',
    ];

    /** @return array<string, mixed> */
    private function artifact(string $cardId): array
    {
        $path = sprintf('%s/src/Plugin/Riftbound/Resources/Knowledge/CardAst/%s.json', self::ROOT, $cardId);
        if (!is_file($path)) {
            self::markTestSkipped('Artefacts absents — lancer `riftbound:ast:generate`.');
        }

        $payload = json_decode((string) file_get_contents($path), true);
        self::assertIsArray($payload);

        return $payload;
    }

    public function test_the_two_printings_of_lux_crownguard_carry_the_same_restriction(): void
    {
        $printed = $this->artifact('ogs-014-024')['abilities'][0]['useRestriction'];
        $spoken = $this->artifact('ven-sp6-006')['abilities'][0]['useRestriction'];

        self::assertSame($printed, $spoken, 'ADR 0047 : la définition l’emporte sur la forme.');
    }

    public function test_no_normalized_ability_keeps_a_spend_added_resource_node(): void
    {
        foreach (self::NORMALIZED as $cardId) {
            $encoded = json_encode($this->artifact($cardId));
            self::assertIsString($encoded);
            self::assertStringNotContainsString(
                'spend_added_resource',
                $encoded,
                $cardId . ' : le pas restrictif est devenu une borne d’usage.',
            );
        }
    }

    public function test_the_window_bound_names_no_action_and_no_type(): void
    {
        // 308 — « *Spend this Energy only during showdowns* » borne un MOMENT, jamais un objet.
        $purposes = $this->artifact('unl-197-219')['abilities'][0]['useRestriction']['purposes'];

        self::assertSame([['action' => null, 'cardTypeIds' => null, 'window' => 'showdown']], $purposes);
    }

    public function test_the_compound_bound_reads_like_the_printed_one(): void
    {
        // `Butcher of the Sands` écrit « *play units or activated abilities of units* », ce que
        // `Fire Below the Mountain` imprime déjà sous « *play gear or use gear abilities* ».
        $butcher = $this->artifact('ven-190-166')['abilities'][0]['useRestriction']['purposes'];
        $ornn = $this->artifact('sfd-189-221')['abilities'][0]['useRestriction']['purposes'];

        self::assertSame(['play', 'activate_ability'], array_column($butcher, 'action'));
        self::assertSame(array_column($ornn, 'action'), array_column($butcher, 'action'));
        self::assertSame([['unit'], ['unit']], array_column($butcher, 'cardTypeIds'));
    }

    public function test_a_restrictive_step_that_follows_nothing_is_left_where_it_is(): void
    {
        $ability = [
            'kind' => 'activated',
            'effect' => ['kind' => 'sequence', 'steps' => [
                ['kind' => 'modifier', 'permissionId' => 'spend_added_resource', 'permissionFilter' => [
                    'cardTypeIds' => ['spell'], 'namedConditions' => [],
                ]],
            ]],
            'useRestriction' => null,
        ];

        self::assertSame($ability, (new SpendRestrictionNormalizer())->normalize($ability));
    }

    public function test_a_bound_the_vocabulary_cannot_say_is_left_where_it_is(): void
    {
        $ability = [
            'kind' => 'activated',
            'effect' => ['kind' => 'sequence', 'steps' => [
                ['kind' => 'action', 'effectId' => 'add_resource'],
                ['kind' => 'modifier', 'permissionId' => 'spend_added_resource', 'permissionFilter' => [
                    'cardTypeIds' => ['spell'], 'namedConditions' => [], 'tags' => ['Equipment'],
                ]],
            ]],
            'useRestriction' => null,
        ];

        self::assertSame($ability, (new SpendRestrictionNormalizer())->normalize($ability));
    }
}
