<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Choice\ChoiceView;
use App\Plugin\Riftbound\Game\Decision\Choice\OfferedDiscard;
use App\Plugin\Riftbound\Game\Decision\Predict\KeepsTopCardPolicy;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\PoolCandidates;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActionFeatures;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundDiscardChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundHandView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPredictChoice;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

/**
 * **437.1 — ce qu'une PRÉDICTION demande, et à quoi on répond** (task-61 T3).
 *
 * Le pendant de `RiftboundDiscardChoiceTest` pour la seconde zone privée du dossier, et ce fichier
 * vérifie surtout ce qui les **sépare** : la zone, l'ordre servi, la sortie à zéro recyclée, et le
 * fait que les deux énumérateurs ne répondent jamais ensemble.
 *
 * Le deck est monté à la main : rien ici ne lit le corpus, et `RiftboundHandView` reçoit un
 * `EntityManager` stub qui ne rend aucune carte — les descriptions retombent alors sur le `cardId`,
 * ce qui suffit à ce que ce test mesure (l'ORDRE et le NOMBRE des candidates, jamais leur nom).
 */
final class RiftboundPredictChoiceTest extends TestCase
{
    /**
     * **437.1 — les `remaining` cartes du DESSUS, la première regardée en tête.**
     *
     * Le dessus du Main Deck est la **dernière** carte de la zone (`Draw::fromMainDeck()`), donc
     * servir la zone dans son ordre de stockage montrerait « la troisième » là où le joueur regarde
     * la première (`RiftboundPredictChoice` `#le-dessus-en-premier`).
     */
    public function test_the_question_serves_the_top_cards_in_look_order(): void
    {
        $board = $this->boardWithADeckOf(['fond', 'milieu', 'dessus']);
        $board->suspendResolution($this->predicting(2));

        $outstanding = $this->predictChoice()->outstanding($board);

        self::assertNotNull($outstanding);
        self::assertSame(
            ['p0:dessus', 'p0:milieu'],
            array_values(array_filter(array_map(
                static fn (array $action): string => $action['instanceId'],
                $outstanding['actions'],
            ))),
            'rule 436.1 : la carte du dessus est regardée la première',
        );
    }

    /**
     * **437.1.a — « *any number of them* » : le renoncement est une entrée de la MÊME offre.**
     *
     * C'est le seul point où cette question diffère structurellement d'une défausse (423.4 impose
     * l'inverse), et le précédent est `basecost:decline:` (383.3.a). Il est en QUEUE pour qu'une
     * politique qui prend la première offre ne renonce pas par accident.
     */
    public function test_the_offer_carries_the_keep_exit_last_and_it_names_no_card(): void
    {
        $board = $this->boardWithADeckOf(['fond', 'dessus']);
        $board->suspendResolution($this->predicting(1));

        $actions = $this->predictChoice()->outstanding($board)['actions'] ?? [];

        self::assertCount(2, $actions, 'une candidate, plus la sortie');
        self::assertSame('predict:3:keep', $actions[1]['id'], 'rule 436.1.a');
        self::assertSame('', $actions[1]['instanceId'], 'elle ne désigne aucune carte');
        self::assertSame('436.1.a', $actions[1]['rule']);

        // Elle n'est PAS une candidate : l'écran n'a rien à en dessiner dans la liste, alors que
        // `POST /action` la vérifie comme les autres (`RiftboundChoiceActions` `#keep`).
        self::assertCount(1, $this->choiceActions()->candidatesOf($actions));
    }

