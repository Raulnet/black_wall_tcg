<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Replacement\ReplacementObject;
use App\Plugin\Riftbound\Game\Replacement\ReplacementVerb;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\DeathReplacementShape;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **370 — ce que le lecteur d'un `would_instead` accepte, et ce qu'il refuse PAR SON NOM**, lu sur
 * les artefacts RÉELS du corpus.
 *
 * La forme de `RiftboundPassiveRestrictionTest` : la lecture est éprouvée contre ce que la
 * grammaire écrit réellement, pas contre un tableau recopié à la main — un artefact qui change
 * fait rougir ce fichier, ce qui est exactement ce qu'on lui demande.
 *
 * <a id="la-somme-close"></a>
 * ## La somme close des SEPT Replacements de MORT du corpus
 *
 * | Carte | `cardId` | Verdict |
 * |---|---|---|
 * | `Zhonya's Hourglass` | ogn-077-298 | **lu** — obligatoire |
 * | `The Boss` ×3 | ogn-269-298, ogn-310-298, ogn-310-star-298 | **lu** — optionnel, avec son coût (task-160) |
 * | `Altar of Blood` | unl-206-219 | `would_instead:die:optional:payer:controller_of_binding` (task-160) |
 * | `Soraka, Wanderer` ×3 | sfd-173-221, sfd-239-221, sfd-239-star-221 | refusée **plus haut**, sur `unsupported_keyword:backline` |
 * | `Highlander`, `Tactical Retreat`, `Unlicensed Armory` | ogs-020-024, unl-175-219, ogn-023-298 | `delayed:replacement` — la 390.3, qui n'est pas ce lecteur |
 *
 * **`Counter Strike`** (sfd-194-221) écrit un `would_instead` sur `be_dealt_damage` (437) : ce
 * n'est pas une mort, son site d'interception n'existe pas, et il garde son refus.
 */
final class DeathReplacementShapeTest extends TestCase
{
    private const CORPUS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /** « *The next time a friendly unit would die, kill this instead. Recall that unit exhausted.* » */
    private const HOURGLASS = 'ogn-077-298';

    /** « *…you may pay [C] and exhaust me to spend its buff and recall it exhausted instead.* » */
    private const THE_BOSS = 'ogn-269-298';

    /** « *…its controller may pay [C][C][C] to heal it, exhaust it, and recall it instead.* » */
    private const ALTAR = 'unl-206-219';

    /**
     * **`Zhonya's Hourglass`, lu en entier** — et notamment le fait que la SECONDE PHRASE fait
     * partie du corps ({@see DeathReplacementShape} `#le-corps-continue-la-phrase`).
     */
    public function test_the_hourglass_reads_its_two_sentences_as_one_replacement(): void
    {
        $replacements = $this->printed()->deathReplacements(self::HOURGLASS);

        self::assertCount(1, $replacements);
        $replacement = $replacements[0];

        self::assertTrue($replacement->friendlyOnly, 'rule 740.1.a');
        self::assertTrue($replacement->unitsOnly, 'rule 141.1');
        self::assertFalse($replacement->excludesSource);
        self::assertSame([], $replacement->states);

        self::assertCount(2, $replacement->steps, '370.1.b — « *kill this* » puis « *recall that unit* »');

        self::assertSame(ReplacementVerb::Kill, $replacement->steps[0]->verb);
        self::assertSame(ReplacementObject::Source, $replacement->steps[0]->on);

        self::assertSame(ReplacementVerb::Recall, $replacement->steps[1]->verb);
        self::assertSame(ReplacementObject::DyingObject, $replacement->steps[1]->on);
        self::assertTrue($replacement->steps[1]->exhausted, 'rule 414');
    }

    /**
     * **371.2 — « *you may pay [A] and exhaust me to … instead* » se lit avec son COÛT** (task-160,
     * {@see DeathReplacementShape} `#loptionnel-est-refuse`) : le corps est celui de l'obligatoire,
     * et le coût dit ce qu'appliquer fera payer — la question se pose au point d'interception.
     */
    #[DataProvider('theBoss')]
    public function test_an_optional_replacement_reads_its_cost(string $cardId): void
    {
        $replacement = DeathReplacementShape::replacementsIn($this->abilityOf($cardId))[0];

        self::assertNotNull($replacement->optionalCost, 'rule 371.2');
        self::assertSame(1, $replacement->optionalCost->resources->anyPower, 'rule 135.2.e.5 : [A]');
        self::assertTrue($replacement->optionalCost->exhaustsSource, 'rule 414 : « and exhaust me »');
        self::assertSame(
            [ReplacementVerb::SpendBuff, ReplacementVerb::Recall],
            array_map(static fn (object $step): mixed => $step->verb, $replacement->steps),
            'rule 702.2.b / 455',
        );
    }

