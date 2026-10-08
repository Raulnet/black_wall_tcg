<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Effect\NamingVocabulary;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-204, T2 — `The List` et `Fallen Feline` entrent** : « *name a tag* » relu par « *a unit with the
 * named tag* », « *name a spell* » relu par « *opponents can't play spells with that name* » tant que la
 * source est à un Battlefield (054.1, 762, 763).
 */
final class NamedInResolutionCardsTest extends KernelTestCase
{
    private const THE_LIST = 'unl-138-219';

    private const FALLEN_FELINE = 'ven-132-166';

    private const HEXTECH_RAY = 'ogn-009-298';

    /** `Shipyard Skulker`, 3 [M], sans texte. */
    private const THREE = 'ogn-175-298';

    /** `Ivern, Friend to All` — porte des tags de champion. */
    private const IVERN = 'unl-177-219';

    public function test_both_cards_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::THE_LIST, self::FALLEN_FELINE] as $card) {
            $compilation = $this->service(RiftboundEffectCompiler::class)->compile($card);
            self::assertTrue($compilation->isExecutable, $card . ' : ' . $compilation->detail);
        }
    }

    public function test_the_list_names_a_tag_and_its_ability_targets_only_that_tag(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(firstPlayer: 0);
        $board->player(0)->base->add(new CardInstance('p0:list', self::THE_LIST, 0, 0, ZoneId::Base));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:ivern', self::IVERN, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:three', self::THREE, 1, 1, ZoneId::Battlefield));
        $requirement = $this->service(RiftboundEffectCompiler::class)->compileAbility(self::THE_LIST, 1)->effect?->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertTrue($requirement->hasNamedTag);
        self::assertSame([], $this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement, 'p0:list'), 'rule 763 : rien de nommé, personne');

        $board->pushChainItem(new ChainItem('p0:list', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));
        $this->action()->resolve($board);

        self::assertSame(SuspensionStage::Naming, $board->suspendedResolution()?->stage, 'rule 763 : « *name a tag* »');
        $tags = $this->action()->pendingNamings($board);
        self::assertSame('763', $tags[0]['rule']);
        self::assertSame('tag', $this->action()->pendingNamingDetail($board)['vocabulary'] ?? null);
        $ivern = array_values(array_filter($tags, static fn (array $tag): bool => $tag['value'] === 'ivern'))[0];

        $view = $this->action()->namingViewFor($board);
        self::assertNotNull($view);
        $read = $view->mostRead();
        self::assertNotNull($read, 'les tags que porte le Board adverse');

        $this->action()->chooseName($board, 0, $ivern['id']);
        $this->action()->resumeResolution($board);

        self::assertSame('ivern', $board->findCard('p0:list')?->namedValue(NamingVocabulary::Tag));
        self::assertSame(
            ['p1:ivern'],
            array_column($this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement, 'p0:list'), 'instanceId'),
            'rule 763 : la seule unité qui porte le tag nommé',
        );
    }

    public function test_fallen_feline_forbids_the_named_spell_while_at_a_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(firstPlayer: 1);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:feline', self::FALLEN_FELINE, 0, 0, ZoneId::Battlefield));
        $board->player(1)->hand->add(new CardInstance('p1:ray', self::HEXTECH_RAY, 1, 1, ZoneId::Hand));
        $board->player(1)->trash->add(new CardInstance('p1:old-ray', self::HEXTECH_RAY, 1, 1, ZoneId::Trash));
        $board->player(1)->setEnergy(5);
        $board->player(1)->addPower('fury', 2);

        $board->pushChainItem(new ChainItem('p0:feline', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));
        $this->action()->resolve($board);

        self::assertSame(SuspensionStage::Naming, $board->suspendedResolution()?->stage, 'rule 762 : « *name a spell* »');
        self::assertSame(0, $board->suspendedResolution()->seatIndex, 'le contrôleur de Fallen Feline, au tour adverse');
        $view = $this->action()->namingViewFor($board);
        self::assertSame('Hextech Ray', $view?->mostRead()?->value, 'le sort que l’adversaire montre dans son Trash');

        $this->action()->chooseName($board, 0, (string) $view->mostRead()->id);
        $this->action()->resumeResolution($board);
        self::assertSame('Hextech Ray', $board->findCard('p0:feline')?->namedValue(NamingVocabulary::SpellName));

        self::assertSame('play_spells', $this->unplayableReason($board, 'p1:ray'), 'rule 054.1 : l’offre ne le porte pas');

        try {
            $this->service(PlayCard::class)->begin($board, 1, 'p1:ray', ChainItemKind::Spell, PlayLocation::base());
            self::fail('rule 054.1 : refusé aussi au Process of Play');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame('054.1', $refusal->rule);
        }

        $feline = $board->findCard('p0:feline');
        $board->battlefieldAt(0)->units->remove('p0:feline');
        $board->player(0)->base->add($feline);
        $feline->moveTo(ZoneId::Base);

        self::assertNotSame('play_spells', $this->unplayableReason($board, 'p1:ray'), 'rule 364.3.a : plus à un Battlefield, plus d’interdiction');
    }

    private function unplayableReason(Boardgame $board, string $instanceId): ?string
    {
        foreach ($this->service(RiftboundSeatOffer::class)->of($board, 1)['unplayable'] as $unplayable) {
            if ($unplayable->instanceId === $instanceId) {
                return $unplayable->detail;
            }
        }

        return null;
    }

    private function board(int $firstPlayer): Boardgame
    {
        $board = Boardgame::newDuel('m-204-t2', 'Alice', 'Bo', rngSeed: 204, firstPlayerIndex: $firstPlayer);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::THREE, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::THREE, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::THE_LIST) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