    /**
     * **Les deux énumérateurs de zone privée ne répondent JAMAIS ensemble.**
     *
     * Une résolution porte UN arrêt (schéma 1.15) et son `stage` en nomme la sorte, donc le
     * discriminant vit sur l'arrêt et pas dans un énumérateur. Sans cette moitié, la défausse
     * décrirait une main devant une question qui porte sur un deck, et `POST /action` refuserait
     * ce que l'écran vient d'offrir.
     */
    public function test_a_discard_stop_and_a_predict_stop_are_mutually_exclusive(): void
    {
        $board = $this->boardWithADeckOf(['fond', 'dessus']);

        $board->suspendResolution($this->predicting(1));
        self::assertNull($this->discardChoice()->outstanding($board), 'rule 422.1.a : pas une main');
        self::assertNotNull($this->predictChoice()->outstanding($board));

        $board->clearSuspendedResolution();
        $board->player(0)->hand->add(new CardInstance('p0:main', 'main', 0, 0, ZoneId::Hand));
        $board->suspendResolution(new SuspendedResolution('p0:source', 0, 3, 1));

        self::assertNotNull($this->discardChoice()->outstanding($board));
        self::assertNull($this->predictChoice()->outstanding($board), 'rule 436.1 : pas un deck');
    }

    /**
     * **`keeps_top_card` répond la sortie et rien d'autre** (437.1.a).
     *
     * Le dixième aveu du dossier : il ne recycle jamais, et son nom le dit
     * (`KeepsTopCardPolicy` `#aveu`).
     */
    public function test_the_cpu_policy_always_keeps(): void
    {
        $policy = new KeepsTopCardPolicy();

        self::assertSame('keeps_top_card', $policy->name());
        self::assertSame(
            RiftboundChoiceActions::keepActionId(3),
            // 423.4 — `ChoiceView` refuse une offre VIDE, et une prédiction n'en produit jamais :
            // la sortie de la 437.1.a en fait toujours partie, même quand rien n'est recyclable.
            $policy->choose(new ChoiceView(0, 3, 1, [
                new OfferedDiscard(RiftboundChoiceActions::keepActionId(3), 3, '436.1.a'),
            ])),
            'rule 436.1.a',
        );
    }

    /**
     * **Et il prend la PREMIÈRE quand « aucune » n'est pas une réponse** (124, 355.13, task-136).
     *
     * `Stacked Deck` écrit « *Put 1 into your hand* » : l'offre ne porte aucun `keep`, donc y
     * répondre quand même prendrait moins que la carte n'ordonne. L'aveu porte sur ce qu'il
     * CHOISIT, jamais sur le droit de ne rien faire
     * ({@see KeepsTopCardPolicy} `#une-offre-doit-etre-vraie`).
     */
    public function test_the_cpu_policy_takes_the_first_when_keeping_is_not_offered(): void
    {
        $policy = new KeepsTopCardPolicy();

        self::assertSame(
            RiftboundChoiceActions::actionId(3, 'p0:deck:2'),
            $policy->choose(new ChoiceView(0, 3, 1, [
                new OfferedDiscard(RiftboundChoiceActions::actionId(3, 'p0:deck:2'), 3, '436.1'),
                new OfferedDiscard(RiftboundChoiceActions::actionId(3, 'p0:deck:1'), 3, '436.1'),
            ])),
            'rule 124 : « *Put 1* » ne se décline pas',
        );
    }

    /** L'arrêt qu'une résolution pose quand elle atteint un `predict` (`PlayCard::executeFrom()`). */
    private function predicting(int $remaining): SuspendedResolution
    {
        return new SuspendedResolution('p0:source', 0, 3, $remaining, SuspensionStage::Predict);
    }