    /** @return iterable<string, array{0: string}> */
    public static function theBoss(): iterable
    {
        yield 'The Boss' => [self::THE_BOSS];
        yield 'The Boss (ogn-310)' => ['ogn-310-298'];
        yield 'The Boss (star)' => ['ogn-310-star-298'];
    }

    /**
     * **« *ITS CONTROLLER may pay* »** (`Altar of Blood`, task-187) : le payeur est le contrôleur de l'objet
     * qui allait mourir, et c'est lui qui choisit (190.6.c, 374) ; « *here* » et « *during combat* » sont
     * lus sur l'objet (359.3.f.1, 740.2.c). Elle était le témoin d'une carte refusée qui ne remplace rien —
     * le corpus n'en porte plus : le lecteur de production rend `[]` sur un refus (`deathReplacements()`).
     */
    public function test_a_replacement_paid_by_the_dying_units_controller_is_chosen_by_it(): void
    {
        $read = DeathReplacementShape::replacementsIn($this->abilityOf(self::ALTAR));

        self::assertCount(1, $read);
        self::assertTrue($read[0]->chosenByTheObjectsController, 'rule 190.6.c : « its controller »');
        self::assertTrue($read[0]->inCombat, 'rule 740.2.c : « during combat »');
        self::assertTrue($read[0]->atSourceLocation, 'rule 359.3.f.1 : « here »');
        self::assertNull($read[0]->friendlyOnly, 'rule 740.1.a : « a unit », des deux camps');
        self::assertNotNull($read[0]->optionalCost, 'rule 371.2 : « may pay »');
        self::assertCount(1, $this->printed()->deathReplacements(self::ALTAR));
        self::assertCount(1, $this->printed()->deathReplacements(self::THE_BOSS), 'task-160 : lue');
    }

    /**
     * **`is_buffed` est lu par le vocabulaire d'une CIBLE** (task-76), et non par un second : c'est
     * le même état binaire, stocké sur le plateau, et deux lectures auraient divergé.
     */
    public function test_a_named_condition_is_read_with_the_target_vocabulary(): void
    {
        $modifier = $this->abilityOf(self::THE_BOSS)['modifier'];
        self::assertIsArray($modifier);
        $subject = $modifier['subject'];
        self::assertIsArray($subject);
        $filter = $subject['filter'];
        self::assertIsArray($filter);

        $named = $filter['namedConditions'];
        self::assertIsArray($named);

        // Le vocabulaire lu est celui d'une CIBLE, et les valeurs viennent de l'ARTEFACT : un état
        // que la grammaire écrirait et que la task-76 n'aurait pas rougirait ici.
        self::assertSame(
            [TargetState::Buffed],
            array_map(static fn (mixed $id): ?TargetState => TargetState::tryFrom((string) $id), $named),
            'rule 704',
        );
    }

    /**
     * **370 — une carte qui ne porte aucun `would_instead` n'en rend aucun**, et l'aiguillage ne la
     * détourne pas des lecteurs de passive qui la concernent.
     */
    public function test_a_card_without_a_would_instead_yields_nothing(): void
    {
        self::assertFalse(DeathReplacementShape::isDeathReplacement(['kind' => 'static', 'modifier' => [
            'kind' => 'modifier', 'operation' => 'might', 'amount' => 1,
        ]]));
        self::assertSame([], $this->printed()->deathReplacements('ogn-088-298'));
    }

    /** @return array<string, mixed> */
    private function abilityOf(string $cardId): array
    {
        $artifact = (new RiftboundCardAstReader(self::CORPUS))->read($cardId) ?? [];
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $ability) {
            if (is_array($ability) && DeathReplacementShape::isDeathReplacement($ability)) {
                return $ability;
            }
        }

        self::fail(sprintf('%s ne porte aucun `would_instead` — l’artefact a bougé.', $cardId));
    }

    private function printed(): RiftboundPrintedCharacteristics
    {
        return new RiftboundPrintedCharacteristics(
            $this->createStub(EntityManagerInterface::class),
            new RiftboundCardAstReader(self::CORPUS),
        );
    }
}
