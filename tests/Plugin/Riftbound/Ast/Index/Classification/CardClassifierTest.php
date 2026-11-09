<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index\Classification;

use App\Core\Game\Entity\Classification;
use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassifier;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassifiedEffect;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePowerReader;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceSourceReader;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use App\Plugin\Riftbound\Ast\Index\EffectZoneMap;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundGroupResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Le classeur rend, depuis les artefacts CardAst copiés en fixtures (`fixtures/`, régénérés par
 * `riftbound:ast:generate` le 2026-11-09) et les champs de la carte recopiés ici depuis la base (`make db`, le même
 * jour), la classification de chaque carte — **dix familles** sur dix cartes, une légende et son tag, une légende à
 * deux tags, une carte non classée. La médiane est **4** (fiche E2 2.2, `#mesure-corpus-2-2`).
 */
final class CardClassifierTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Resources/Knowledge';

    private const SOURCE = __DIR__ . '/../../../../../../src/Plugin/Riftbound';

    private const FIXTURES = __DIR__ . '/fixtures';

    private const MEDIAN = 4;

    /**
     * Une carte par famille : `cardId`, énergie, puissance, Might, types, et l'unique entrée attendue.
     *
     * @return array<string, array{string, ?int, ?int, ?int, list<string>, EffectFamily, Cadence, Side, Speed}>
     */
    public static function families(): array
    {
        return [
            // « Deal 3 to a unit at a battlefield » — [Action] (806) sur la carte, aucun contrôleur écrit.
            'removal — OGN-009 Hextech Ray' => [
                'ogn-009-298', 1, 1, null, ['spell'],
                EffectFamily::Removal, Cadence::OneShot, Side::Either, Speed::Action,
            ],
            // Un `triggered` (382) qui pioche.
            'draw — OGN-020 Scrapyard Champion' => [
                'ogn-020-298', 5, 1, 5, ['unit'],
                EffectFamily::Draw, Cadence::Recurring, Side::Either, Speed::NeutralOpen,
            ],
            // Une capacité activée (376) à `permissiveKeywordIds: [reaction]` (813).
            'ramp — OGN-081 Seal of Focus' => [
                'ogn-081-298', 0, 1, null, ['gear'],
                EffectFamily::Ramp, Cadence::Repeatable, Side::Either, Speed::Reaction,
            ],
            // Le jeton va dans une `base` dont le propriétaire est `controller` (127) : `self`.
            'board_presence — OGN-117 Viktor, Innovator' => [
                'ogn-117-298', 4, 1, 3, ['unit'],
                EffectFamily::BoardPresence, Cadence::Recurring, Side::Own, Speed::NeutralOpen,
            ],
            // `counter` (426), [Reaction] sur la carte.
            'disruption — OGN-045 Defy' => [
                'ogn-045-298', 1, 1, null, ['spell'],
                EffectFamily::Disruption, Cadence::OneShot, Side::Either, Speed::Reaction,
            ],
            // `friendly` (188) : `self`.
            'buff — OGN-053 Stand United' => [
                'ogn-053-298', 3, null, null, ['spell'],
                EffectFamily::Buff, Cadence::OneShot, Side::Own, Speed::Action,
            ],
            // `enemy` (188) : `opponent`.
            'movement — OGN-043 Charm' => [
                'ogn-043-298', 1, 1, null, ['spell'],
                EffectFamily::Movement, Cadence::OneShot, Side::Opponent, Speed::NeutralOpen,
            ],
            'tempo — OGN-021 Sun Disc' => [
                'ogn-021-298', 2, 1, null, ['gear'],
                EffectFamily::Tempo, Cadence::Repeatable, Side::Either, Speed::NeutralOpen,
            ],
            'selection — OGN-062 Reinforce' => [
                'ogn-062-298', 5, null, null, ['spell'],
                EffectFamily::Selection, Cadence::OneShot, Side::Own, Speed::NeutralOpen,
            ],
            'protect — OGN-145 Unyielding Spirit' => [
                'ogn-145-298', 1, 1, null, ['spell'],
                EffectFamily::Protect, Cadence::OneShot, Side::Either, Speed::Reaction,
            ],
        ];
    }

    /** @param list<string> $types */
    #[DataProvider('families')]
    public function testEachCardRendersItsFamily(
        string $cardId,
        ?int $energy,
        ?int $power,
        ?int $might,
        array $types,
        EffectFamily $family,
        Cadence $cadence,
        Side $side,
        Speed $speed,
    ): void {
        $classification = $this->classify($cardId, $energy, $power, $might, $types);

        self::assertEquals([new ClassifiedEffect($family, $cadence, $side, $speed)], $classification->effects);
        self::assertSame($cardId, $classification->cardId);
        self::assertSame([$energy, $power, $might], [
            $classification->energy, $classification->power, $classification->might,
        ]);
        self::assertFalse($classification->isUnclassified());
    }

    public function testSourcesAndReplaceablePowerComeFromTheTwoReaders(): void
    {
        // OGN-081 : la source de 2.1 ; OGN-117 : les recrues répétées de 2.2.
        self::assertCount(1, $this->classify('ogn-081-298', 0, 1, null, ['gear'])->resources);
        $viktor = $this->classify('ogn-117-298', 4, 1, 3, ['unit'], ['viktor', 'zaun'], ['champion']);
        self::assertSame(ReplaceablePower::RepeatableTokens, $viktor->replaceablePower);
        // Une unité champion n'est pas une légende : ses tags ne font pas un `championTag`.
        self::assertNull($viktor->championTag);
    }

    public function testALegendCarriesItsChampionTag(): void
    {
        $legend = $this->classify('ogn-247-298', null, null, null, ['legend'], ['kai_sa']);

        self::assertSame('kai_sa', $legend->championTag);
        self::assertEquals(
            [new ClassifiedEffect(EffectFamily::Ramp, Cadence::Repeatable, Side::Either, Speed::Reaction)],
            $legend->effects,
        );
        self::assertSame(ReplaceablePower::None, $legend->replaceablePower);
    }

    public function testALegendWithTwoTagsCarriesNone(): void
    {
        // VEN-155 Heart of the Tempest : `kennen` et `yordle`, rien ne dit lequel est celui du champion.
        $legend = $this->classify('ven-155-166', null, null, null, ['legend'], ['kennen', 'yordle']);

        self::assertNull($legend->championTag);
    }

    public function testAKeywordOnlyUnitIsUnclassifiedAndNeverThrows(): void
    {
        // OGN-001 Blazing Scorcher : des mots-clés, aucun nœud d'effet, aucune source.
        $classification = $this->classify('ogn-001-298', 5, null, 5, ['unit'], ['dragon', 'noxus']);

        self::assertTrue($classification->isUnclassified());
        self::assertSame([], $classification->effects);
        self::assertSame(ReplaceablePower::None, $classification->replaceablePower);
    }

    public function testACostIsNoEffectAndAnUnclassifiedEffectHasNoEntry(): void
    {
        $artifact = ['cardId' => 'tst-001-001', 'abilities' => [[
            'kind' => 'activated',
            'permissiveKeywordIds' => ['action'],
            // 203 : payé, pas résolu — aucune entrée, quel que soit l'effet.
            'costs' => [['kind' => 'kill', 'target' => ['filter' => ['controller' => 'friendly']]]],
            'effect' => ['kind' => 'sequence', 'steps' => [
                ['kind' => 'action', 'effectId' => 'reveal'],
                ['kind' => 'action', 'effectId' => 'draw'],
            ]],
        ]]];

        $card = $this->card('tst-001-001', 2, null, null, ['gear']);
        $classification = $this->classifier()->classify($artifact, $card, self::MEDIAN);

        self::assertEquals(
            [new ClassifiedEffect(EffectFamily::Draw, Cadence::Repeatable, Side::Either, Speed::Action)],
            $classification->effects,
        );
    }

    public function testAnArtifactOfAnotherCardIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->classifier()->classify($this->artifact('ogn-009-298'), $this->card('ogn-020-298', 5, 1, 5, ['unit']), 4);
    }

    public function testClassifyingTwiceGivesEqualClassifications(): void
    {
        $artifact = $this->artifact('ogn-117-298');
        $card = $this->card('ogn-117-298', 4, 1, 3, ['unit'], ['viktor']);

        $first = $this->classifier()->classify($artifact, $card, self::MEDIAN);
        self::assertEquals($first, $this->classifier()->classify($artifact, $card, self::MEDIAN));
        self::assertEquals($first, $this->classifier()->classify($this->artifact('ogn-117-298'), $card, self::MEDIAN));
        self::assertSame(json_encode($first), json_encode(CardClassification::fromArray(
            json_decode((string) json_encode($first), true),
        )));
    }

    /**
     * **La table effet → famille vit dans l'enum et nulle part ailleurs** : dans le CODE (commentaires exclus) de tout
     * `src/Plugin/Riftbound/`, aucun fichier hors `EffectFamily.php` ne nomme un cas rangé d'`EffectFamily` — seul
     * `Unclassified`, la réponse, peut l'être. Une seconde table devrait nommer ses familles ; elle ne le peut pas.
     */
    public function testTheEffectToFamilyTableLivesInTheEnumAlone(): void
    {
        $ranked = array_map(
            static fn (EffectFamily $family): string => $family->name,
            array_filter(EffectFamily::cases(), static fn (EffectFamily $f): bool => EffectFamily::Unclassified !== $f),
        );
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::SOURCE));
        $offenders = [];
        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || 'php' !== $file->getExtension()) {
                continue;
            }
            if ('EffectFamily.php' === $file->getFilename()) {
                continue;
            }
            foreach (self::familyCasesNamedIn((string) file_get_contents($file->getPathname())) as $case) {
                if (\in_array($case, $ranked, true)) {
                    $offenders[] = $file->getFilename() . ': EffectFamily::' . $case;
                }
            }
        }

        self::assertSame([], $offenders);
        // Le balayage voit ce qu'il cherche : le classeur nomme `ofEffect` et la réponse `Unclassified`.
        $classifier = self::familyCasesNamedIn(
            (string) file_get_contents(self::SOURCE . '/Ast/Index/Classification/CardClassifier.php'),
        );
        self::assertContains('ofEffect', $classifier);
        self::assertContains('Unclassified', $classifier);
    }

    /** @return list<string> les `X` des `EffectFamily::X` du code, commentaires exclus */
    private static function familyCasesNamedIn(string $php): array
    {
        $tokens = array_values(array_filter(
            token_get_all($php),
            static fn (mixed $token): bool => !\is_array($token)
                || !\in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true),
        ));
        $cases = [];
        foreach ($tokens as $i => $token) {
            $next = $tokens[$i + 1] ?? null;
            $case = $tokens[$i + 2] ?? null;
            if (\is_array($token) && 'EffectFamily' === $token[1] && \is_array($next) && T_DOUBLE_COLON === $next[0]
                && \is_array($case) && T_STRING === $case[0]) {
                $cases[] = $case[1];
            }
        }

        return $cases;
    }

    /**
     * @param list<string> $types
     * @param list<string> $tags
     * @param list<string> $superTypes
     */
    private function classify(
        string $cardId,
        ?int $energy,
        ?int $power,
        ?int $might,
        array $types,
        array $tags = [],
        array $superTypes = [],
    ): CardClassification {
        return $this->classifier()->classify(
            $this->artifact($cardId),
            $this->card($cardId, $energy, $power, $might, $types, $tags, $superTypes),
            self::MEDIAN,
        );
    }

    private function classifier(): CardClassifier
    {
        return new CardClassifier(
            self::KNOWLEDGE . '/EffectDictionary.json',
            new ResourceSourceReader(
                self::KNOWLEDGE . '/EffectDictionary.json',
                new EffectZoneMap(self::KNOWLEDGE . '/EffectZoneMap.json'),
            ),
            new ReplaceablePowerReader(),
            new RiftboundGroupResolver(),
        );
    }

    /** @return array<string, mixed> */
    private function artifact(string $cardId): array
    {
        $artifact = json_decode((string) file_get_contents(self::FIXTURES . '/' . $cardId . '.json'), true);
        self::assertIsArray($artifact);

        /** @var array<string, mixed> $artifact */
        return $artifact;
    }

    /**
     * @param list<string> $types
     * @param list<string> $tags
     * @param list<string> $superTypes
     */
    private function card(
        string $cardId,
        ?int $energy,
        ?int $power,
        ?int $might,
        array $types,
        array $tags = [],
        array $superTypes = [],
    ): CardRiftbound {
        $card = new CardRiftbound();
        $card->setOriginId($cardId);
        $card->setPublicCode(strtoupper(substr($cardId, 0, 7)) . '/' . substr($cardId, -3));
        $card->setEnergy($energy);
        $card->setPower($power);
        $card->setMight($might);
        $rows = [
            Classification::CATEGORY_CARD_TYPE => $types,
            Classification::CATEGORY_TAG => $tags,
            Classification::CATEGORY_SUPER_TYPE => $superTypes,
        ];
        foreach ($rows as $category => $slugs) {
            foreach ($slugs as $slug) {
                $classification = new Classification();
                $classification->setOriginId($slug);
                $classification->setName(ucfirst($slug));
                $classification->setCategory($category);
                $card->addClassification($classification);
            }
        }

        return $card;
    }
}