    /**
     * <a id="parmi-ce-quon-regarde"></a>
     * **425.4.a — la SECONDE source de cet arrêt n'offre PAS la même chose** (task-99 T2).
     *
     * « *You may reveal a GEAR from among them and draw it* » : les candidates sont les N cartes
     * regardées **que le filtre admet**, et le renoncement de la 437.1.a n'y a aucun occupant — il
     * a déjà eu lieu à l'arrêt précédent (`rescost:decline:`, 383.3.a.3). Offrir un second « je
     * garde tout » ferait deux façons de dire non.
     */
    public function test_a_look_and_take_offers_only_the_cards_the_filter_admits(): void
    {
        $board = $this->boardWithADeckOf(['fond', 'sort', 'engin']);
        $board->suspendResolution($this->predicting(1));

        // Le rang est celui que `predicting()` pose (3) : ce qui compte est que le PAS de ce rang
        // soit celui du « you may reveal », pas sa position.
        $effect = new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 1),
            new EffectStep(ExecutableEffect::Draw, 1),
            new EffectStep(ExecutableEffect::Draw, 1),
            new EffectStep(
                ExecutableEffect::Reveal,
                3,
                optional: true,
                amongRequirement: new TargetRequirement(['gear']),
            ),
            new EffectStep(ExecutableEffect::Recycle, 3),
        ]);

        $types = new DeclaredCharacteristics(typesByCardId: ['engin' => ['gear'], 'sort' => ['spell'], 'fond' => ['unit']]);
        $outstanding = $this->predictChoice($types)->outstanding($board, $effect);

        self::assertNotNull($outstanding);
        self::assertSame(
            ['p0:engin'],
            array_map(
                static fn (array $action): string => $action['instanceId'],
                $outstanding['actions'],
            ),
            'rule 355.9 : seule la carte que le filtre admet est désignable',
        );
    }

    /**
     * **Aucune candidate n'est une réponse, et elle se lit AVANT l'acceptation** : c'est le second
     * motif de ne pas offrir `rescost:accept:` ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundResolutionCost}
     * `#une-offre-doit-etre-vraie`), et le LECTEUR est le même que celui des candidates.
     */
    public function test_nothing_is_revealable_when_no_looked_card_matches(): void
    {
        $board = $this->boardWithADeckOf(['fond', 'sort', 'autre']);
        $suspended = $this->predicting(1);
        $board->suspendResolution($suspended);

        $step = new EffectStep(
            ExecutableEffect::Reveal,
            3,
            optional: true,
            amongRequirement: new TargetRequirement(['gear']),
        );

        $types = new DeclaredCharacteristics(typesByCardId: ['sort' => ['spell'], 'fond' => ['unit'], 'autre' => ['unit']]);

        self::assertSame([], $this->predictChoice($types)->revealable($board, $suspended, $step));
    }

    /** @param list<string> $cardIds du FOND vers le DESSUS, l'ordre de stockage d'une `Zone` */
    private function boardWithADeckOf(array $cardIds): Boardgame
    {
        $board = Boardgame::newDuel('m-predict', 'Alice', 'Bo', rngSeed: 7);
        $board->markMulliganed(0);
        $board->markMulliganed(1);

        // La zone est vidée d'abord : le montage d'un Duel remplit déjà un Main Deck, et ce test
        // mesure un ORDRE — il lui faut donc le sien.
        foreach ($board->player(0)->mainDeck->cards() as $card) {
            $board->player(0)->mainDeck->remove($card->instanceId);
        }

        foreach ($cardIds as $cardId) {
            $board->player(0)->mainDeck->add(
                new CardInstance('p0:' . $cardId, $cardId, 0, 0, ZoneId::MainDeck),
            );
        }

        return $board;
    }

    private function predictChoice(?DeclaredCharacteristics $printed = null): RiftboundPredictChoice
    {
        // 425.4.a (task-99) — la SECONDE source de cet arrêt filtre ce qu'on peut prendre parmi les
        // cartes regardées ; sans corpus ici, la lecture est DÉCLARÉE et aucun de ces tests ne
        // l'exerce (ils portent tous sur le `[Predict N]` de la 437.1).
        $characteristics = $printed ?? new DeclaredCharacteristics();

        return new RiftboundPredictChoice(
            $this->hands(),
            $this->choiceActions(),
            $characteristics,
            // 425 / 437.1 (task-136) — la TROISIÈME source de cet arrêt lit le MÊME corpus déclaré,
            // sans quoi un `play` n'offrirait aucune candidate.
            new PoolCandidates($characteristics),
        );
    }

    private function discardChoice(): RiftboundDiscardChoice
    {
        return new RiftboundDiscardChoice($this->hands(), $this->choiceActions());
    }

    private function choiceActions(): RiftboundChoiceActions
    {
        $printed = new DeclaredCharacteristics();

        return new RiftboundChoiceActions(
            new RiftboundActionFeatures(new LayersResolver($printed), $this->hands(), $printed),
        );
    }

    private function hands(): RiftboundHandView
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findBy')->willReturn([]);

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);

        return new RiftboundHandView($entityManager);
    }
}
